"""Enroll only the reviewed four-destination SEO KB release profile.

Requires the owner's explicit scope approval, an immutable reviewed Git commit,
the existing release locks and the exact installed catalog preimage. This
installer never alters the standing delegation policy or any existing profile.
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
import urllib.request

sys.dont_write_bytecode = True
HOME = Path('/home/servernetcloud')
ROOT = HOME/'deploy-backups/web-release-executor'
HERE = Path(__file__).resolve().parent
NEW = {'seo_kb_scope.py', 'seo-kb-content-discovery-profile.json'}
CHANGED = {'bundle.py', 'transaction.py', 'release_operator.py'}
RELEASE = 'seo-kb-content-discovery-20261202'


def require(condition, reason):
    if not condition:
        raise RuntimeError(reason)


def check_maps(before, after):
    require(len(before) == 59 and len(after) == 61
            and set(after) - set(before) == NEW and not set(before) - set(after),
            'unexpected_enrollment_scope')
    require({name for name in before if before[name] != after[name]} == CHANGED,
            'unexpected_operator_changes')
    require(sum(name.endswith('-profile.json') for name in before) == 40
            and sum(name.endswith('-profile.json') for name in after) == 41,
            'unexpected_profile_count')
    require(all(re.fullmatch(r'[a-z0-9_-]+\.(?:py|json|php)', name)
                and isinstance(value, str) and re.fullmatch('[a-f0-9]{64}', value)
                for name, value in after.items()), 'invalid_operator_map')
    require(all(before[name] == after[name] for name in before if name.endswith('.json')
                or name == 'delegated_authorization.py'), 'existing_authorization_changed')


def digest(data):
    return hashlib.sha256(data).hexdigest()


def read_private(path):
    fd = os.open(path, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK)
    with os.fdopen(fd, 'rb') as stream:
        info = os.fstat(stream.fileno())
        require(stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid()
                and info.st_nlink == 1 and stat.S_IMODE(info.st_mode) == 0o600
                and 0 < info.st_size <= 2*1024*1024, 'unsafe_operator_file')
        data = stream.read(2*1024*1024+1)
        end = os.fstat(stream.fileno())
        require(len(data) == info.st_size and end.st_size == info.st_size
                and end.st_mtime_ns == info.st_mtime_ns and end.st_ctime_ns == info.st_ctime_ns,
                'operator_file_changed_during_read')
        return data


def write_private(path, data):
    fd = os.open(path, os.O_CREAT | os.O_EXCL | os.O_WRONLY | os.O_NOFOLLOW, 0o600)
    with os.fdopen(fd, 'wb') as stream:
        stream.write(data)
        stream.flush()
        os.fsync(stream.fileno())


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--commit', required=True)
    args = parser.parse_args()
    require(os.getuid() != 0 and Path.home() == HOME and re.fullmatch('[a-f0-9]{40}', args.commit),
            'invalid_operator_account_or_commit')
    before = json.loads((HERE/'operator-before.json').read_text())
    after = json.loads((HERE/'operator-after.json').read_text())
    check_maps(before, after)
    for folder in (HOME, HOME/'deploy-backups', ROOT, ROOT/'operator'):
        info = folder.lstat()
        require(stat.S_ISDIR(info.st_mode) and not folder.is_symlink() and info.st_uid == os.getuid()
                and not info.st_mode & 0o022, 'unsafe_operator_directory')
    current = ROOT/'operator'
    stage = ROOT/('operator-seo-kb-' + args.commit[:12])
    backup = ROOT/('operator-before-seo-kb-' + args.commit[:12])
    require(not stage.exists() and not backup.exists(), 'enrollment_attempt_exists_inspect_before_retry')
    stage.mkdir(mode=0o700)
    # Fetch only the five explicitly reviewed files, never any other profile from Git.
    for name in sorted(NEW | CHANGED):
        url = f'https://raw.githubusercontent.com/servernetir/server/{args.commit}/scripts/web-release-executor/{name}'
        with urllib.request.urlopen(url, timeout=30) as response:
            data = response.read(2*1024*1024+1)
        require(len(data) <= 2*1024*1024 and digest(data) == after[name], 'reviewed_operator_source_changed')
        if name.endswith('.py'):
            compile(data, name, 'exec')
        write_private(stage/name, data)
    require({f.name for f in current.iterdir()} == set(before)
            and all(digest(read_private(current/name)) == expected for name, expected in before.items()),
            'operator_preimage_drift')
    sys.path.insert(0, str(current))
    from transaction import shared_locks
    with shared_locks(HOME):
        require({f.name for f in current.iterdir()} == set(before), 'operator_catalog_changed')
        for name, expected in before.items():
            data = read_private(current/name)
            require(digest(data) == expected, 'operator_preimage_drift')
            if name not in CHANGED:
                write_private(stage/name, data)
        require({f.name for f in stage.iterdir()} == set(after)
                and all(digest(read_private(stage/name)) == expected for name, expected in after.items()),
                'staged_operator_drift')
        def catalog(directory):
            output = subprocess.run([sys.executable, '-B', '-c',
                                     "import json; from bundle import PROFILE_NAMES,profile; "
                                     "[profile(r) for r in PROFILE_NAMES]; print(json.dumps(PROFILE_NAMES))"],
                                    cwd=directory, check=True, timeout=15, capture_output=True).stdout
            return json.loads(output)
        previous_profiles = catalog(current)
        require(len(previous_profiles) == 40 and RELEASE not in previous_profiles, 'unexpected_prior_profiles')
        require(catalog(stage) == previous_profiles | {RELEASE: 'seo-kb-content-discovery-profile.json'},
                'existing_profile_mapping_changed')
        # Recheck source paths under the existing locks immediately before switching.
        require({f.name for f in current.iterdir()} == set(before)
                and all(digest(read_private(current/name)) == expected for name, expected in before.items()),
                'operator_preimage_drift')
        def sync_directory(directory):
            fd = os.open(directory, os.O_DIRECTORY | os.O_NOFOLLOW)
            try:
                os.fsync(fd)
            finally:
                os.close(fd)
        sync_directory(stage)
        os.rename(current, backup)
        try:
            os.rename(stage, current)
            require({f.name for f in current.iterdir()} == set(after)
                    and all(digest(read_private(current/name)) == expected for name, expected in after.items()),
                    'installed_operator_drift')
            sync_directory(ROOT)
        except BaseException as original:
            if current.exists():
                os.rename(current, stage)
            os.rename(backup, current)
            sync_directory(ROOT)
            raise RuntimeError('operator_install_failed_and_previous_catalog_restored') from original
    print(json.dumps({'status':'reviewed_fixed_profile_enrolled','commit':args.commit,'files':61,
        'preserved_profiles':40,'profiles':41,'backup':str(backup),'owner_policy_changed':False}))


if __name__ == '__main__':
    main()

