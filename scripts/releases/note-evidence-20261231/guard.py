"""Deploy this single staff attachment route and its audited handlers. Refuse all other route differences."""
from pathlib import Path as P
import os,json,sys,stat,subprocess as sp,hashlib,shutil,re
os.umask(0o077)
HOME=P('/home/servernetcloud')
RELEASE='note-evidence-20261231'
HERE=P(__file__).resolve().parent
app=HOME/'servernet_app'
work=P.cwd(); cap=work/'capsule'
op=HOME/'deploy-backups/web-release-executor/operator'
sys.path.insert(0,str(op))
from transaction import shared_locks,read_relative
from bundle import checked_candidates
cache=app/'bootstrap/cache/routes-v7.php'
backup=work/'route-plan'
php='/opt/cpanel/ea-php84/root/usr/bin/php'
def require(ok,why):
    if not ok: raise RuntimeError(why)
def digest(b):return hashlib.sha256(b).hexdigest()
def route_list(override=None):
    env=os.environ.copy()
    if override is not None:env['APP_ROUTES_CACHE']=str(override)
    s=sp.check_output([php,'artisan','route:list','--json','--no-ansi'],env=env,cwd=app,timeout=30)
    a=json.loads(s)
    for x in a:
        x.pop('path',None)
        x['name']=re.sub(r'generated::[a-zA-Z0-9]{16}$','',x.get('name') or '') or None
    return sorted(json.dumps(x,sort_keys=True) for x in a)
def operator(action,arg):
    r=sp.run([sys.executable,'-B',str(op/'release_operator.py'),'--release',RELEASE,action,str(arg)],capture_output=True,timeout=80)
    res=json.loads(r.stdout)
    print(res,flush=True)
    require(r.returncode==0,'operator stopped')
    return res
def same(phase):
    for row in rows:
        got=read_relative(HOME,row['destination'],missing=True)
        if (digest(got[0]) if got else None)!=row[phase]:return False
    return True
def routes_expected(base):
    item=dict(domain=None,method='GET|HEAD',uri='admin/customers/{customer}/notes/{note}/attachments/{attachment}',name=None,
              action=r'App\Http\Controllers\Admin\CustomerNoteController@attachment',middleware=['web','auth:web','staff','throttle:120,1,customer-evidence:'])
    return sorted(base+[json.dumps(item,sort_keys=True)])
def store_cache(source,expect):
    require(not os.path.lexists(cache) and not source.is_symlink() and route_list(source)==expect,'cache mismatch')
    source.chmod(0o644)
    os.link(source,cache)
    require(route_list()==expect,'rendered runtime route mismatch')
def check():
    require(not os.path.lexists(app/'bootstrap/cache/config.php') and not os.path.lexists(work/'absent.php'),'other cache')
    require(cache.is_file() and cache.resolve()==cache and cache.stat().st_uid==os.getuid() and stat.S_IMODE(cache.stat().st_mode)==0o644,'cache type')
    base=route_list()
    require(len(base)>0 and base==route_list(work/'absent.php'),'active cache differs from source')
    return base
def preflight():
    with shared_locks(HOME):
        base=check()
        checked_candidates(HOME,rows,overlays,[(cap/'sources'/f'{i:02}').read_bytes() for i in range(len(rows))])
        print('verified before',len(base),'routes',len(rows),'files',flush=True)
        if mode=='verify':return
        backup.mkdir(mode=0o700)
        for i,row in enumerate(rows):
            if row['before'] is None:
                require(read_relative(HOME,row['destination'],missing=True) is None,'addition exists')
                continue
            data,perm=read_relative(HOME,row['destination'])
            require(digest(data)==row['before'],'drift')
            (backup/f'preimage-{i:02}').write_bytes(data)
        saved=backup/'previous.php'
        shutil.copyfile(cache,saved)
        require(saved.read_bytes()==cache.read_bytes() and route_list(saved)==base,'bad backup')
        cache.unlink()
    try:
        res=operator('prepare',cap)
        require(res['status']=='prepared_automatically_authorized' and res['requires_owner_signature'] is False and res['files']==6,'owner approval')
        attempt=res['attempt']
        require(re.fullmatch(RELEASE+'-[a-f0-9]{24}',attempt),'attempt ID')
        (backup/'attempt').write_text(attempt)
        res=operator('apply',attempt)
        require(res['status']=='installed_pending_activation_and_http' and res['attempt']==attempt,'apply')
    finally:
        with shared_locks(HOME):
            if same('before') and not os.path.lexists(cache):store_cache(saved,base)
    try:
        with shared_locks(HOME):
            updated=routes_expected(base)
            require(same('after') and not os.path.lexists(cache) and route_list()==updated,'changed bindings')
            new=backup/'updated.php'
            require(not os.path.lexists(new),'new route path occupied')
            sp.run([php,'artisan','route:cache','--no-ansi','--no-interaction'],cwd=app,check=True,
                   env={**os.environ,'APP_ROUTES_CACHE':str(new)},timeout=30)
            store_cache(new,updated)
            print('verified after',len(updated),'routes',flush=True)
    except Exception:
        if not os.path.lexists(cache) and same('after'):
            operator('rollback',attempt)
            with shared_locks(HOME):
                require(same('before') and route_list()==base,'rollback drift')
                store_cache(saved,base)
        raise
def restore():
    attempt=(backup/'attempt').read_text()
    require(re.fullmatch(RELEASE+'-[a-f0-9]{24}',attempt),'attempt ID')
    with shared_locks(HOME):
        current=check()
        base=route_list(backup/'previous.php')
        require(same('after') and current==routes_expected(base) and (backup/'updated.php').read_bytes()==cache.read_bytes(),'unexpected state')
        cache.unlink()
    try: operator('rollback',attempt)
    finally:
        with shared_locks(HOME):
            if same('before') and route_list()==base:store_cache(backup/'previous.php',base)
            elif same('after') and route_list()==current:store_cache(backup/'updated.php',current)
    require(same('before'),'restore failed')
require(P.home()==HOME and os.getuid()!=0 and not work.stat().st_mode&0o077 and not any(k in os.environ for k in ['APP_ROUTES_CACHE','APP_CONFIG_CACHE']),'environment')
raw=(cap/'manifest.json').read_bytes()
require(digest(raw)=='0a471951df1ca17f70a554a3424453e6817300a91ddbf00e04af467503d293ab' and raw==(HERE/'manifest.json').read_bytes(),'manifest changed')
rows=json.loads(raw)['files']
overlays=json.loads((cap/'reconciliation-overlays.json').read_bytes())
mode=sys.argv[1]
require(mode in ('verify','install','rollback'),'mode')
if mode=='rollback':restore()
else:preflight()
