#!/usr/bin/env python3
"""Scoped VM installation. Services are tested before enabling native Hermes integration."""
import argparse
import fcntl
import hashlib
import json
import os
from pathlib import Path
import pwd
import re
import secrets
import shutil
import subprocess
import tempfile
import time

import yaml

HOME = Path('/home/hermes')
ROOT = HOME / '.local/share/servernet-araz-workbench'
CONFIG = HOME / '.config/servernet-araz-workbench'
STATE = HOME / '.hermes/state/araz-workbench'
NATIVE = HOME / '.hermes/config.yaml'
UNITS = ['servernet-araz-loki', 'servernet-araz-grafana', 'servernet-araz-tracing', 'servernet-araz-workbench']
BACKUPS = Path('/var/backups/servernet-araz-workbench')
NATIVE_UNITS = ('servernet-hermes-dashboard.service', 'servernet-hermes.service')


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def native_skill_preimage(receipt, depth=0):
    """Retain the active skill bytes across a staged, not-yet-activated update."""
    if depth > 4:
        raise ValueError('native_skill_receipt_chain_too_deep')
    if 'native_skill_files' in receipt:
        value = receipt['native_skill_files']
        if (not isinstance(value, dict) or not all(isinstance(k, str) and not Path(k).is_absolute()
                and '..' not in Path(k).parts and isinstance(v, str)
                and re.fullmatch('[a-f0-9]{64}', v) for k, v in value.items())):
            raise ValueError('native_skill_receipt_invalid')
        return value
    if not receipt.get('previous'):
        return None
    # Older stage receipts omitted this field. Recover only the pinned prior
    # installation from its private backup; do not infer consent from new bytes.
    if receipt.get('phase') != 'services_started_pending_acceptance':
        raise ValueError('native_skill_receipt_incomplete')
    backup = Path(receipt['backup'])
    previous = backup / 'previous-installation.json'
    if (backup.parent != BACKUPS or previous.resolve() != previous or not previous.is_file()):
        raise ValueError('native_skill_receipt_backup_invalid')
    prior = json.loads(previous.read_text())
    if prior.get('source_sha') != receipt['previous']:
        raise ValueError('native_skill_receipt_identity_changed')
    return native_skill_preimage(prior, depth + 1)


def validate(source):
    manifest = json.loads((source / 'manifest.json').read_text())
    actual = {str(p.relative_to(source)): sha(p) for p in source.rglob('*')
              if p.is_file() and p != source / 'manifest.json' and '__pycache__' not in p.parts}
    if actual != manifest['files']:
        raise ValueError('release_manifest_mismatch')


def owned(path, text=None):
    path.parent.mkdir(parents=True, exist_ok=True, mode=0o700)
    if text is not None:
        temporary = path.with_name(path.name + '.tmp')
        temporary.write_text(text)
        temporary.chmod(0o600)
        os.chown(temporary, 1000, 1000)
        os.replace(temporary, path)
    else:
        path.mkdir(parents=True, exist_ok=True, mode=0o700)
    os.chown(path, 1000, 1000)


def native_config(original, current):
    value = yaml.safe_load(original)
    before = json.loads(json.dumps(value))
    servers = value.setdefault('mcp_servers', {})
    entries = {
        'araz_workbench': {'command': '/usr/bin/python3', 'args': [str(current / 'mcp_server.py')], 'timeout': 15},
        'araz_grafana': {'command': str(ROOT / '20261204-v1/grafana-mcp/mcp-grafana'),
                         'args': ['--transport', 'stdio', '--disable-write', '--disable-api', '--disable-assistant',
                                  '--enabled-tools', 'search,datasource,prometheus,loki,dashboard',
                                  '--grafana-timeout', '8s', '--log-level', 'warn'],
                         'env': {'GRAFANA_URL': 'http://127.0.0.1:3300'}, 'timeout': 15}}
    for key, entry in entries.items():
        if key in servers and servers[key] != entry:
            raise ValueError('native_mcp_entry_conflict')
        servers[key] = entry
    platforms = value.setdefault('platform_toolsets', {})
    api = platforms.setdefault('api_server', [])
    for name in ['mcp-araz_workbench', 'mcp-araz_grafana', 'skills']:
        if name not in api:
            api.append(name)
    plugins = value.setdefault('plugins', {})
    enabled = plugins.setdefault('enabled', [])
    if not isinstance(enabled, list) or 'araz-workbench' in plugins.get('disabled', []):
        raise ValueError('native_plugin_policy_conflict')
    if 'araz-workbench' not in enabled:
        enabled.append('araz-workbench')
    for key in set(before) | set(value):
        if key not in {'mcp_servers', 'platform_toolsets', 'plugins'} and before.get(key) != value.get(key):
            raise ValueError('unscoped_native_configuration_change')
    return yaml.safe_dump(value, allow_unicode=True, sort_keys=False)


def reviewed_qa(report, review, source_sha, job_id):
    expected = {(browser, locale, width) for browser in ['chromium', 'webkit']
                for locale in ['fa', 'en', 'tr', 'az', 'ar', 'fr', 'ru'] for width in [390, 1440]}
    rows = report.get('results', [])
    actual = {(r['browser'], r['locale'], r['width']) for r in rows}
    if report.get('status') not in {'passed', 'completed_with_findings'} or len(rows) != 28 or actual != expected:
        raise ValueError('qa_cases_incomplete')
    findings = {f"{r['browser']}:{r['locale']}:{r['width']}" for r in rows if r.get('findings')}
    if not findings:
        return
    digest = hashlib.sha256(json.dumps(report, sort_keys=True, ensure_ascii=False).encode()).hexdigest()
    acknowledgements = review.get('acknowledgements', [])
    if (review.get('source_sha') != source_sha or review.get('qa_job_id') != job_id
            or review.get('report_sha256') != digest
            or review.get('disposition') != 'workbench_activation_only_website_findings_remain_open'
            or {r.get('case') for r in acknowledgements} != findings
            or not all(isinstance(r.get('reason'), str) and 10 <= len(r['reason']) <= 400 for r in acknowledgements)):
        raise ValueError('qa_findings_require_exact_review')


def stage(source, commit, native_preimage, expected_source):
    if sha(NATIVE) != native_preimage:
        raise ValueError('native_config_preimage_changed')
    record = ROOT / 'installation.json'
    previous = json.loads(record.read_text()) if record.exists() else None
    current = ROOT / 'current'
    if previous:
        if previous['source_sha'] != expected_source or current.resolve() != Path(previous['source']):
            raise ValueError('active_source_preimage_changed')
        for path, digest in previous['managed_files'].items():
            if not Path(path).is_file() or sha(Path(path)) != digest:
                raise ValueError('managed_file_preimage_changed')
    elif current.exists() or expected_source:
        raise ValueError('unmanaged_existing_installation')
    prior_skills = native_skill_preimage(previous) if previous else None
    import sys
    sys.path.insert(0, str(source))
    from state import State
    state = State(STATE)
    if any(j['status'] in {'running', 'queued'} for j in state.jobs()):
        raise ValueError('workbench_jobs_in_progress')
    backup = BACKUPS / (time.strftime('%Y%m%dT%H%M%SZ', time.gmtime()) + '-' + commit[:12])
    backup.mkdir(parents=True, mode=0o700)
    shutil.copy2(NATIVE, backup / 'native-config.yaml')
    if previous:
        (backup / 'previous-installation.json').write_text(json.dumps(previous, indent=2))
    managed = {}
    targets = [(CONFIG / 'config.json', source / 'config.example.json')]
    targets += [(CONFIG / p.relative_to(source / 'config'), p) for p in (source / 'config').rglob('*') if p.is_file()]
    targets += [(Path('/etc/systemd/system') / p.name, p) for p in (source / 'systemd').glob('*.service')]
    if not previous:
        for target, _ in targets:
            if target.exists():
                raise ValueError('unmanaged_target_exists')
    for target, origin in targets:
        if target.exists():
            destination = backup / target.relative_to('/')
            destination.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(target, destination)
    for name in UNITS:
        subprocess.run(['systemctl', 'stop', name + '.service'], check=False, capture_output=True)
    for folder in [CONFIG, STATE, STATE / 'uploads', STATE / 'runs', STATE / 'grafana', STATE / 'loki', STATE / 'tracing', ROOT / '20261204-v1/model-cache']:
        owned(folder)
    for path in STATE.glob('workbench.sqlite*'):
        os.chown(path, 1000, 1000)
        path.chmod(0o600)
    for target, origin in targets:
        owned(target, origin.read_text())
        if str(target).startswith('/etc/systemd/'):
            os.chown(target, 0, 0)
            target.chmod(0o644)
        managed[str(target)] = sha(target)
    for folder in [CONFIG / 'provisioning', CONFIG / 'provisioning/datasources', CONFIG / 'provisioning/dashboards', CONFIG / 'dashboards']:
        os.chown(folder, 1000, 1000)
    env = Path('/etc/servernet/araz-grafana.env')
    if not env.exists():
        env.write_text('GF_SECURITY_ADMIN_USER=araz-local-admin\nGF_SECURITY_ADMIN_PASSWORD=' + secrets.token_urlsafe(36) + '\n')
        env.chmod(0o600)
    temporary = current.with_name('current-new')
    if temporary.exists() or temporary.is_symlink():
        raise ValueError('unfinished_source_switch')
    temporary.symlink_to(source, target_is_directory=True)
    os.replace(temporary, current)
    subprocess.run(['systemctl', 'daemon-reload'], check=True)
    for name in UNITS:
        subprocess.run(['systemctl', 'enable', '--now', name + '.service'], check=True)
    receipt = {'schema': 1, 'phase': 'services_started_pending_acceptance', 'source_sha': commit,
               'source': str(source), 'native_preimage': native_preimage, 'managed_files': managed,
               'backup': str(backup), 'previous': previous['source_sha'] if previous else None}
    if prior_skills is not None:
        receipt['native_skill_files'] = prior_skills
    owned(record, json.dumps(receipt, indent=2))
    return receipt


def skill_files(directory):
    if directory.is_symlink():
        raise ValueError('native_skills_symlink')
    if not directory.exists():
        return None
    if not directory.is_dir() or any(p.is_symlink() for p in directory.rglob('*')):
        raise ValueError('native_skills_directory_invalid')
    return {str(p.relative_to(directory)): sha(p) for p in directory.rglob('*')
            if p.is_file() and '__pycache__' not in p.parts}


def apply_native(source, commit, native_preimage, receipt, record):
    # Validate configuration before any native namespace changes.
    if sha(NATIVE) != native_preimage:
        raise ValueError('native_config_preimage_changed')
    updated = native_config(NATIVE.read_text(), ROOT / 'current')
    after_config = hashlib.sha256(updated.encode()).hexdigest()
    plugin = HOME / '.hermes/plugins/araz-workbench'
    skills = HOME / '.hermes/skills/servernet-workbench'
    destination = ROOT / 'current/plugin'
    if (plugin.exists() or plugin.is_symlink()) and not (plugin.is_symlink() and plugin.readlink() == destination):
        raise ValueError('native_directory_conflict')
    expected = skill_files(source / 'skills')
    if not expected:
        raise ValueError('native_skill_source_missing')
    existing = skill_files(skills)
    if receipt['phase'] in {'native_enabled_pending_http_acceptance', 'native_installed_pending_restart',
                            'native_restart_pending_reconciliation'}:
        if (existing != expected or sha(NATIVE) != receipt['native_installed']
                or not plugin.is_symlink() or plugin.readlink() != destination):
            raise ValueError('completed_native_activation_changed')
        if receipt['phase'] == 'native_enabled_pending_http_acceptance':
            if receipt.get('native_restart', {}).get('state') != 'completed':
                raise ValueError('native_restart_receipt_missing')
            return receipt, False
        return receipt, True
    transition = receipt.get('native_activation')
    backup = Path(receipt['backup']) / 'previous-native-skills'
    archives = HOME / '.hermes/servernet-skill-archives'
    if backup.parent.parent != BACKUPS or backup.parent.resolve() != backup.parent:
        raise ValueError('native_skill_backup_invalid')
    if transition is None:
        if receipt['phase'] != 'services_started_pending_acceptance':
            raise ValueError('native_activation_phase_unrecorded')
        before = native_skill_preimage(receipt)
        if (before is not None and existing != before) or (before is None and existing is not None and existing != expected):
            raise ValueError('native_skills_preimage_changed')
        if backup.exists() or backup.is_symlink():
            raise ValueError('native_skill_backup_exists')
        staged = None
        old_archive = None
        if existing != expected:
            archives.mkdir(mode=0o700, exist_ok=True)
            if (archives.resolve() != archives or not archives.is_dir()
                    or archives.stat().st_dev != skills.parent.stat().st_dev):
                raise ValueError('native_skill_archive_filesystem_changed')
            staged = Path(tempfile.mkdtemp(prefix='skill-stage-' + commit[:12] + '-', dir=archives))
            shutil.copytree(source / 'skills', staged, dirs_exist_ok=True)
            for path in [staged, *staged.rglob('*')]:
                os.chown(path, 1000, 1000)
            if skill_files(staged) != expected:
                raise ValueError('native_skill_stage_changed')
            if existing is not None:
                old_archive = archives / ('workbench-old-' + commit[:12] + '-' + secrets.token_hex(8))
                if old_archive.exists() or old_archive.is_symlink():
                    raise ValueError('native_skill_archive_exists')
        transition = {'source_sha': commit, 'native_before': native_preimage,
                      'native_after': after_config, 'skills_before': existing, 'skills_after': expected,
                      'staged': str(staged) if staged else None,
                      'old_archive': str(old_archive) if old_archive else None}
        receipt.update(phase='native_activation_prepared', native_activation=transition)
        owned(record, json.dumps(receipt, indent=2))
    elif (receipt['phase'] != 'native_activation_prepared' or transition['source_sha'] != commit
          or transition['skills_after'] != expected or transition['native_after'] != after_config
          or sha(NATIVE) not in {transition['native_before'], transition['native_after']}):
        raise ValueError('native_activation_transition_changed')
    # Resume only the three recorded states: old directory, archived old directory,
    # or fully installed new directory. No changed native bytes are overwritten.
    old_archive = Path(transition['old_archive']) if transition.get('old_archive') else None
    if old_archive is not None and (old_archive.parent != archives or old_archive.resolve() != old_archive
            or not old_archive.name.startswith('workbench-old-' + commit[:12] + '-')):
        raise ValueError('native_skill_archive_changed')
    if existing == expected and transition['skills_before'] is not None and transition['skills_before'] != expected:
        if (skill_files(backup) != transition['skills_before'] or old_archive is None
                or skill_files(old_archive) != transition['skills_before']):
            raise ValueError('native_skill_archive_changed')
    if existing != expected:
        staged = Path(transition['staged'])
        if (staged.parent != archives or staged.resolve() != staged
                or not staged.name.startswith('skill-stage-' + commit[:12] + '-')
                or skill_files(staged) != expected):
            raise ValueError('native_skill_stage_changed')
        if existing is not None:
            if (existing != transition['skills_before'] or old_archive is None
                    or old_archive.exists() or old_archive.is_symlink()):
                raise ValueError('native_skills_preimage_changed')
            if not backup.exists() and not backup.is_symlink():
                # The verified copy is prepared on the backup filesystem first.
                temporary = Path(tempfile.mkdtemp(prefix='native-skills-copy-', dir=backup.parent))
                shutil.copytree(skills, temporary, dirs_exist_ok=True)
                temporary.chmod(0o700)
                if skill_files(temporary) != existing:
                    raise ValueError('native_skill_backup_changed')
                os.replace(temporary, backup)
            if skill_files(backup) != existing or skill_files(skills) != existing:
                raise ValueError('native_skill_backup_changed')
            # Archive atomically beside the skill filesystem, outside its index.
            os.replace(skills, old_archive)
            if skill_files(old_archive) != existing:
                raise ValueError('native_skill_archive_changed')
        elif transition['skills_before'] is not None:
            if (old_archive is None or skill_files(backup) != transition['skills_before']
                    or skill_files(old_archive) != transition['skills_before']):
                raise ValueError('native_skill_archive_changed')
        os.replace(staged, skills)
    if not plugin.is_symlink():
        plugin.symlink_to(destination, target_is_directory=True)
        os.lchown(plugin, 1000, 1000)
    current_config = sha(NATIVE)
    if current_config == transition['native_before']:
        owned(NATIVE, updated)
    elif current_config != transition['native_after']:
        raise ValueError('native_config_preimage_changed')
    if (skill_files(skills) != expected or sha(NATIVE) != after_config
            or not plugin.is_symlink() or plugin.readlink() != destination):
        raise ValueError('native_activation_postimage_changed')
    receipt.update(phase='native_installed_pending_restart', native_installed=after_config,
                   native_skill_files=expected, native_restart={'state': 'not_started'})
    owned(record, json.dumps(receipt, indent=2))
    return receipt, True


def native_unit_states():
    result = {}
    for unit in NATIVE_UNITS:
        output = subprocess.run(['systemctl', 'show', unit,
            '--property=InvocationID,ActiveState,MainPID', '--no-pager'],
            check=True, capture_output=True, text=True, timeout=10).stdout
        result[unit] = dict(line.split('=', 1) for line in output.splitlines() if '=' in line)
    return result


def complete_native_restart(receipt, record):
    restart = receipt['native_restart']
    def completed(before, after):
        return set(after) == set(NATIVE_UNITS) and all(
            value.get('ActiveState') == 'active' and value.get('MainPID', '0') != '0'
            and value.get('InvocationID') and value['InvocationID'] != before.get(unit, {}).get('InvocationID')
            for unit, value in after.items())
    if restart['state'] == 'pending_reconciliation':
        after = native_unit_states()
        if not completed(restart['before'], after):
            # Unknown or failed restarts are inspected, never blindly replayed.
            raise ValueError('native_restart_requires_reconciliation')
    elif restart['state'] == 'not_started':
        before = native_unit_states()
        receipt.update(phase='native_restart_pending_reconciliation',
                       native_restart={'state': 'pending_reconciliation', 'before': before})
        owned(record, json.dumps(receipt, indent=2))
        subprocess.run(['systemctl', 'restart', *NATIVE_UNITS], check=True, timeout=30)
        after = native_unit_states()
        if not completed(before, after):
            raise ValueError('native_restart_acceptance_missing')
        restart = receipt['native_restart']
    else:
        raise ValueError('native_restart_state_unrecorded')
    receipt.update(phase='native_enabled_pending_http_acceptance',
                   native_restart={**restart, 'state': 'completed', 'after': after})
    owned(record, json.dumps(receipt, indent=2))
    return receipt


def activate(source, commit, native_preimage):
    record = ROOT / 'installation.json'
    receipt = json.loads(record.read_text())
    if receipt['source_sha'] != commit or Path(receipt['source']) != source or sha(NATIVE) != native_preimage:
        raise ValueError('activation_preimage_changed')
    import sys
    sys.path.insert(0, str(source))
    from client import request
    summary = request('GET', '/summary')
    if not all(s['reachable'] for s in summary['services'].values()):
        raise ValueError('integration_service_unreachable')
    for name in ['memory', 'document', 'transcribe', 'site_qa', 'telemetry_export']:
        if summary['checks'].get(name, {}).get('status') not in {'passed', 'completed_with_findings'}:
            raise ValueError('functional_acceptance_missing_' + name)
    models = json.loads((ROOT / '20261204-v1/models.lock.json').read_text())
    if summary['checks']['transcribe']['evidence'].get('engine') != models['asr_whisper']:
        raise ValueError('default_voice_engine_acceptance_missing')
    qa_id = summary['checks']['site_qa']['evidence']['job']
    qa = request('GET', '/jobs/' + qa_id)['result']
    review_path = STATE / 'qa-review.json'
    review = json.loads(review_path.read_text()) if review_path.exists() else {}
    reviewed_qa(qa, review, commit, qa_id)
    if any(j['status'] in {'queued', 'running'} for j in summary['jobs']):
        raise ValueError('workbench_jobs_in_progress')
    receipt, restart = apply_native(source, commit, native_preimage, receipt, record)
    # A recorded completed attempt is never blindly restarted on replay.
    if restart:
        receipt = complete_native_restart(receipt, record)
    return receipt


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=['install', 'activate'])
    parser.add_argument('--source', required=True, type=Path)
    parser.add_argument('--commit', required=True)
    parser.add_argument('--native-preimage', required=True)
    parser.add_argument('--expected-source', default='')
    args = parser.parse_args()
    if os.getuid() != 0 or pwd.getpwnam('hermes').pw_uid != 1000:
        raise PermissionError('expected_owner_identity_required')
    source = args.source.resolve()
    if not source.is_relative_to(ROOT / 'releases') or source.is_symlink():
        raise ValueError('invalid_release_directory')
    if len(args.commit) != 40 or source.parent.name != args.commit:
        raise ValueError('invalid_source_commit')
    validate(source)
    lock = open('/run/lock/servernet-araz-workbench.lock', 'a')
    fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
    value = (stage(source, args.commit, args.native_preimage, args.expected_source) if args.action == 'install'
             else activate(source, args.commit, args.native_preimage))
    print(json.dumps({key: value[key] for key in ('phase', 'source_sha', 'backup')}))


if __name__ == '__main__':
    main()
