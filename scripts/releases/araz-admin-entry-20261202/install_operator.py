"""Enroll this reviewed fixed profile; preserve every existing profile and owner policy.

Run only from the reviewed immutable checkout after CI and explicit project authorization.
The separate application capsule has no enrollment authority.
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

# Importing the writable installed catalog must not mutate its exact file set.
sys.dont_write_bytecode = True

HOME = Path('/home/servernetcloud')
HERE = Path(__file__).resolve().parent
ROOT = HOME/'deploy-backups/web-release-executor'


def require(condition, reason):
    if not condition:
        raise RuntimeError(reason)


def digest(path):
    info = path.lstat()
    require(stat.S_ISREG(info.st_mode) and not path.is_symlink() and info.st_uid == os.getuid()
            and stat.S_IMODE(info.st_mode) == 0o600, 'unsafe_operator_file')
    return hashlib.sha256(path.read_bytes()).hexdigest()


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--commit', required=True)
    args = parser.parse_args()
    require(os.getuid() != 0 and Path.home() == HOME and re.fullmatch('[a-f0-9]{40}', args.commit), 'invalid_operator_account_or_commit')
    before = json.loads((HERE/'operator-before.json').read_text())
    after = json.loads((HERE/'operator-after.json').read_text())
    require(set(after) - set(before) == {'araz_admin_scope.py', 'araz-admin-entry-profile.json'}
            and len(before) == 45 and len(after) == 47, 'unexpected_enrollment_scope')
    changed = {name for name in before if before[name] != after[name]}
    require(changed == {'bundle.py', 'transaction.py', 'release_operator.py'}, 'unexpected_operator_changes')
    for folder in (HOME, HOME/'deploy-backups', ROOT, ROOT/'operator'):
        info = folder.lstat()
        require(stat.S_ISDIR(info.st_mode) and not folder.is_symlink() and info.st_uid == os.getuid()
                and not info.st_mode & 0o022, 'unsafe_operator_directory')
    current = ROOT/'operator'
    stage = ROOT/('operator-araz-admin-' + args.commit[:12])
    backup = ROOT/('operator-before-araz-admin-' + args.commit[:12])
    require(not stage.exists() and not backup.exists(), 'enrollment_attempt_exists_inspect_before_retry')
    stage.mkdir(mode=0o700)
    for name, expected in after.items():
        require(re.fullmatch(r'[a-z0-9_-]+\.(?:py|json|php)', name), 'invalid_operator_name')
        url = f'https://raw.githubusercontent.com/servernetir/server/{args.commit}/scripts/web-release-executor/{name}'
        with urllib.request.urlopen(url, timeout=30) as response:
            data = response.read(2*1024*1024+1)
        require(len(data) <= 2*1024*1024 and hashlib.sha256(data).hexdigest() == expected, 'reviewed_operator_source_changed')
        fd = os.open(stage/name, os.O_CREAT | os.O_EXCL | os.O_WRONLY | os.O_NOFOLLOW, 0o600)
        with os.fdopen(fd, 'wb') as stream:
            stream.write(data)
            stream.flush()
            os.fsync(stream.fileno())
        if name.endswith('.py'):
            compile(data, name, 'exec')
    sys.path.insert(0, str(current))
    from transaction import shared_locks
    with shared_locks(HOME):
        require({f.name for f in current.iterdir()} == set(before), 'operator_catalog_changed')
        require(all(digest(current/name) == expected for name, expected in before.items()), 'operator_preimage_drift')
        require(all(digest(stage/name) == expected for name, expected in after.items()), 'staged_operator_drift')
        # All old catalog and authorization files are byte-identical.
        require(all(before[name] == after[name] for name in before if name.endswith('.json')
                    or name == 'delegated_authorization.py'), 'existing_authorization_changed')
        subprocess.run([sys.executable, '-B', '-c',
                        "from bundle import PROFILE_NAMES,profile; [profile(r) for r in PROFILE_NAMES]; assert len(PROFILE_NAMES)==29"],
                       cwd=stage, check=True, timeout=15, stdout=subprocess.DEVNULL)
        os.rename(current, backup)
        try:
            os.rename(stage, current)
            require(all(digest(current/name) == expected for name, expected in after.items()), 'installed_operator_drift')
        except BaseException:
            if not current.exists():
                os.rename(backup, current)
            raise
        fd = os.open(ROOT, os.O_DIRECTORY | os.O_NOFOLLOW)
        try:
            os.fsync(fd)
        finally:
            os.close(fd)
    print(json.dumps({'status':'reviewed_fixed_profile_enrolled','commit':args.commit,'files':47,
        'preserved_profiles':28,'profiles':29,'backup':str(backup),'owner_policy_changed':False}))


if __name__ == '__main__':
    main()
