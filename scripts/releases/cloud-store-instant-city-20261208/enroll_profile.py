"""Enroll the cloud-store live follow-up registry and its instant-city profile.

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
RELEASE = 'cloud-store-instant-city-20261208'
NEW = {RELEASE + '-profile.json'}
CHANGED = {'bundle.py', 'transaction.py', 'release_operator.py', 'cloud_store_live_scope.py'}
BEFORE = {'bundle.py': 'ed865f529761a40891fb7a58dc0c51078f5ff2ae2a987b3aad763fa9cb3af9a1', 'transaction.py': '0f1d4f437b6ff1c1fb9621b2bf998a0ea8f29c0aabab4526411d8716221d93da', 'release_operator.py': '963c6b0e8019c23a3ed26973b4f2a755ea4a26c4111a5c7572fc31dd0ec98b3d', 'cloud_store_live_scope.py': 'bcdfa7753b327a3334b8ed3ee20c5d0f7f2457963608e49e80364ab71bc22dd0'}
AFTER = {'bundle.py': 'b4319869b239e0e38443b98deca48530048514f0ea8b36b3a09fee9404f0b2fd', 'transaction.py': '09580b27e661da32a89c9a27e80f68e31e5aa8c0397301cdec831b555a68d4fb', 'release_operator.py': '5ae787d796f012d8a7e770886efb1401069f71deeb629a778ad6224cb7cb52f4', 'cloud_store_live_scope.py': '585ca3b1067cf8a403decb79511dea060f9e71c912653eedc31b61749e6edae6', 'cloud-store-instant-city-20261208-profile.json': '6584d97381e29ebc544b6f8b2d5370cbd93ecc44fd4758f1078aa61c53f3bcac'}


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


CACHE = '__pycache__'


def entries(directory):
    # A bytecode cache directory left by earlier operator runs is not part of
    # the reviewed catalogue. It is neither hashed nor carried to the stage;
    # Python ignores stale bytecode whose source size/mtime differ.
    names = []
    for path in directory.iterdir():
        if path.name == CACHE:
            info = path.lstat()
            require(stat.S_ISDIR(info.st_mode) and not path.is_symlink() and info.st_uid == os.getuid(),
                    'unsafe_operator_cache')
            continue
        names.append(path)
    return names


def verify(directory, pins):
    require({p.name for p in entries(directory)} == set(pins), 'operator_catalog_changed')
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
    before = {p.name: digest(p) for p in entries(current)}
    require(not (set(before) & NEW) and all(before.get(k) == v for k, v in BEFORE.items()),
            'changed_operator_preimage')
    after = before | AFTER
    validate_scope(before, after)
    verify(current, before)
    stage = ROOT / ('operator-cloud-store-instant-' + args.commit[:12])
    backup = ROOT / ('operator-before-cloud-store-instant-' + args.commit[:12])
    require(not stage.exists() and not backup.exists(), 'enrollment_attempt_exists_inspect_before_retry')
    stage.mkdir(mode=0o700)

    # Fetch only the five new/changed files from the reviewed commit. Preserve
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
