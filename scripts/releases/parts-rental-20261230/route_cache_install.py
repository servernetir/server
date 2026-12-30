"""Install or roll back only the reviewed parts rental release while Laravel's route cache is active.

The operator refuses to prepare a release while bootstrap/cache/routes-v7.php exists. This wrapper
sets that one file aside for the prepare/apply step and puts the same bytes back afterwards. It never
builds a new cache, never touches a config cache, and refuses releases that can change the routes.
`check` is read-only. Run only for this approved parts publication or recovery.
Derived from scripts/releases/search-growth/route_cache_install.py.
"""
import argparse
from contextlib import ExitStack, contextmanager
import hashlib
import json
import os
from pathlib import Path
import re
import signal
import stat
import subprocess
import sys
import tempfile
import time

HOME = Path('/home/servernetcloud')
APP = HOME/'servernet_app'
CACHE = APP/'bootstrap/cache/routes-v7.php'
BACKUPS = HOME/'deploy-backups'
OPERATOR = BACKUPS/'web-release-executor/operator'
PHP = '/opt/cpanel/ea-php84/root/usr/bin/php'
RELEASE = 'parts-rental-20261230'
DIGEST = '91751b5c2b74ac652dd2dcc9347dda5a7fa5350b13ec7d132d3968204dd5834a'
MANIFEST = '66621cc9c19fb902aa1e86c9b0243a6a1fc40f4db4c78333a17abd8383012468'
# Files that can add, remove or rename a route. Such a release needs a new cache, not the old one.
ROUTE_FILES = ('servernet_app/routes/', 'servernet_app/bootstrap/', 'servernet_app/config/',
               'servernet_app/app/Providers/', 'servernet_app/app/Http/Middleware/')


def require(ok, label):
    if not ok:
        raise RuntimeError(label)


def refuse_route_changes(destinations):
    found = [path for path in destinations if path.startswith(ROUTE_FILES)]
    require(not found, 'release_can_change_routes:' + ','.join(found))


def normalized(listing):
    """Route rows without the random suffix Laravel gives to unnamed routes."""
    rows = []
    for row in listing:
        row = {key: value for key, value in row.items() if key != 'path'}
        row['name'] = re.sub(r'generated::[a-zA-Z0-9]{16}$', '', row.get('name') or '') or None
        rows.append(json.dumps(row, sort_keys=True))
    return sorted(rows)


def verified(path, digest):
    info = path.lstat()
    require(stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid(), 'unsafe_file:' + path.name)
    data = path.read_bytes()
    require(hashlib.sha256(data).hexdigest() == digest, 'digest_changed:' + path.name)
    return data


def routes(uncached=False, saved=None):
    """List the routes from the live cache, from the source, or from a saved cache copy."""
    require('APP_ROUTES_CACHE' not in os.environ and 'APP_CONFIG_CACHE' not in os.environ, 'cache_override')
    env = dict(os.environ)
    if uncached:
        require(not os.path.lexists(BACKUPS/'no-such-route-cache.php'), 'source_probe_path_in_use')
        env['APP_ROUTES_CACHE'] = str(BACKUPS/'no-such-route-cache.php')
    if saved is not None:
        env['APP_ROUTES_CACHE'] = str(saved)
    return normalized(json.loads(subprocess.check_output(
        [PHP, 'artisan', 'route:list', '--json', '--no-ansi'],
        cwd=APP, timeout=60, stderr=subprocess.DEVNULL, env=env)))


def caches():
    return {path.name for path in CACHE.parent.iterdir()
            if path.name == 'config.php' or path.name.startswith('routes-')}


def verify_cache(digest):
    verified(CACHE, digest)
    require(caches() == {CACHE.name}, 'other_cache_present')
    before = routes()
    require(before and routes(uncached=True) == before, 'cached_routes_differ_from_source')
    return before


@contextmanager
def locks(patient=False):
    from transaction import ReleaseError, shared_locks
    with ExitStack() as stack:
        for attempt in range(61 if patient else 1):
            try:
                stack.enter_context(shared_locks(HOME))
                break
            except ReleaseError as error:
                if not patient or str(error) != 'shared_release_lock_busy' or attempt == 60:
                    raise
                time.sleep(1)
        yield


def restore(saved, digest):
    """Put the file back only while it still describes the source.

    The operator takes the shared lock itself, so another release can run while the cache is away.
    If it changed the routes, the site stays on the correct uncached routes and this stops with an error.
    """
    verified(saved, digest)
    if not os.path.lexists(CACHE):
        require(not caches(), 'another_cache_appeared')
        require(routes(saved=saved) == routes(uncached=True), 'cache_left_out_because_routes_changed')
        os.link(saved, CACHE)
    verified(CACHE, digest)


@contextmanager
def set_aside(work, digest):
    """Hold the cache out of the way, then put the same file back whatever happens in between."""
    saved = work/'routes-v7.php'
    try:
        with locks():
            before = verify_cache(digest)
            # Keep the original inode, mode and any pre-existing backup links intact.
            os.link(CACHE, saved, follow_symlinks=False)
            verified(saved, digest)
            require(saved.samefile(CACHE), 'cache_changed_before_hold')
            CACHE.unlink()
        yield before
    finally:
        if os.path.lexists(saved):
            with locks(patient=True):
                restore(saved, digest)
                # Retain independent recovery bytes in the private work directory.
                if saved.samefile(CACHE):
                    copy = work/'recovery.tmp'
                    with copy.open('xb') as handle:
                        handle.write(verified(saved, digest))
                        handle.flush()
                        os.fsync(handle.fileno())
                    copy.chmod(stat.S_IMODE(saved.stat().st_mode))
                    verified(copy, digest)
                    os.replace(copy, saved)


def operate(release, *arguments):
    process = subprocess.run([sys.executable, '-B', str(OPERATOR/'release_operator.py'), '--release', release,
                              *arguments], cwd=OPERATOR, timeout=180, capture_output=True, text=True)
    print(process.stdout.strip(), flush=True)
    require(process.returncode == 0, 'operator_stopped:' + arguments[0])
    return json.loads(process.stdout)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=['check', 'install', 'rollback', 'restore'])
    parser.add_argument('release')
    parser.add_argument('cache_sha256')
    parser.add_argument('--attempt', help='needed by rollback')
    parser.add_argument('--work', help='folder name printed by the interrupted run, needed by restore')
    args = parser.parse_args()
    release, digest = args.release, args.cache_sha256
    require(os.getuid() != 0 and Path.home() == HOME, 'unexpected_account')
    require(release == RELEASE and digest == DIGEST, 'invalid_arguments')
    if args.action == 'rollback':
        require(re.fullmatch(re.escape(release) + r'-[a-f0-9]{24}', args.attempt or ''), 'invalid_attempt')
    os.umask(0o077)

    def interrupted(number, frame):
        raise InterruptedError('interrupted')
    for number in (signal.SIGTERM, signal.SIGHUP, signal.SIGINT):
        signal.signal(number, interrupted)
    sys.path.insert(0, str(OPERATOR))
    from bundle import profile
    capsule = BACKUPS/('capsule-' + release)
    require(profile(release)['manifest_sha256'] == MANIFEST, 'profile_manifest_changed')
    manifest = verified(capsule/'manifest.json', MANIFEST)
    refuse_route_changes([row['destination'] for row in json.loads(manifest)['files']])
    if args.action == 'restore':
        work = BACKUPS/(args.work or '')
        require(work.parent == BACKUPS and work.name.startswith(f'route-cache-{release}-')
                and work.is_dir() and not work.is_symlink(), 'invalid_work')
        with locks(patient=True):
            restore(work/'routes-v7.php', digest)
        print(json.dumps({'status': 'cache_restored'}))
        return
    if args.action == 'check':
        with locks():
            print(json.dumps({'status': 'cache_matches_source', 'routes': len(verify_cache(digest))}))
        return
    # A new folder for every run: a refused run never blocks the next one, and no recovery copy is reused.
    work = Path(tempfile.mkdtemp(prefix=f'route-cache-{release}-{args.action}-', dir=BACKUPS))
    print(json.dumps({'work': work.name}), flush=True)
    attempt = args.attempt
    with set_aside(work, digest) as before:
        if args.action == 'install':
            attempt = operate(release, 'prepare', str(capsule))['attempt']
            operate(release, 'apply', attempt)
            try:
                require(routes(uncached=True) == before, 'routes_changed')
            except BaseException:
                operate(release, 'rollback', attempt)
                raise
        else:
            operate(release, 'rollback', attempt)
    require(routes() == before, 'routes_differ_after_restore')
    print(json.dumps({'status': 'done_cache_restored_activation_pending', 'attempt': attempt, 'routes': len(before)}))


if __name__ == '__main__':
    main()
