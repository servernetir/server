"""Enroll the reviewed parts rental release in the installed operator.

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
RELEASE = 'parts-rental-20261230'
NEW = {RELEASE + '-profile.json', 'parts_rental_scope.py'}
CHANGED = {'bundle.py', 'transaction.py', 'release_operator.py'}
BEFORE = {
    "bundle.py": "b8c0f322d93f863d4949c22266cc46b7cbb7bde57c44ada8fba347d78cfee402",
    "transaction.py": "754194b86de0a7cb88d8986157e7ce056cbd4148ba7ec713eebb3922c204026d",
    "release_operator.py": "73d46a8254830dd339de5ef5acd299e022ba26024fb0fb02038d7e90bde6f661"
}
AFTER = {
    "bundle.py": "b6cb76e1f538488fec0d688c32d5f77a6c3a15e57131cec1e07d441a496c2b1b",
    "transaction.py": "4062bcdc5d8a8d93709afa0f5a1e62250ad60a7e28d4b5e984dd358b65bb16ee",
    "release_operator.py": "960e6979750f588cbc53bb9e6dbc24f250aaaeb3035561f9c73104c152b6e64c",
    "parts-rental-20261230-profile.json": "f40b1149dcb229ebe97e7ee30aecb2310bc05e4495e01200febdeeb1ea2a2f90",
    "parts_rental_scope.py": "c0513efd9aa9a3d50a55afc7b0314f312d05ed5879a80f0a7ace85d427a9206b"
}
CATALOGUE_SHA256 = "24e9851466b2f7c5e6345245ed79e0c40cb5d9c41521f594bb678501f948a64d"
ANCHORS = {
    "bundle.py": [
        "import sales_guide_scope as sales_guide\n",
        "    sales_guide.RELEASE: sales_guide.RELEASE + '-profile.json',\n",
        "                                     sales_guide.RELEASE,\n",
        "    if release == sales_guide.RELEASE:\n        require(sales_guide.matches(enrolled, sales_guide.PROFILE_DIGEST), 'invalid_sales_guide_profile')\n",
        "    if release == sales_guide.RELEASE:\n        require(sales_guide.matches(enrolled, sales_guide.PROFILE_DIGEST) and sales_guide.matches(rows, sales_guide.ROWS_DIGEST),\n                'invalid_sales_guide_scope')\n        return\n",
        "    if enrolled['release'] == sales_guide.RELEASE:\n        require(sales_guide.matches(overlays, sales_guide.OVERLAYS_DIGEST)\n                and overlays_raw == canonical(overlays), 'invalid_sales_guide_overlays')\n"
    ],
    "transaction.py": [
        "import sales_guide_scope as sales_guide\n",
        "    if release == sales_guide.RELEASE and not sales_guide.matches(rows, sales_guide.ROWS_DIGEST):\n        raise ReleaseError('invalid_sales_guide_transaction_scope')\n"
    ],
    "release_operator.py": [
        "import sales_guide_scope as sales_guide\n",
        "                                       sales_guide.RELEASE,\n"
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
            and len(before) == 531 and len(after) == len(before) + len(NEW)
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
        addition = source.replace(b'sales_guide', b'parts_rental')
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
    stage = ROOT / ('operator-parts-rental-' + args.commit[:12])
    backup = ROOT / ('operator-before-parts-rental-' + args.commit[:12])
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
