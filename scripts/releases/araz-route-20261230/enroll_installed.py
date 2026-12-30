"""Enroll the reviewed Araz route release in the installed operator.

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
RELEASE = 'araz-route-20261230'
NEW = {RELEASE + '-profile.json', 'araz_route_scope.py'}
CHANGED = {'bundle.py', 'transaction.py', 'release_operator.py'}
BEFORE = {
    "bundle.py": "e1610b201740feafb27a20cb317a36c7ab39618d6f3153da2cb24062253e1737",
    "release_operator.py": "6990764f2fdb914a8a8481075f1906053730ab5f8b347c883db113aab8e1c5e8",
    "transaction.py": "c51768a9f04d4aedb0d383fd73538eec58cef08e4cd437258065ecc6f85c6d71"
}
AFTER = {
    "bundle.py": "45afe9e7618806e2edfbaa04909602aa891f722066375c1f0978b22640b850a9",
    "release_operator.py": "71b8920e40e171e6c955b5f7b133b565532dff65fc467667f7f7223a5542e22b",
    "transaction.py": "59c988a6fa664a70c16502fb5bfce1721a0ed19bdf8ea060075a388cbf9b7dc0",
    "araz_route_scope.py": "fe172ffac51b3321aca65c353dde0ba0ad841d845ab944837d0e087b549b58f5",
    "araz-route-20261230-profile.json": "d9b93cc402303457785da6d6fbfdda0662f1125b843163e46937991ed84fb4ec"
}
CATALOG_COUNT = 523
CATALOG_SHA256 = '06030b2300b0a7dce63167a431e603a550770406c5cb83649376bfe1ed909d39'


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
    require(not any('araz_route' in line for line in lines), 'already enrolled '+name)
    result=[]
    counts=0
    additions=[]
    for i,line in enumerate(lines):
        if 'araz_flow' in line and (line.startswith('import ') or line.startswith('    if ') or line.lstrip().startswith('araz_flow.RELEASE')):
            stop=i+1
            if line.startswith('    if '):
                while stop<len(lines) and lines[stop].startswith('        '): stop+=1
            block=''.join(lines[i:stop]).replace('araz_flow','araz_route')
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
    stage = ROOT / ('operator-araz-route-' + args.commit[:12])
    backup = ROOT / ('operator-before-araz-route-' + args.commit[:12])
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
        require('araz-flow-20261230' in old_profiles and RELEASE not in old_profiles, 'unexpected_existing_profiles')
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
