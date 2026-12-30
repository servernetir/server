"""Enroll the reviewed storage login release in the installed operator.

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

sys.dont_write_bytecode = True

HOME = Path('/home/servernetcloud')
ROOT = HOME / 'deploy-backups/web-release-executor'
HERE = Path(__file__).resolve().parent
RELEASE = 'storage-login-20261230'
NEW = {RELEASE + '-profile.json', 'storage_login_scope.py'}
CHANGED = {'bundle.py', 'transaction.py', 'release_operator.py'}
BEFORE = {
    "bundle.py": "0f0226e6e818eb2157e6553c17e120d81cb6e95629b67ad7b0e5835ff338d70a",
    "transaction.py": "420c7f5bc4d990a58cc24d758a31bc2f86ccd72cf5977c91d0e29ad1990d6770",
    "release_operator.py": "f85032f778f61f455b87803de8a53f0acf4dd12771749883534ef3e0e2fea6a4"
}
AFTER = {
    "bundle.py": "5a93f24b9211fbaa257524319c0f1171f606bfb97cdeb892175878383c58653d",
    "transaction.py": "6ecb64e908602e794e0eaa70df9c222e6ee99a949b681ab2a494076dd014a98f",
    "release_operator.py": "0e009d81ff1772917739de913f3af55fcc0a029b942a5788d8ea52efe596526f",
    "storage-login-20261230-profile.json": "75ccebca973956608135b1a75fbd7a2a47c4f5af941c3edaa225bf94c9bdd6ca",
    "storage_login_scope.py": "34a2ff5b50267f8f5637c1d863970bb2ff8c30e5e524fd61722db449c5fe02f5"
}
CATALOGUE_SHA256 = "96cf57f4dd06c7af4a574d4fbc746504af83f6709aa73a13dd551de809314c32"
ANCHORS = {
    "bundle.py": [
        "import parts_rental_scope as parts_rental\n",
        "    parts_rental.RELEASE: parts_rental.RELEASE + '-profile.json',\n",
        "                                     parts_rental.RELEASE,\n",
        "    if release == parts_rental.RELEASE:\n        require(parts_rental.matches(enrolled, parts_rental.PROFILE_DIGEST), 'invalid_parts_rental_profile')\n",
        "    if release == parts_rental.RELEASE:\n        require(parts_rental.matches(enrolled, parts_rental.PROFILE_DIGEST) and parts_rental.matches(rows, parts_rental.ROWS_DIGEST),\n                'invalid_parts_rental_scope')\n        return\n",
        "    if enrolled['release'] == parts_rental.RELEASE:\n        require(parts_rental.matches(overlays, parts_rental.OVERLAYS_DIGEST)\n                and overlays_raw == canonical(overlays), 'invalid_parts_rental_overlays')\n"
    ],
    "transaction.py": [
        "import parts_rental_scope as parts_rental\n",
        "    if release == parts_rental.RELEASE and not parts_rental.matches(rows, parts_rental.ROWS_DIGEST):\n        raise ReleaseError('invalid_parts_rental_transaction_scope')\n"
    ],
    "release_operator.py": [
        "import parts_rental_scope as parts_rental\n",
        "                                       parts_rental.RELEASE,\n"
    ]
}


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
            and len(before) == 549 and len(after) == len(before) + len(NEW)
            and set(after) - set(before) == NEW and set(before) <= set(after),
            'unexpected_enrollment_scope')
    require(sha(json.dumps(before, sort_keys=True, separators=(',', ':')).encode()) == CATALOGUE_SHA256,
            'different_installed_catalogue')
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


def reviewed_additions(name, installed, reviewed):
    # The installed catalogue contains separately accepted profiles. Add only
    # the exact lines reviewed in Git, with both installed fingerprints pinned.
    require(name in CHANGED and sha(installed) == BEFORE[name], 'unexpected_base')
    output = installed
    for marker in ANCHORS[name]:
        source = marker.encode()
        addition = source.replace(b'parts_rental', b'storage_login')
        require(source != addition and output.count(source) == 1 and addition not in output
                and reviewed.count(source + addition) == 1, 'registration_conflict')
        output = output.replace(source, source + addition, 1)
    require(sha(output) == AFTER[name], 'unexpected_result')
    return output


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
    stage = ROOT / ('operator-storage-login-' + args.commit[:12])
    backup = ROOT / ('operator-before-storage-login-' + args.commit[:12])
    require(not stage.exists() and not backup.exists(), 'enrollment_attempt_exists_inspect_before_retry')
    stage.mkdir(mode=0o700)

    # Fetch only the pinned new/changed files from the reviewed commit. Preserve
    # every old profile, helper and delegation policy module byte for byte.
    for name in sorted(NEW | CHANGED):
        data = subprocess.check_output(
            ['git', '-C', str(HERE.parents[2]), 'show', args.commit + ':scripts/web-release-executor/' + name],
            timeout=30)
        require(len(data) <= 2*1024*1024, 'operator_source_too_large')
        if name in CHANGED:
            data = reviewed_additions(name, (current / name).read_bytes(), data)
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
