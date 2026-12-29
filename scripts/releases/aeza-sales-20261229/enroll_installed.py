"""Enroll the reviewed Aeza monthly wallet guard release in the installed operator.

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
RELEASE = 'aeza-sales-20261229'
NEW = {RELEASE + '-profile.json', 'aeza_sales_scope.py'}
CHANGED = {'bundle.py', 'transaction.py', 'release_operator.py'}
BEFORE = {'bundle.py': '78f36c566d27a54f677dd29a0f51bef287e7df47be3bb29800eda4d8954439bb', 'transaction.py': 'ede8c35446ddc2afc5a481169fa668411e5ceb5306bf438ff1645cdd9f43815a', 'release_operator.py': 'e9f75d4a0745f1342ebec1c79d49520df2844fd5d32b4f683ac759430e633d9e'}
AFTER = {'bundle.py': '08e17d1c78ec182e8d8a0d62252a78e8b65bd1dcd0e252a0ddad2d35cb523769', 'transaction.py': '4acf2b5a10c475c9be7505d9791f6edcbcaf74759033ac22b26df45fb08d0485', 'release_operator.py': 'b611df7298d889494edc3d8a752659286e35dd068d908ec8d20cf1bc9ee7e8a7', 'aeza_sales_scope.py': '0a43e37a146fcc5fdaf538dcfaa44aa1086892419b6c3fdbbf502bba2d3a0612', 'aeza-sales-20261229-profile.json': 'cf4c490a1891ebff3cc58022c4fde027b30a4be521970c942a44c7b7fb94463a'}
SOURCE = {'bundle.py': '08e17d1c78ec182e8d8a0d62252a78e8b65bd1dcd0e252a0ddad2d35cb523769', 'transaction.py': '4acf2b5a10c475c9be7505d9791f6edcbcaf74759033ac22b26df45fb08d0485', 'release_operator.py': 'b611df7298d889494edc3d8a752659286e35dd068d908ec8d20cf1bc9ee7e8a7'}
INSERTIONS = {'bundle.py': [['import customer_crm_scope as customer_crm\n', 'import aeza_sales_scope as aeza_sales\n'], ["    customer_crm.RELEASE: customer_crm.RELEASE + '-profile.json',\n", "    aeza_sales.RELEASE: aeza_sales.RELEASE + '-profile.json',\n"], ['                                     customer_crm.RELEASE,\n', '                                     aeza_sales.RELEASE,\n'], ["    if release == customer_crm.RELEASE:\n        require(customer_crm.matches(enrolled, customer_crm.PROFILE_DIGEST), 'invalid_customer_crm_profile')\n", "    if release == aeza_sales.RELEASE:\n        require(aeza_sales.matches(enrolled, aeza_sales.PROFILE_DIGEST), 'invalid_aeza_sales_profile')\n"], ['    if release == customer_crm.RELEASE:\n        require(customer_crm.matches(enrolled, customer_crm.PROFILE_DIGEST) and customer_crm.matches(rows, customer_crm.ROWS_DIGEST),\n', "    if release == aeza_sales.RELEASE:\n        require(aeza_sales.matches(enrolled, aeza_sales.PROFILE_DIGEST) and aeza_sales.matches(rows, aeza_sales.ROWS_DIGEST),\n                'invalid_aeza_sales_scope')\n        return\n"], ["    if enrolled['release'] == customer_crm.RELEASE:\n", "    if enrolled['release'] == aeza_sales.RELEASE:\n        require(aeza_sales.matches(overlays, aeza_sales.OVERLAYS_DIGEST)\n                and overlays_raw == canonical(overlays), 'invalid_aeza_sales_overlays')\n"]], 'transaction.py': [['import customer_crm_scope as customer_crm\n', 'import aeza_sales_scope as aeza_sales\n'], ['    if release == customer_crm.RELEASE and not customer_crm.matches(rows, customer_crm.ROWS_DIGEST):\n', "    if release == aeza_sales.RELEASE and not aeza_sales.matches(rows, aeza_sales.ROWS_DIGEST):\n        raise ReleaseError('invalid_aeza_sales_transaction_scope')\n"]], 'release_operator.py': [['import customer_crm_scope as customer_crm\n', 'import aeza_sales_scope as aeza_sales\n'], ['                                       customer_crm.RELEASE,\n', '                                       aeza_sales.RELEASE,\n']]}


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
    stage = ROOT / ('operator-aeza-sales-' + args.commit[:12])
    backup = ROOT / ('operator-before-aeza-sales-' + args.commit[:12])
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
            require(sha(data) == SOURCE[name], 'reviewed_blob_drift')
            data = (current / name).read_bytes()
            require(sha(data) == BEFORE[name], 'operator_changed')
            for anchor, addition in INSERTIONS[name]:
                require(data.count(anchor.encode()) == 1, 'anchor_changed')
                data = data.replace(anchor.encode(), (addition + anchor).encode())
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
