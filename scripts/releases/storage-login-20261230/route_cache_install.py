"""Cache-preserving publication for the reviewed storage login response change only.

The only changed code runs after the authentication redirect. Verify the entire
one-file manifest, compare the effective route tables on each side, and use the
installed operator and the pinned cache helper for all writes and recovery.
"""
import argparse
import hashlib
import importlib.util
import json
import os
from pathlib import Path
import re
import signal
import sys
import tempfile

RELEASE = 'storage-login-20261230'
MANIFEST = 'ab8f5a6cd7dba0c041dd7afca3c24934cd633c3aa554c7a1eab81e6247dbf3a3'
CACHE = '91751b5c2b74ac652dd2dcc9347dda5a7fa5350b13ec7d132d3968204dd5834a'
HELPER = 'a0078866da3729d7d2e3117664f1206ad4326cf2dbd07030bcb1b8d61242da70'
EXPECTED = {
    "source": "website/app/Http/Middleware/ConsoleHost.php",
    "destination": "servernet_app/app/Http/Middleware/ConsoleHost.php",
    "operation": "replace",
    "before": "f12c719c1e82f950c541e7366d1f0e33fa60c3618dfc88888ec6ffbde8b60e3c",
    "after": "120829f632460d31f03f7cbea602f8494d7d924c96d3844e8eb336061759d3b5"
}


def require(ok, label):
    if not ok:
        raise RuntimeError(label)


def helper():
    path = Path(__file__).resolve().parents[1]/'parts-rental-20261230/route_cache_install.py'
    require(not path.is_symlink() and hashlib.sha256(path.read_bytes()).hexdigest() == HELPER, 'helper_changed')
    spec = importlib.util.spec_from_file_location('storage_cache_tools', path)
    tool = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(tool)
    return tool


def validate(manifest, profile):
    require(profile['release'] == RELEASE and profile['manifest_sha256'] == MANIFEST
            and hashlib.sha256(manifest).hexdigest() == MANIFEST, 'invalid_manifest')
    data = json.loads(manifest)
    require(data['release'] == RELEASE and data['files'] == [EXPECTED], 'unexpected_files')


def apply(tool, capsule, before):
    prepared = tool.operate(RELEASE, 'prepare', str(capsule))
    attempt = prepared['attempt']
    require(prepared['status'] == 'prepared_automatically_authorized' and prepared['files'] == 1
            and re.fullmatch(RELEASE + '-[a-f0-9]{24}', attempt), 'review_required')
    tool.operate(RELEASE, 'apply', attempt)
    try:
        require(tool.routes(uncached=True) == before, 'routes_changed')
    except BaseException:
        tool.operate(RELEASE, 'rollback', attempt)
        raise
    return attempt


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=['check', 'install', 'rollback', 'restore'])
    parser.add_argument('--attempt')
    parser.add_argument('--work')
    args = parser.parse_args()
    tool = helper()
    require(os.getuid() != 0 and Path.home() == tool.HOME, 'unexpected_account')
    os.umask(0o077)

    def interrupted(number, frame):
        raise InterruptedError('interrupted')
    for number in (signal.SIGTERM, signal.SIGHUP, signal.SIGINT):
        signal.signal(number, interrupted)
    sys.path.insert(0, str(tool.OPERATOR))
    from bundle import profile
    capsule = tool.BACKUPS/('capsule-' + RELEASE)
    validate(tool.verified(capsule/'manifest.json', MANIFEST), profile(RELEASE))
    if args.action == 'check':
        with tool.locks():
            print(json.dumps({'status': 'cache_matches_source', 'routes': len(tool.verify_cache(CACHE))}))
        return
    if args.action == 'restore':
        work = tool.BACKUPS/(args.work or '')
        require(work.parent == tool.BACKUPS and work.name.startswith('route-cache-' + RELEASE + '-')
                and work.is_dir() and not work.is_symlink(), 'invalid_work')
        with tool.locks(patient=True):
            tool.restore(work/'routes-v7.php', CACHE)
        print(json.dumps({'status': 'cache_restored'}))
        return
    attempt = args.attempt
    if args.action == 'rollback':
        require(re.fullmatch(RELEASE + '-[a-f0-9]{24}', attempt or ''), 'invalid_attempt')
    work = Path(tempfile.mkdtemp(prefix=f'route-cache-{RELEASE}-{args.action}-', dir=tool.BACKUPS))
    print(json.dumps({'work': work.name}), flush=True)
    with tool.set_aside(work, CACHE) as before:
        if args.action == 'install':
            attempt = apply(tool, capsule, before)
        else:
            tool.operate(RELEASE, 'rollback', attempt)
    require(tool.routes() == before, 'routes_differ_after_restore')
    print(json.dumps({'status': 'done_cache_restored_activation_pending', 'attempt': attempt, 'routes': len(before)}))


if __name__ == '__main__':
    main()
