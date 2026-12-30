"""Enroll the reviewed Araz queuebrief release in the installed operator.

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
RELEASE = 'araz-queuebrief-20261230'
NEW = {RELEASE + '-profile.json', 'araz_queuebrief_scope.py'}
CHANGED = {'bundle.py', 'transaction.py', 'release_operator.py'}
BEFORE = {
    "bundle.py": "cd3f2fb70bdf4221939ed4d67c21c46c958b022f634d3d8b3022a38fa4a10be5",
    "release_operator.py": "7be6aff1097478816874f071e5810dcc697baddde43fe732c4dc3ff4119f12ea",
    "transaction.py": "8ce62826cb9e040d276a2051329b72875172c7514e45534dfba100fe55e2f88d"
}
AFTER = {
    "bundle.py": "2a757815483388a958331a16d237a75fd8c25daa05dea28b99cb2095ae33623a",
    "release_operator.py": "476c31c6f41a5dcf639cadf6f33157079b6026edd394158a05ae90691c6ab1e8",
    "transaction.py": "c2c020c54374633405a4c63ff57a7d33cb385af3db5ce61b9bc58f8ffdefd5bc",
    "araz-queuebrief-20261230-profile.json": "9eeed04ccf09d4c8478b738c7ea53cecd7948442643f82236e2bc42a6dc857d9",
    "araz_queuebrief_scope.py": "94720d5a74b43311bc3ccbabebe8ca782dcba3e063ed135474568015c7ca21c9"
}
CATALOG_COUNT = 539
CATALOG_SHA256 = '16ab48d2dbfbaeea5e789e7e229c594df8c18d7d08f9a5fac636b3d16f2e2305'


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
            and 0 < len(before) == CATALOG_COUNT and len(after) == len(before) + len(NEW)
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


def replace(s, a, b):
    require(s.count(a)==1, 'hook_anchor_changed')
    return s.replace(a,b)


def extend(name, raw):
    "Clone only the selected Araz organization hooks; original bytes remain in place."
    lines=raw.decode().splitlines(keepends=True)
    require(not any('araz_queuebrief' in line for line in lines), 'already enrolled '+name)
    result=[]
    counts=0
    additions=[]
    for i,line in enumerate(lines):
        if 'araz_supervision' in line and (line.startswith('import ') or line.startswith('    if ') or line.lstrip().startswith('araz_supervision.RELEASE')):
            stop=i+1
            if line.startswith('    if '):
                while stop<len(lines) and lines[stop].startswith('        '): stop+=1
            block=''.join(lines[i:stop]).replace('araz_supervision','araz_queuebrief')
            result.append(block)
            additions.append(block)
            counts+=1
        result.append(line)
    require(counts=={'bundle.py':6,'transaction.py':2,'release_operator.py':2}[name],'hook drift '+name)
    text=''.join(result)
    original=text
    for addition in additions:
        original=replace(original,addition,'')
    require(original.encode()==raw,'operator preservation failure')
    return text.encode()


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
    require(sha(json.dumps(before, sort_keys=True, separators=(',', ':')).encode()) == CATALOG_SHA256,
            'catalog_changed_after_review')
    after = before | AFTER
    validate_scope(before, after)
    verify(current, before)
    stage = ROOT / ('operator-araz-queuebrief-' + args.commit[:12])
    backup = ROOT / ('operator-before-araz-queuebrief-' + args.commit[:12])
    require(not stage.exists() and not backup.exists(), 'enrollment_attempt_exists_inspect_before_retry')
    stage.mkdir(mode=0o700)

    # The runtime catalogue may not include profiles merged but not yet deployed.
    # Keep it byte-for-byte apart from the 10 reviewed Araz checks, pinned on both sides.
    for name in sorted(NEW | CHANGED):
        if name in CHANGED:
            original = (current / name).read_bytes()
            require(sha(original) == BEFORE[name], 'live_source_changed')
            data = extend(name, original)
        else:
            data = subprocess.check_output(
                ['git', '-C', str(HERE.parents[2]), 'show', args.commit + ':scripts/web-release-executor/' + name],
                timeout=30)
        require(len(data) <= 2*1024*1024, 'operator_source_too_large')
        put(stage / name, data, after[name])

    sys.path.insert(0, str(current))
    from transaction import shared_locks
    with shared_locks(HOME):
        verify(current, before)
        old_profiles = profiles(current)
        require('araz-supervision-20261230' in old_profiles and RELEASE not in old_profiles, 'unexpected_existing_profiles')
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
