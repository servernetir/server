"""One reviewed gate package. Run in a new private work directory outside the checkout."""
import argparse, hashlib, json, os, re, signal, stat, subprocess, sys, time
from contextlib import contextmanager, ExitStack
from pathlib import Path

REVIEW = {'manifest.json': '1b54bf4bc8e1a5244e614234741e5690d0df55fe0bfa048052c53b0096ec1210', 'reconciliation-overlays.json': '77cfd4cc493ebbcfef03af3295f4c77608a61708656b7cab3171dd7fede20fbc', 'tracker-gate-20261230-profile.json': '97096e8cbba479b9da501ae9603ad2bd1fcad5eca0d5a2f7d37140100eb441d7', 'tracker_gate_scope.py': 'f1b550d3df7c57405eb5d055cd66f7f504732ce5a6e7c2a3ecc96c81ef2e05b9', 'registry.json': '5f5a5472d73b1e9f8359e35cb0d40b9def21df83124eba360ae89bc0a3d467ce', 'activate.php': '673646cdbe68e202ea7d3a869fe6a350a2f1a078f5b7224c5c00f94911ad4fea', 'activate.py': '79801c887f6b017ce52092031c443f982037013f11507e69a48f9d16a06c25ce', 'enroll.py': '667e2f197ac5d236f548654a0e79f77b4e8f6990722895de2c12488a4f7942dd'}
RELEASE = 'tracker-gate-20261230'
CACHE_SHA = '91751b5c2b74ac652dd2dcc9347dda5a7fa5350b13ec7d132d3968204dd5834a'
PHP = '/opt/cpanel/ea-php84/root/usr/bin/php'
home = Path('/home/servernetcloud')
app = home/'servernet_app'
cache = app/'bootstrap/cache/routes-v7.php'
op = home/'deploy-backups/web-release-executor/operator'
work = Path.cwd()
cap = work/'capsule'
here = Path(__file__).resolve().parent
repo = here.parents[2]
profile_name = RELEASE+'-profile.json'
modes = [0o644, 0o644, 0o600]

def require(ok, label):
    if not ok:
        raise RuntimeError(label)

def sha(data):
    return hashlib.sha256(data).hexdigest()

def verified(path, digest, mode=None):
    st = path.lstat()
    require(stat.S_ISREG(st.st_mode) and path.resolve() == path and st.st_uid == os.getuid()
            and (mode is None or stat.S_IMODE(st.st_mode) == mode), 'file changed: '+path.name)
    data = path.read_bytes()
    require(sha(data) == digest, 'digest changed: '+path.name)
    return data

def write_once(path, data):
    with path.open('xb') as f:
        f.write(data)
        f.flush()
        os.fsync(f.fileno())

def run(argv, cwd=work, seconds=60, **kwargs):
    return subprocess.check_output(argv, cwd=cwd, timeout=seconds, **kwargs)

def git_file(commit, name):
    require(re.fullmatch('[a-f0-9]{40}', commit), 'commit ID')
    return run(['git','--no-replace-objects','cat-file','blob',commit+':'+name], cwd=repo)

def package(create=False):
    for name, digest in REVIEW.items():
        verified(here/name, digest)
    profile = json.loads((here/profile_name).read_bytes())
    require(profile['release'] == RELEASE and len(profile['git_blobs']) == 3, 'profile scope')
    if create:
        cap.mkdir(mode=0o700)
        (cap/'sources').mkdir(mode=0o700)
    for name in ('manifest.json','reconciliation-overlays.json'):
        if create:
            data = git_file(profile['manifest_commit'], str((here/name).relative_to(repo)))
            require(sha(data) == REVIEW[name], 'unreviewed metadata')
            write_once(cap/name, data)
        verified(cap/name, REVIEW[name], 0o600)
    for i, pin in enumerate(profile['git_blobs']):
        out = cap/'sources'/f'{i:02d}'
        if create:
            data = git_file(profile['git_source_commit'], pin['source'])
            require(sha(data) == pin['sha256'], 'unreviewed git source')
            write_once(out, data)
        verified(out, pin['sha256'], 0o600)
    return json.loads((cap/'manifest.json').read_bytes())['files']

def operator(reviewed):
    pins = json.loads((here/'registry.json').read_bytes())['reviewed' if reviewed else 'base']
    for name, digest in pins.items():
        verified(op/name, digest, 0o600)

def preimages(rows, phase, create=False):
    from transaction import read_relative
    if create:
        (work/'preimages').mkdir(mode=0o700)
    for i, row in enumerate(rows):
        data, mode = read_relative(home, row['destination'])
        require(sha(data) == row[phase] and mode == modes[i], 'runtime drift: '+row['source'])
        saved = work/'preimages'/f'{i:02d}'
        if create:
            write_once(saved, data)
        verified(saved, row['before'], 0o600)

def routes(uncached=False, preserved=None):
    env = os.environ.copy()
    require('APP_ROUTES_CACHE' not in env and 'APP_CONFIG_CACHE' not in env, 'unexpected override')
    comparison = work/'comparison-only.php'
    require(not os.path.lexists(comparison), 'comparison occupied')
    if uncached:
        env['APP_ROUTES_CACHE'] = str(comparison)
    if preserved is not None:
        env['APP_ROUTES_CACHE'] = str(preserved)
    listing = json.loads(run([PHP,'artisan','route:list','--json','--no-ansi'], app, 25,
                             stderr=subprocess.DEVNULL, env=env))
    for row in listing:
        row.pop('path', None)
        row['name'] = re.sub(r'generated::[a-zA-Z0-9]{16}$','',row.get('name') or '') or None
    return sorted(json.dumps(r,sort_keys=True) for r in listing)

def verify_cache():
    verified(cache, CACHE_SHA, 0o644)
    require(not os.path.lexists(cache.parent/'config.php') and
            set(cache.parent.glob('routes-*.php')) == {cache}, 'route/config cache changed')
    before = routes()
    require(len(before) == 2847 and routes(True) == before, 'route table changed')
    print('Verified cached and uncached routes', len(before), flush=True)
    return before

def restore(saved, before=None):
    verified(saved, CACHE_SHA, 0o644)
    if not os.path.lexists(cache):
        baseline = routes(preserved=saved) if before is None else before
        require(routes(True) == baseline and not os.path.lexists(cache.parent/'config.php')
                and not any(cache.parent.glob('routes-*.php')), 'parallel route change, review before restoring')
        os.link(saved, cache)
    verified(cache, CACHE_SHA, 0o644)
    require(before is None or routes() == before, 'route table after restore')
    print('Verified original route cache restored', flush=True)

@contextmanager
def restore_locks():
    from transaction import shared_locks, ReleaseError
    with ExitStack() as stack:
        for i in range(31):
            try:
                stack.enter_context(shared_locks(home))
                break
            except ReleaseError as exc:
                if str(exc) != 'shared_release_lock_busy' or i == 30:
                    raise
                time.sleep(1)
        yield

@contextmanager
def maintenance(action):
    from transaction import shared_locks
    saved = work/(action+'-cache.php')
    with shared_locks(home):
        before = verify_cache()
        require(not os.path.lexists(saved) and work.stat().st_dev == cache.stat().st_dev, 'cache backup path')
        write_once(saved, verified(cache, CACHE_SHA, 0o644))
        saved.chmod(0o644)
        verified(saved, CACHE_SHA, 0o644)
        try:
            run([PHP,'artisan','route:clear','--no-ansi','--no-interaction'], app, 12)
            require(not os.path.lexists(cache) and routes() == before, 'uncached routes changed')
        except BaseException:
            restore(saved)
            raise
    try:
        # The operator takes shared_locks separately for each operation.
        yield
    finally:
        with restore_locks():
            restore(saved, before)

def release_op(*args):
    operator(True)
    try:
        raw = run([sys.executable,'-B',str(op/'release_operator.py'),'--release',RELEASE,*args], seconds=90)
    except subprocess.CalledProcessError as e:
        reason = json.loads(e.output or b'{}').get('reason','execution failed')
        raise RuntimeError('operator stopped: '+reason) from e
    value = json.loads(raw)
    print(value.get('status'), value.get('attempt',''), flush=True)
    return value

def activate(attempt, phase):
    for name in ('activate.py','activate.php'):
        verified(here/name, REVIEW[name])
    result = json.loads(run([sys.executable,'-B',str(here/'activate.py'),attempt,'--phase',phase], seconds=120))
    require(result['status']=='activated_verified' and result['attempt']==attempt
            and result['temporary_primary_removed'] is True and result['pools']
            and all(r['phase']==phase and r['files']==3 and r['status']=='ok' for r in result['pools']),
            'activation contract')
    print('Verified activation', phase, len(result['pools']), 'pools. HTTP verification still required.', flush=True)

def main(action):
    os.umask(0o077)
    def interrupt(signum, frame):
        raise InterruptedError('release interrupted')
    for signum in (signal.SIGTERM,signal.SIGHUP):
        signal.signal(signum,interrupt)
    require(os.geteuid()!=0 and Path.home()==home and work.is_relative_to(home)
            and not any(work.is_relative_to(d) for d in (app,home/'public_html',repo,op))
            and stat.S_IMODE(work.stat().st_mode)==0o700 and work.stat().st_uid==os.getuid(), 'private work dir')
    rows = package(action=='check')
    operator(action not in ('check','enroll'))
    sys.path.insert(0,str(op))
    from transaction import shared_locks
    if action=='recover-cache':
        with shared_locks(home):
            saved = next(p for p in (work/'rollback-cache.php',work/'install-cache.php') if p.exists())
            restore(saved)
            verify_cache()
        return
    before = 'after' if action in ('rollback','activate-after') else 'before'
    with shared_locks(home):
        preimages(rows, before, action=='check')
        if action in ('check','enroll'):
            verify_cache()
    marker = work/'preflight'
    if action in ('check','enroll'):
        run([PHP,'-l',str(here/'activate.php')])
        if action=='enroll':
            verified(marker, sha(Path(__file__).read_bytes()), 0o600)
        mode = 'check' if action=='check' else 'install'
        result = json.loads(run([sys.executable,'-B',str(here/'enroll.py'),mode,str(cap)],seconds=120))
        require(result['mode']==mode and result['reviewed']==result['previous']+1, 'profile verification')
        print(json.dumps(result), flush=True)
        if action=='check':
            write_once(marker, Path(__file__).read_bytes())
        else:
            operator(True)
        return
    attempt_file = work/'attempt'
    if action!='install':
        attempt = attempt_file.read_text()
        require(re.fullmatch(RELEASE+'-[a-f0-9]{24}',attempt), 'invalid attempt')
    if action.startswith('activate-'):
        return activate(attempt,before)
    policy = release_op('automation-status')
    require(policy['enabled'] is True and policy['requires_owner_signature'] is False
            and set(policy['actions'])=={'apply','rollback'}, 'owner authorization required')
    with maintenance(action):
        if action=='install':
            prepared = release_op('prepare',str(cap))
            require(prepared['status']=='prepared_automatically_authorized' and prepared['files']==3
                    and prepared['runtime_source_writes']==0 and prepared['requires_owner_signature'] is False,
                    'authorization missing')
            attempt = prepared['attempt']
            require(re.fullmatch(RELEASE+'-[a-f0-9]{24}',attempt), 'invalid attempt')
            write_once(attempt_file,attempt.encode())
            response = release_op('apply',attempt)
            expected, phase = 'installed_pending_activation_and_http','after'
        else:
            require(action=='rollback','unknown command')
            response = release_op('rollback',attempt)
            expected, phase = 'rolled_back_pending_activation_and_http','before'
        require(response['status']==expected and response['files']==3 and response['attempt']==attempt, 'transaction')
    with shared_locks(home):
        preimages(rows,phase)
    activate(attempt,phase)

if __name__=='__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action',choices=['check','enroll','install','rollback','activate-after','activate-before','recover-cache'])
    main(parser.parse_args().action)
