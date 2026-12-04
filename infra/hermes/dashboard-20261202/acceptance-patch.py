#!/usr/bin/env python3
"""Two-file VM127 follow-up with private backups and guarded rollback."""
import argparse
import fcntl
import hashlib
import json
import os
from pathlib import Path
import re
import sqlite3
import subprocess

ENGINE = 'bc6ade94abdcb18b00274a74457e162207acd7ca'
TARGETS = {
    'infra/hermes/dashboard-20261202/servernet_dashboard/__init__.py': (
        Path('/home/hermes/.hermes/plugins/servernet_dashboard/__init__.py'),
        'a90cdd13d918becd8069220dd06a48802ac48d22ee07e606dd7d4c0594a8e5a0'),
    'integrations/araz-skills-pack/skills/cross-browser-typography-qa/scripts/site_qa.cjs': (
        Path('/home/hermes/.hermes/skills/servernet-approved/cross-browser-typography-qa/scripts/site_qa.cjs'),
        'f52acac9d8dd36b205abe71e33d97f788ab34a81744037003076b625c4e7200e'),
}
ROOT = Path('/var/lib/servernet-araz-acceptance')


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def payload(source):
    manifest = json.loads((source / 'infra/hermes/dashboard-20261202/acceptance-patch.json').read_text())
    if manifest.get('engine') != ENGINE or set(manifest.get('files', {})) != set(TARGETS):
        raise ValueError('unexpected_patch_scope')
    for relative, expected in manifest['files'].items():
        file = source / relative
        if file.resolve() != file or not file.is_file() or sha(file) != expected:
            raise ValueError('patch_source_hash_mismatch')
    return manifest


def record(path, value):
    temp = path.with_suffix('.tmp')
    with temp.open('x') as out:
        json.dump(value, out, sort_keys=True)
        out.flush()
        os.fsync(out.fileno())
    temp.chmod(0o600)
    os.replace(temp, path)


def replace(target, data, expected):
    if target.resolve() != target or sha(target) != expected:
        raise ValueError('patch_destination_changed')
    info = target.stat()
    temp = target.with_name(target.name + '.araz-acceptance-new')
    with temp.open('xb') as out:
        out.write(data)
        out.flush()
        os.fsync(out.fileno())
    os.chmod(temp, info.st_mode & 0o777)
    os.chown(temp, info.st_uid, info.st_gid)
    if sha(target) != expected:
        temp.unlink()
        raise ValueError('patch_destination_race')
    os.replace(temp, target)


def apply(source, manifest, directory, commit):
    receipt = directory / 'receipt.json'
    if receipt.exists():
        raise ValueError('existing_patch_attempt_requires_reconciliation')
    for target, before in TARGETS.values():
        if target.resolve() != target or not target.is_file() or sha(target) != before:
            raise ValueError('patch_preimage_changed')
    for index, (target, before) in enumerate(TARGETS.values()):
        backup = directory / ('before-' + str(index))
        with backup.open('xb') as output:
            output.write(target.read_bytes())
        backup.chmod(0o600)
        if sha(backup) != before:
            raise ValueError('patch_backup_mismatch')
    state = {'phase': 'installing', 'commit': commit, 'files': manifest['files']}
    record(receipt, state)
    for relative, (target, before) in TARGETS.items():
        replace(target, (source / relative).read_bytes(), before)
    state['phase'] = 'installed_pending_runtime_and_browser_acceptance'
    record(receipt, state)
    return state


def rollback(manifest, directory, commit):
    receipt = directory / 'receipt.json'
    state = json.loads(receipt.read_text())
    if state['commit'] != commit or state['files'] != manifest['files']:
        raise ValueError('rollback_identity_mismatch')
    for index, (relative, (target, before)) in enumerate(TARGETS.items()):
        if sha(directory / ('before-' + str(index))) != before or target.resolve() != target:
            raise ValueError('rollback_backup_mismatch')
        if sha(target) not in {before, manifest['files'][relative]}:
            raise ValueError('rollback_destination_changed')
    record(receipt, {**state, 'phase': 'rolling_back'})
    for index, (relative, (target, before)) in enumerate(TARGETS.items()):
        if sha(target) != before:
            replace(target, (directory / ('before-' + str(index))).read_bytes(), manifest['files'][relative])
    state['phase'] = 'rolled_back_pending_dashboard_restart'
    record(receipt, state)
    return state


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=['check', 'apply', 'rollback'])
    parser.add_argument('--source', required=True, type=Path)
    parser.add_argument('--commit', required=True)
    args = parser.parse_args()
    if not re.fullmatch('[a-f0-9]{40}', args.commit):
        raise ValueError('invalid_source_commit')
    source = args.source.resolve()
    if source != ROOT / 'releases' / args.commit / 'source':
        raise ValueError('unexpected_source_directory')
    manifest = payload(source)
    if args.action == 'check':
        print(json.dumps({'phase': 'patch_verified', 'files': len(manifest['files'])}))
        return
    if os.geteuid() != 0:
        raise PermissionError('root_required')
    # Share the existing mutation locks; hold them through dashboard restart.
    with open('/run/lock/servernet-araz-dashboard.lock', 'a') as dashboard, \
            open('/var/lib/servernet-araz-skills/install.lock', 'a') as skills, \
            open('/run/lock/servernet-araz-workbench.lock', 'a') as workbench:
        for lock in (dashboard, skills, workbench):
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        engine = subprocess.run(['/usr/sbin/runuser', '-u', 'hermes', '--', 'git', '-C',
            '/home/hermes/.hermes/hermes-agent', 'rev-parse', 'HEAD'], check=True, capture_output=True,
            text=True, timeout=10).stdout.strip()
        if engine != ENGINE:
            raise ValueError('installed_engine_changed')
        with sqlite3.connect('file:/home/hermes/.hermes/state/araz-workbench/workbench.sqlite?mode=ro', uri=True) as db:
            if db.execute("SELECT count(*) FROM jobs WHERE status IN ('queued','running')").fetchone()[0]:
                raise ValueError('workbench_jobs_in_progress')
        directory = ROOT / ('attempt-' + args.commit)
        if args.action == 'apply':
            directory.mkdir(mode=0o700)
        value = apply(source, manifest, directory, args.commit) if args.action == 'apply' else rollback(manifest, directory, args.commit)
        subprocess.run(['systemctl', 'restart', 'servernet-hermes-dashboard.service'], check=True, timeout=30)
        print(json.dumps(value))


if __name__ == '__main__':
    main()
