<?php

// php tests/standalone/arvan-resumed-telemetry.php from website/. No application bootstrap or network.
use App\Models\CloudInstance;
use App\Models\CloudProviderOperation as Operation;
use App\Services\Cloud\ArvanGuestTelemetry;
use App\Services\Cloud\CloudSuspensionAudit;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;

if (PHP_SAPI !== 'cli') { exit(1); }
$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
require $root.'/app/Services/Cloud/CloudSuspensionAudit.php';
require $root.'/app/Services/Cloud/ArvanGuestTelemetry.php';

$app = new Container;
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('cache', new Repository(new ArrayStore));
$db = new Manager($app);
$db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$db->bootEloquent();
$app->instance('db', $db->getDatabaseManager());
Model::encryptUsing(new Encrypter(random_bytes(32), 'AES-256-CBC'));
$c = $db->getConnection();
$c->statement('CREATE TABLE services (id INTEGER PRIMARY KEY, customer_id INTEGER, status TEXT, suspended_at TEXT, next_due_at TEXT, provision_meta TEXT)');
$c->statement('CREATE TABLE cloud_instances (id INTEGER PRIMARY KEY, service_id INTEGER, status TEXT, provider TEXT, provider_ref TEXT, ipv4 TEXT, synced_at TEXT, meta TEXT)');
$c->statement('CREATE TABLE cloud_provider_operations (id INTEGER PRIMARY KEY, provider TEXT, operation_key TEXT, action TEXT, state TEXT, resource_ref TEXT, payload TEXT, created_at TEXT, updated_at TEXT)');
$ref = 'ir-test-zone:12345678-1234-1234-1234-123456789012';
$ip = '192.0.2.23';
$c->table('services')->insert(['id'=>1, 'customer_id'=>2, 'status'=>'active']);
$c->table('cloud_instances')->insert(['id'=>3, 'service_id'=>1, 'status'=>'off', 'provider'=>'arvan', 'provider_ref'=>$ref, 'ipv4'=>$ip]);
$secret = random_bytes(32);
$key = hash('sha256', 'arvan-interface-v1:3');
$op = Operation::create(['provider'=>'arvan', 'operation_key'=>$key, 'action'=>'interface_sample',
    'state'=>'awaiting', 'resource_ref'=>$ref, 'payload'=>['secret'=>bin2hex($secret),
    'owner'=>2, 'sid'=>1, 'vm'=>3, 'region'=>'ir-test-zone']]);
$vm = CloudInstance::with('service')->findOrFail(3);
$cacheKey = (new ReflectionMethod(CloudSuspensionAudit::class, 'key'))->invoke(new CloudSuspensionAudit, $vm);
$check = function (bool $ok, string $test) {
    if (!$ok) { throw new RuntimeException($test); }
    echo "PASS $test\n";
};
$now = time();
$send = function (int $offset = 0, string $addr = '192.0.2.23') use ($key, $secret, $now) {
    $data = json_encode(['device'=>'eth0', 'sample_at'=>$now+$offset, 'boot_at'=>$now-3600,
        'rx_bytes'=>1000+$offset, 'tx_bytes'=>2000+$offset]);
    $request = Request::create('https://console.servernet.cloud/', 'POST', [], [], [],
        ['REMOTE_ADDR'=>$addr, 'HTTP_X_SN_OBSERVER'=>$key, 'HTTP_X_SN_SIGNATURE'=>hash_hmac('sha256', $data, $secret)], $data);
    return (new ArvanGuestTelemetry)->receive($request)->getStatusCode();
};
$check($send() === 403, 'off without receipt');
$good = ['power'=>'running', 'issues'=>['resumed'], 'at'=>$now];
foreach (['stale'=>['at'=>$now-361], 'future'=>['at'=>$now+60], 'off'=>['power'=>'off'],
    'unknown'=>['power'=>null], 'inconsistent'=>['issues'=>[]]] as $name=>$change) {
    Cache::put($cacheKey, $change + $good);
    $check($send() === 403, $name);
}
Cache::put($cacheKey, $good);
$check($send(0, '192.0.2.99') === 403, 'wrong client');
$op->update(['resource_ref'=>null]);
$check($send() === 403, 'unbound operation');
$op->update(['resource_ref'=>$ref]);
$c->table('cloud_instances')->update(['synced_at'=>'2026-01-01 01:00:00']);
$check($send() === 403, 'new sync invalidates receipt');
$c->table('cloud_instances')->update(['synced_at'=>null]);
$c->table('services')->update(['status'=>'suspended']);
$check($send() === 403, 'suspended');
$c->table('services')->update(['status'=>'active', 'provision_meta'=>'{"hourly_billing_hold":{"active":true}}']);
$check($send() === 403, 'hold');
$c->table('services')->update(['provision_meta'=>null]);
$check($send(-60) === 204 && $op->fresh()->state === 'baseline', 'provider-confirmed first observation');
$p = $op->fresh()->payload;
$p['sample']['collected_at'] = $now-60;
$op->update(['payload'=>$p]);
$check($send() === 204 && $op->fresh()->state === 'observed', 'second independent observation');
$check($send() === 403, 'replay');
$check($vm->fresh()->status === 'off' && $vm->fresh()->synced_at === null, 'no lifecycle mutation');
Cache::forget($cacheKey);
$c->table('cloud_instances')->update(['status'=>'running']);
$op->update(['state'=>'awaiting', 'payload'=>array_diff_key($p, ['sample'=>true, 'previous'=>true])]);
$check($send() === 204, 'normal running path');
