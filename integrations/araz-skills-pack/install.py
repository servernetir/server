#!/usr/bin/python3 -B
"""Install the approved additive skill group with exact source and preimage checks."""
import argparse
import fcntl
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import pwd
import re
import shutil
import subprocess
import tempfile

HOME = Path('/home/hermes')
SKILLS = HOME / '.hermes/skills'
DEST = SKILLS / 'servernet-approved'
ARCHIVES = SKILLS.parent / 'servernet-skill-archives'
STATE = Path('/var/lib/servernet-araz-skills')
TOOLS = HOME / '.local/share/servernet-araz-skills/approved-v1-20261202'
ENGINE = HOME / '.hermes/hermes-agent'
EXPECTED = {'hf-cli', 'hf-mem', 'huggingface-best', 'playwright-cli', 'cross-browser-typography-qa',
            'watchers', 'skill-auditor', 'hermes-self-evaluation'}


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def require(ok, message):
    if not ok:
        raise ValueError(message)


def verify_package(source):
    manifest = json.loads((source / 'manifest.json').read_text())
    require(manifest.get('schema') == 1 and set(manifest.get('skills', [])) == EXPECTED, 'Unexpected package scope')
    require(re.fullmatch(r'[a-f0-9]{64}', manifest.get('package_id', '')) is not None, 'Invalid package identity')
    files = manifest.get('files', {})
    require(isinstance(files, dict) and 16 <= len(files) <= 80, 'Invalid file manifest')
    for relative, digest in files.items():
        rel = PurePosixPath(relative)
        require(not rel.is_absolute() and '\\' not in relative and all(p not in ('', '.', '..') and not p.startswith('.') for p in rel.parts), 'Unsafe relative path')
        require(rel.parts[0] in ('skills', 'bin') and len(rel.parts) >= 2, 'Unexpected file family')
        if rel.parts[0] == 'skills':
            require(len(rel.parts) >= 3 and rel.parts[1] in EXPECTED, 'Unapproved skill')
        else:
            require(len(rel.parts) == 2 and rel.name in ('hf', 'hf-mem', 'playwright-cli'), 'Unapproved binary wrapper')
        path = source / relative
        require(path.is_file() and not any(p.is_symlink() for p in [path, *path.parents] if p != source.parent), 'Unsafe source file')
        require(re.fullmatch(r'[a-f0-9]{64}', digest) is not None and sha(path) == digest, 'Source hash mismatch')
    actual = {p.relative_to(source).as_posix() for family in ('skills', 'bin') for p in (source / family).rglob('*') if p.is_file()}
    require(actual == set(files), 'Unexpected or missing payload file')
    runtime = manifest.get('runtime_files', {})
    require(set(runtime) == {'install.py', 'tests/test_skills_pack.py', 'tests/native_acceptance.py', 'fixtures/multilingual.html'},
            'Unexpected runtime verification scope')
    for relative, digest in runtime.items():
        path = source / relative
        require(path.is_file() and not path.is_symlink() and re.fullmatch(r'[a-f0-9]{64}', digest) is not None
                and sha(path) == digest, 'Runtime verification source hash mismatch')
    identity = hashlib.sha256(json.dumps({k: v for k, v in manifest.items() if k != 'package_id'},
                                        sort_keys=True, separators=(',', ':')).encode()).hexdigest()
    require(identity == manifest['package_id'], 'Package identity mismatch')
    return manifest


def baseline():
    return {p.relative_to(SKILLS).as_posix(): sha(p) for p in SKILLS.rglob('SKILL.md')
            if not any(x.startswith('.') for x in p.relative_to(SKILLS).parts) and 'servernet-approved' not in p.relative_to(SKILLS).parts}


def owned(path):
    user = pwd.getpwnam('hermes')
    for p in [path, *path.rglob('*')]:
        require(not p.is_symlink(), 'Symlink in staged payload')
        os.chown(p, user.pw_uid, user.pw_gid)
        p.chmod(0o700 if p.is_dir() else 0o600)


def record(path, value):
    temporary = path.with_suffix('.tmp')
    temporary.write_text(json.dumps(value, sort_keys=True, indent=2) + '\n')
    temporary.chmod(0o600)
    temporary.replace(path)


def archive_path(manifest, kind, require_absent=True):
    # Hermes indexes dot-prefixed directories too; inactive copies stay outside SKILLS.
    ARCHIVES.mkdir(mode=0o700, exist_ok=True)
    require(ARCHIVES.is_dir() and not ARCHIVES.is_symlink()
            and ARCHIVES.stat().st_dev == SKILLS.stat().st_dev, 'Unsafe or cross-device archive directory')
    destination = ARCHIVES / (kind + '-' + manifest['package_id'][:16])
    require(not destination.is_symlink(), 'Unsafe archive destination')
    if require_absent:
        require(not destination.exists(), 'Archive destination exists')
    return destination


def skill_payload_matches(directory, manifest):
    expected = manifest['files']
    if not directory.is_dir() or directory.is_symlink():
        return False
    if any(p.is_symlink() for p in directory.rglob('*')):
        return False
    observed = {'skills/' + p.relative_to(directory).as_posix(): sha(p) for p in directory.rglob('*') if p.is_file()}
    wanted = {p: d for p, d in expected.items() if p.startswith('skills/')}
    return observed == wanted


def installed_matches(manifest):
    if not skill_payload_matches(DEST, manifest):
        return False
    return all((HOME / '.local/bin' / PurePosixPath(p).name).is_file()
               and not (HOME / '.local/bin' / PurePosixPath(p).name).is_symlink()
               and sha(HOME / '.local/bin' / PurePosixPath(p).name) == d
               for p, d in manifest['files'].items() if p.startswith('bin/'))


def apply(source, manifest):
    receipt = STATE / ('install-' + manifest['package_id'][:16] + '.json')
    if receipt.exists():
        old = json.loads(receipt.read_text())
        require(old.get('status') == 'installed' and installed_matches(manifest), 'Existing attempt requires reconciliation')
        return {'status': 'already_installed', 'package_id': manifest['package_id']}
    require(not DEST.exists() and not DEST.is_symlink(), 'Destination exists')
    existing = baseline()
    names = {p.parent.name for p in SKILLS.rglob('SKILL.md')
             if not any(x.startswith('.') for x in p.relative_to(SKILLS).parts)}
    require(not names.intersection(EXPECTED), 'A selected skill name already exists')
    for p in manifest['files']:
        if p.startswith('bin/'):
            dest = HOME / '.local/bin' / PurePosixPath(p).name
            require(not dest.exists() and not dest.is_symlink(), 'CLI wrapper already exists')
    current = subprocess.run(['/usr/sbin/runuser', '-u', 'hermes', '--', 'git', '-C', str(ENGINE), 'rev-parse', 'HEAD'],
                             check=True, capture_output=True, text=True, timeout=8).stdout.strip()
    require(current == manifest['engine_sha'], 'Engine changed; review compatibility again')
    preparation = json.loads((TOOLS / 'status.json').read_text())
    require(preparation.get('stage') == 'prepared', 'Tools are not prepared')
    for key, path in [('requirements_sha256', TOOLS / 'requirements.lock'), ('npm_lock_sha256', TOOLS / 'javascript/package-lock.json')]:
        require(preparation.get(key) == sha(path) == manifest['tool_locks'][key], 'Tool dependency lock changed')
    failed_archive = archive_path(manifest, 'failed-stage')
    rolled_back_archive = archive_path(manifest, 'rolled-back')
    data = {'status': 'applying', 'package_id': manifest['package_id'], 'engine_sha': current,
            'baseline': existing, 'manifest': manifest}
    record(receipt, data)
    temporary = Path(tempfile.mkdtemp(prefix='.servernet-approved-stage-', dir=ARCHIVES))
    linked = []
    activated = False
    try:
        shutil.copytree(source / 'skills', temporary, dirs_exist_ok=True)
        owned(temporary)
        require(baseline() == existing, 'Existing skill tree changed during staging')
        os.rename(temporary, DEST)
        activated = True
        for relative in manifest['files']:
            if not relative.startswith('bin/'):
                continue
            dest = HOME / '.local/bin' / PurePosixPath(relative).name
            fd, tempname = tempfile.mkstemp(prefix='.araz-wrapper-', dir=dest.parent)
            temp = Path(tempname)
            try:
                with os.fdopen(fd, 'wb') as stream:
                    stream.write((source / relative).read_bytes())
                    stream.flush()
                    os.fsync(stream.fileno())
                user = pwd.getpwnam('hermes')
                os.chown(temp, user.pw_uid, user.pw_gid)
                temp.chmod(0o700)
                os.link(temp, dest)
                linked.append(dest)
            finally:
                temp.unlink(missing_ok=True)
        require(installed_matches(manifest) and baseline() == existing, 'Post-install preimage or hash mismatch')
        data['status'] = 'installed'
        record(receipt, data)
        return {'status': 'installed', 'package_id': manifest['package_id'], 'added_skills': sorted(EXPECTED),
                'existing_skills_preserved': len(existing)}
    except Exception:
        for dest in linked:
            relative = 'bin/' + dest.name
            if dest.is_file() and not dest.is_symlink() and sha(dest) == manifest['files'][relative]:
                dest.unlink()
        if activated:
            os.rename(DEST, rolled_back_archive)
        elif temporary.exists():
            os.rename(temporary, failed_archive)
        data['status'] = 'rolled_back'
        record(receipt, data)
        raise


def rollback(manifest):
    receipt = STATE / ('install-' + manifest['package_id'][:16] + '.json')
    previous = json.loads(receipt.read_text())
    if previous.get('status') == 'rolled_back':
        return {'status': 'already_rolled_back', 'package_id': manifest['package_id']}
    require(previous.get('status') in ('installed', 'rolling_back'), 'Rollback state requires reconciliation')
    destination = archive_path(manifest, 'rollback', require_absent=False)
    if previous['status'] == 'installed':
        require(installed_matches(manifest) and not destination.exists(), 'Changed live payload; preserve it for review')
        previous['status'] = 'rolling_back'
        record(receipt, previous)
    if DEST.exists() or DEST.is_symlink():
        require(installed_matches(manifest) and not destination.exists(), 'Changed live payload; preserve it for review')
        os.rename(DEST, destination)
    require(skill_payload_matches(destination, manifest), 'Rollback archive changed; preserve it for review')
    for relative, digest in manifest['files'].items():
        if relative.startswith('bin/'):
            path = HOME / '.local/bin' / PurePosixPath(relative).name
            if not path.exists() and not path.is_symlink():
                continue  # removal already completed by this journaled rollback
            require(not path.is_symlink() and sha(path) == digest, 'CLI changed during rollback')
            path.unlink()
    previous['status'] = 'rolled_back'
    record(receipt, previous)
    return {'status': 'rolled_back', 'package_id': manifest['package_id'], 'notes_and_tool_caches_retained': True}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=['check', 'apply', 'rollback'])
    parser.add_argument('source', type=Path)
    args = parser.parse_args()
    manifest = verify_package(args.source.resolve())
    if args.action == 'check':
        print(json.dumps({'status': 'verified', 'skills': sorted(EXPECTED), 'files': len(manifest['files'])}))
        return
    require(os.getuid() == 0, 'Use the authorized host administrator')
    STATE.mkdir(mode=0o700, exist_ok=True)
    with (STATE / 'install.lock').open('a') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        result = apply(args.source.resolve(), manifest) if args.action == 'apply' else rollback(manifest)
        print(json.dumps(result, sort_keys=True))


if __name__ == '__main__':
    main()
