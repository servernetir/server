"""Enroll only the reviewed, exact delivery-aware refund policy profile.

Run the immutable reviewed copy in the owner-approved release channel. The
application capsule has no enrollment authority. Never change owner policy.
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
ROOT = HOME / 'deploy-backups/web-release-executor'
HERE = Path(__file__).resolve().parent
RELEASE = 'refund-delivery-history-20261203'
NEW = {'refund_history_scope.py', RELEASE + '-profile.json'}
CHANGED = {'bundle.py', 'transaction.py', 'release_operator.py'}
BEFORE = {'bundle.py': '11ab2c7050d5e475377f1f5a93afe162fb992c6ce7c15561dca29fd7e05d726a', 'transaction.py': 'afa0e59fc04fde60b1ef6370e3de0e68b77b3c519591480a9d52949383fe8809', 'release_operator.py': 'a45c04d410945bdd9fc7b0e41bc6792286f24b9fc96ec94d6fb8ad271ed75f59'}
AFTER = {'bundle.py': 'd7675d451729d03a5a2691b76cdf5f1f121a9cf3298d14750f12a1f4dd582e06', 'transaction.py': '1763ee35f82db96a38e92eb6109a0d8ab15cd080488e98c0bc8e133693088ba3', 'release_operator.py': '3d9c8cdcb8e7c57973b0c59829723e2f827fbc69b7becbf19d884521ccfe909c', 'refund_history_scope.py': '5bf896fb1fd2d9969ff9c3b45332213502e07801d6d90467d5760abb32158a56', 'refund-delivery-history-20261203-profile.json': 'fba64213d19427279806e1bd9753d182255cf44663002102e0bc8e86d7cd17e1'}


def require(condition, reason):
    if not condition:
        raise RuntimeError(reason)


def sha(data):
    return hashlib.sha256(data).hexdigest()


def digest(path):
    info = path.lstat()
    require(stat.S_ISREG(info.st_mode) and not path.is_symlink()
            and info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o600,
            'unsafe_operator_file')
    return sha(path.read_bytes())


def put(path, data, expected):
    require(sha(data) == expected, 'operator_source_digest_mismatch')
    fd = os.open(path, os.O_CREAT | os.O_EXCL | os.O_WRONLY | os.O_NOFOLLOW, 0o600)
    with os.fdopen(fd, 'wb') as stream:
        stream.write(data)
        stream.flush()
        os.fsync(stream.fileno())
    if path.suffix == '.py':
        compile(data, path.name, 'exec')


def validate_scope(before, after):
    require(isinstance(before, dict) and isinstance(after, dict)
            and 0 < len(before) < 512 and len(after) == len(before) + len(NEW)
            and set(after) - set(before) == NEW and set(before) <= set(after),
            'unexpected_enrollment_scope')
    require({name for name in before if before[name] != after[name]} == CHANGED,
            'unexpected_operator_changes')
    for name, value in [*before.items(), *after.items()]:
        require(re.fullmatch(r'[a-z0-9_-]+\.(?:py|json|php)', name)
                and re.fullmatch(r'[a-f0-9]{64}', value), 'invalid_operator_pin')


def verify(directory, pins):
    require({p.name for p in directory.iterdir()} == set(pins), 'operator_catalog_changed')
    require(all(digest(directory / name) == expected for name, expected in pins.items()),
            'operator_preimage_or_stage_drift')


def profiles(directory):
    output = subprocess.check_output([sys.executable, '-B', '-c',
        "import json; from bundle import PROFILE_NAMES,profile; [profile(r) for r in PROFILE_NAMES]; print(json.dumps(sorted(PROFILE_NAMES)))"],
        cwd=directory, timeout=20)
    values = json.loads(output)
    require(isinstance(values, list) and len(values) == len(set(values)), 'invalid_profile_list')
    return set(values)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--commit', required=True)
    args = parser.parse_args()
    require(os.getuid() != 0 and Path.home() == HOME and re.fullmatch(r'[a-f0-9]{40}', args.commit),
            'invalid_operator_account_or_commit')
    current = ROOT / 'operator'
    for folder in (HOME, HOME / 'deploy-backups', ROOT, current):
        info = folder.lstat()
        require(stat.S_ISDIR(info.st_mode) and not folder.is_symlink()
                and info.st_uid == os.getuid() and not info.st_mode & 0o022,
                'unsafe_operator_directory')
    before = {p.name: digest(p) for p in current.iterdir()}
    require(not (set(before) & NEW) and all(before.get(k) == v for k, v in BEFORE.items()),
            'changed_operator_preimage')
    after = before | AFTER
    validate_scope(before, after)
    verify(current, before)
    stage = ROOT / ('operator-refund-history-' + args.commit[:12])
    backup = ROOT / ('operator-before-refund-history-' + args.commit[:12])
    require(not stage.exists() and not backup.exists(), 'enrollment_attempt_exists_inspect_before_retry')
    stage.mkdir(mode=0o700)

    # Fetch only the five new/changed bytes from the reviewed commit. Preserve
    # every old profile, helper and delegation policy module byte for byte.
    for name in sorted(NEW | CHANGED):
        url = f'https://raw.githubusercontent.com/servernetir/server/{args.commit}/scripts/web-release-executor/{name}'
        with urllib.request.urlopen(url, timeout=30) as response:
            data = response.read(2*1024*1024 + 1)
        require(len(data) <= 2*1024*1024, 'operator_source_too_large')
        put(stage / name, data, after[name])

    sys.path.insert(0, str(current))
    from transaction import shared_locks
    with shared_locks(HOME):
        verify(current, before)
        old_profiles = profiles(current)
        require(old_profiles and RELEASE not in old_profiles, 'unexpected_existing_profiles')
        for name in sorted(set(before) - CHANGED):
            put(stage / name, (current / name).read_bytes(), after[name])
        verify(stage, after)
        require(profiles(stage) == old_profiles | {RELEASE}, 'existing_profiles_changed')
        os.rename(current, backup)
        try:
            os.rename(stage, current)
        except BaseException:
            if not current.exists():
                os.rename(backup, current)
            raise
        verify(current, after)
        fd = os.open(ROOT, os.O_DIRECTORY | os.O_NOFOLLOW)
        try:
            os.fsync(fd)
        finally:
            os.close(fd)
    print(json.dumps({'status': 'reviewed_fixed_profile_enrolled', 'commit': args.commit,
                      'files': len(after), 'preserved_profiles': len(old_profiles), 'profiles': len(old_profiles) + 1,
                      'backup': str(backup), 'owner_policy_changed': False}))


if __name__ == '__main__':
    main()
