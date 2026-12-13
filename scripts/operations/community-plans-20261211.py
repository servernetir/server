#!/usr/bin/env python3
"""Owner-authorized, one-time native community catalogue expansion.

Run with the installed application account, outside the web root. No app code,
orders, balances, resources, or deployment policy are changed. --plan is read-only.
--apply keeps a private preimage and uses the ordinary Proxmox catalogue sync.
"""

import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import stat
import subprocess
import sys

SITE_HOME = Path('/home/servernetcloud')
APP = SITE_HOME / 'servernet_app'
PHP = '/opt/cpanel/ea-php84/root/usr/bin/php'
STATE = SITE_HOME / 'deploy-backups/operations/community-plans-20261211'
EXPECTED_ENV = '1ee43a788136ba4bfb6a9213f6ecf0d1b0dc8f46d5d9b0c3c5faca723d238f78'
NEW_SIZES = '1-1-25,2-2-40,2-4-60,4-8-80'

BOOTSTRAP = r'''<?php
require '/home/servernetcloud/servernet_app/vendor/autoload.php';
$app=require '/home/servernetcloud/servernet_app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
function insist($ok,$code){if(!$ok){fwrite(STDERR,$code."\n");exit(2);}}
function plans(){return App\Models\CloudPlan::where('provider','proxmox')->get();}
function publicPlan($p){return ['id'=>$p->id,'slug'=>$p->slug,'cpu'=>$p->vcpu,
 'ram_mb'=>$p->ram_mb,'disk_gb'=>$p->disk_gb,'monthly_irt'=>$p->price_irt,'hourly_irt'=>$p->hourlyIrt()];}
'''

SNAPSHOT = BOOTSTRAP + r'''
insist(!$app->configurationIsCached(),'config_cached');
insist(config('community.sales_enabled')===true,'sales_not_enabled');
insist(config('community.plan_ids')===[1418],'allowlist_drift');
insist(App\Models\Setting::get('proxmox_ir_plans')===null,'sizes_setting_drift');
insist(app(App\Services\Cloud\CloudPricingSnapshot::class)->current('proxmox'),'pricing_not_current');
$catalog=app(App\Services\Cloud\ProxmoxClient::class)->fetchCatalog();
insist(($catalog['ok']??false)===true,'catalog_unavailable');
$refs=array_column($catalog['plans'],'provider_ref');
$all=plans();
foreach($all as $p){insist(!$p->is_active || in_array($p->provider_ref,$refs,true)
 || App\Services\Cloud\ManagedN8nIranCatalog::owns($p),'unexpected_catalog_retirement');}
insist(!$all->contains('provider_ref','ir-vps-2-4-60'),'candidate_already_exists');
$capacity=app(App\Services\Cloud\ProxmoxClient::class)->availableManagedRamMb();
insist($capacity>=10240,'capacity_below_launch_floor');
$raw=fn($models)=>$models->map(fn($m)=>$m->getRawOriginal())->all();
$codes=array_column($catalog['locations'],'code');
echo json_encode(['capacity_mb'=>$capacity,'old_plan_ids'=>config('community.plan_ids'),
 'old_sizes'=>App\Models\Setting::whereKey('proxmox_ir_plans')->first()?->getRawOriginal(),
 'plans'=>$raw($all),'images'=>$raw(App\Models\CloudImage::where('provider','proxmox')->get()),
 'locations'=>$raw(App\Models\CloudLocation::whereIn('code',$codes)->get()),
 'old_prices'=>array_map(fn($id)=>publicPlan(App\Models\CloudPlan::findOrFail($id)),[1418,1419]),
 'candidate_price'=>app(App\Services\Cloud\CloudPricing::class)->priceFor(570,'proxmox')],JSON_THROW_ON_ERROR);
'''

APPLY = BOOTSTRAP + r'''
$before=json_decode(file_get_contents('/home/servernetcloud/deploy-backups/operations/community-plans-20261211/before.json'),true,512,JSON_THROW_ON_ERROR);
insist(!$app->configurationIsCached() && config('community.plan_ids')===[1418],'config_drift');
insist(App\Models\Setting::whereKey('proxmox_ir_plans')->first()?->getRawOriginal()===$before['old_sizes'],'setting_preimage_drift');
insist(app(App\Services\Cloud\CloudPricingSnapshot::class)->current('proxmox'),'pricing_drift');
foreach($before['old_prices'] as $p){insist(publicPlan(App\Models\CloudPlan::findOrFail($p['id']))===$p,'existing_quote_drift');}
Illuminate\Support\Facades\DB::transaction(function() use($before){
 $row=App\Models\Setting::whereKey('proxmox_ir_plans')->lockForUpdate()->first();
 insist($row?->getRawOriginal()===$before['old_sizes'],'setting_locked_preimage_drift');
 App\Models\Setting::put('proxmox_ir_plans','1-1-25,2-2-40,2-4-60,4-8-80');
});
$report=app(App\Services\Cloud\CloudCatalogSync::class)->sync('proxmox');
insist(($report['providers']['proxmox']['ok']??false)===true,'provider_sync_failed');
$new=App\Models\CloudPlan::where('provider','proxmox')->where('provider_ref','ir-vps-2-4-60')
 ->where('location_code','ir-tehran')->sole();
insist((int)$new->vcpu===2 && (int)$new->ram_mb===4096 && (int)$new->disk_gb===60
 && $new->is_active && $new->in_stock && !$new->admin_disabled,'new_plan_invalid');
insist((int)$new->price_irt===$before['candidate_price']['irt'] && $new->price_irt>0,'candidate_quote_drift');
foreach($before['plans'] as $p){$after=App\Models\CloudPlan::findOrFail($p['id']);
 insist((bool)$after->admin_disabled===(bool)$p['admin_disabled'] && $after->admin_note===$p['admin_note'],'admin_decision_changed');}
foreach($before['old_prices'] as $p){insist(publicPlan(App\Models\CloudPlan::findOrFail($p['id']))===$p,'existing_price_changed');}
insist(app(App\Services\Cloud\CloudPricingSnapshot::class)->current('proxmox'),'post_sync_pricing_stale');
echo json_encode(['new_plan'=>publicPlan($new),'plan_ids'=>[1418,(int)$new->id,1419],
 'sizes'=>App\Models\Setting::get('proxmox_ir_plans'),
 'sync_counts'=>array_intersect_key($report['providers']['proxmox'],array_flip(['ok','locations','plans','images']))],JSON_THROW_ON_ERROR);
'''

VERIFY = BOOTSTRAP + r'''
insist(!$app->configurationIsCached(),'unexpected_config_cache');
echo json_encode(['plan_ids'=>config('community.plan_ids'),
 'sizes'=>App\Models\Setting::get('proxmox_ir_plans'),
 'capacity_mb'=>app(App\Services\Cloud\ProxmoxClient::class)->availableManagedRamMb(),
 'cards'=>app(App\Services\Cloud\ManagedCommunityCatalog::class)->cards()],JSON_THROW_ON_ERROR);
'''


def fail(message):
    raise RuntimeError(message)


def digest(blob):
    return hashlib.sha256(blob).hexdigest()


def php(code):
    result = subprocess.run([PHP], input=code, text=True, capture_output=True, cwd=APP, timeout=90)
    if result.returncode:
        # Do not publish framework exception bodies, connection data, or SQL.
        bounded = result.stderr.strip()
        reason = bounded if re.fullmatch(r'[a-z_]{1,80}', bounded) else 'php_phase_failed'
        fail(reason)
    return json.loads(result.stdout)


def save(name, value):
    blob = value if isinstance(value, bytes) else json.dumps(value, ensure_ascii=False, indent=2).encode()
    path = STATE / name
    fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
    with os.fdopen(fd, 'wb') as stream:
        stream.write(blob)
        stream.flush()
        os.fsync(stream.fileno())
    if path.read_bytes() != blob:
        fail('backup_readback_failed')


def run(apply):
    # Reuse the installed release lock implementation, not a parallel lock scheme.
    sys.path.insert(0, str(SITE_HOME / 'deploy-backups/web-release-executor/operator'))
    from transaction import shared_locks
    with shared_locks(SITE_HOME):
        path = APP / '.env'
        info = path.lstat()
        if not stat.S_ISREG(info.st_mode) or info.st_uid != os.getuid():
            fail('env_identity_invalid')
        before_env = path.read_bytes()
        if digest(before_env) != EXPECTED_ENV:
            fail('env_preimage_drift')
        pattern = rb'(?m)^COMMUNITY_PLAN_IDS=(?:1418|"1418"|\'1418\')(?=\r?$)'
        if len(re.findall(pattern, before_env)) != 1:
            fail('env_allowlist_shape_changed')
        before = php(SNAPSHOT)
        if not apply:
            print(json.dumps({key: before[key] for key in ['capacity_mb','old_plan_ids','old_prices','candidate_price']}, ensure_ascii=False))
            return
        STATE.mkdir(mode=0o700, parents=True, exist_ok=False)
        save('env.before', before_env)
        save('before.json', before)
        save('intent.json', {'action': 'expand_native_community_plans', 'env_before_sha256': EXPECTED_ENV,
                            'sizes_after': NEW_SIZES, 'script_sha256': digest(Path(__file__).read_bytes())})
        result = php(APPLY)
        save('catalog-result.json', result)
        if digest(path.read_bytes()) != EXPECTED_ENV:
            fail('env_changed_after_catalog_sync')
        after_env = re.sub(pattern, ('COMMUNITY_PLAN_IDS='+','.join(map(str, result['plan_ids']))).encode(), before_env)
        temporary = APP / '.env.community-plans-20261211.tmp'
        fd = os.open(temporary, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, stat.S_IMODE(info.st_mode))
        with os.fdopen(fd, 'wb') as stream:
            stream.write(after_env)
            stream.flush()
            os.fsync(stream.fileno())
        if temporary.read_bytes() != after_env or digest(path.read_bytes()) != EXPECTED_ENV:
            fail('env_commit_precondition_failed')
        os.replace(temporary, path)
        verified = php(VERIFY)
        if verified['plan_ids'] != result['plan_ids'] or len(verified['cards']) != 3:
            fail('storefront_plan_verification_failed')
        receipt = {'status': 'applied_and_cli_verified', 'env_after_sha256': digest(after_env),
                   'catalog': result, 'verification': verified}
        save('receipt.json', receipt)
        print(json.dumps(receipt, ensure_ascii=False))


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--apply', action='store_true')
    parser.add_argument('--plan', action='store_true')
    args = parser.parse_args()
    if args.apply == args.plan:
        parser.error('choose exactly one of --plan or --apply')
    try:
        run(args.apply)
    except Exception as error:
        print(json.dumps({'status': 'stopped', 'reason': str(error) if re.fullmatch(r'[a-z_]{1,100}', str(error)) else 'operation_failed_review_private_state'}))
        sys.exit(1)
