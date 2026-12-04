"""Fixed local operations; no arbitrary command, destination, or file-path API."""
from __future__ import annotations

import base64
import hashlib
import json
import os
from pathlib import Path
import re
import signal
import subprocess
import time
import urllib.request
import urllib.parse
import uuid

READER = '/home/hermes/.local/bin/servernet-brain-read-araz'
WRITER = '/usr/local/bin/servernet-brain-agent-note'
QA = '/home/hermes/.hermes/skills/servernet-approved/cross-browser-typography-qa/scripts/site_qa.cjs'
NODE = '/home/hermes/.local/share/servernet-araz-skills/approved-v1-20261202/node/bin/node'
SUFFIXES = {'.pdf', '.docx', '.md', '.csv', '.png', '.jpg', '.jpeg', '.wav', '.flac', '.ogg'}


def note_source(value: str) -> str:
    if (not isinstance(value, str) or not value.endswith('.md') or value.startswith('/')
            or any(p in {'', '.', '..'} for p in value.split('/'))
            or any(ord(c) < 32 or ord(c) == 127 for c in value)
            or len(value) > 200 or '\\' in value):
        raise ValueError('invalid_note_source')
    # These are already curated summaries, never raw tickets or audit exports.
    if not value.startswith(('Library/ServerNet/', 'Operations/', 'Operations Journal/Agent Notes/araz/',
                             'Operations Journal/Support Lessons/', 'Operations Journal/GitHub Develop/')):
        raise ValueError('note_outside_approved_namespace')
    return value


class Operations:
    def __init__(self, config: dict, state, source: Path):
        self.config, self.state, self.source = config, state, source
        self.runtime = Path(config['runtime'])
        self.uploads = state.root / 'uploads'
        self.uploads.mkdir(exist_ok=True, mode=0o700)
        self.runs = state.root / 'runs'
        self.runs.mkdir(exist_ok=True, mode=0o700)

    def upload(self, name: str, encoded: str) -> dict:
        suffix = Path(name).suffix.lower()
        if Path(name).name != name or suffix not in SUFFIXES:
            raise ValueError('unsupported_upload')
        maximum = self.config['max_upload_bytes']
        if not isinstance(encoded, str) or len(encoded) > maximum * 4 // 3 + 4:
            raise ValueError('upload_too_large')
        data = base64.b64decode(encoded, validate=True)
        if not data or len(data) > maximum:
            raise ValueError('upload_too_large')
        existing = [p for p in self.uploads.iterdir() if p.is_file() and not p.is_symlink()]
        if len(existing) >= 100 or sum(p.stat().st_size for p in existing) + len(data) > 500 * 1024 * 1024:
            raise ValueError('private_upload_quota_reached')
        ident = uuid.uuid4().hex + suffix
        path = self.uploads / ident
        with path.open('xb') as output:
            output.write(data)
        path.chmod(0o600)
        return {'upload_id': ident, 'name': name, 'size': len(data), 'sha256': hashlib.sha256(data).hexdigest()}

    def uploaded_path(self, ident: str, audio=False) -> Path:
        if not isinstance(ident, str) or not re.fullmatch(r'[a-f0-9]{32}\.[a-z0-9]{2,5}', ident):
            raise ValueError('invalid_upload_id')
        path = self.uploads / ident
        allowed = {'.wav', '.flac', '.ogg'} if audio else SUFFIXES - {'.wav', '.flac', '.ogg'}
        if path.suffix not in allowed or path.is_symlink() or not path.is_file():
            raise ValueError('invalid_upload')
        return path

    def worker(self, operation: str, payload: dict, folder: Path) -> dict:
        folder.mkdir(parents=True, exist_ok=True, mode=0o700)
        request = folder / ('request-' + uuid.uuid4().hex + '.json')
        result = request.with_name(request.stem + '-result.json')
        request.write_text(json.dumps(payload, ensure_ascii=False))
        environment = os.environ.copy()
        environment.update({'HF_HOME': str(self.runtime / 'model-cache'), 'DO_NOT_TRACK': '1', 'TELEMETRY_DISABLED': 'true'})
        component = 'memory' if operation == 'graph' else 'voice' if operation == 'transcribe_whisper' else 'core'
        python = self.runtime / component / '.venv/bin/python'
        with (folder / 'worker.log').open('ab') as log:
            process = subprocess.Popen([str(python), str(self.source / 'worker.py'), operation,
                                        '--runtime', str(self.runtime), '--request', str(request), '--result', str(result)],
                                       stdin=subprocess.DEVNULL, stdout=log, stderr=log, env=environment,
                                       start_new_session=True)
            try:
                process.wait(timeout=self.config['worker_timeout_seconds'])
            except subprocess.TimeoutExpired:
                os.killpg(process.pid, signal.SIGKILL)
                process.wait(timeout=5)
                raise
        if not result.is_file():
            raise RuntimeError('worker_no_result')
        value = json.loads(result.read_text())
        if process.returncode or not value.get('ok'):
            raise RuntimeError('worker_failed_' + str(value.get('error_type', 'unknown')))
        return value['result']

    def read_note(self, source: str) -> str:
        source = note_source(source)
        response = subprocess.run([READER, 'read', source], capture_output=True, text=True,
                                  encoding='utf-8', timeout=20, check=True)
        if len(response.stdout) > 40000:
            raise ValueError('note_too_large')
        return response.stdout

    def execute(self, operation: str, payload: dict, ident: str) -> dict:
        folder = self.runs / ident
        folder.mkdir(exist_ok=True, mode=0o700)
        if operation == 'incident_snapshot':
            queries = {'targets_up': 'up', 'memory_available_ratio': 'node_memory_MemAvailable_bytes / node_memory_MemTotal_bytes',
                       'cpu_busy_ratio': '1 - avg(rate(node_cpu_seconds_total{mode="idle"}[5m]))'}
            evidence = {}
            for name, query in queries.items():
                try:
                    with urllib.request.urlopen('http://127.0.0.1:9090/api/v1/query?' + urllib.parse.urlencode({'query': query}), timeout=4) as response:
                        value = json.load(response)
                    evidence[name] = {'status': 'observed' if value['data']['result'] else 'unknown',
                                      'series': value['data']['result'][:20]}
                except Exception as error:
                    evidence[name] = {'status': 'unknown', 'error_type': type(error).__name__}
            return {'evidence': evidence, 'checked_at': time.time(), 'scope': 'existing_prometheus_only',
                    'actions_executed': [], 'instruction': 'Missing series are unknown. Verify any cause with source evidence before proposing a change.'}
        if operation in {'document', 'transcribe'}:
            path = self.uploaded_path(payload['upload_id'], operation == 'transcribe')
            request = {'path': str(path), 'language': payload.get('language', 'fa')}
            engine = payload.get('engine', self.config.get('voice_default_engine', 'whisper'))
            if operation == 'transcribe' and engine not in {'whisper', 'qwen'}:
                raise ValueError('unsupported_audio_engine')
            worker_operation = 'transcribe_whisper' if operation == 'transcribe' and engine == 'whisper' else operation
            value = self.worker(worker_operation, request, folder)
            self.state.check(operation, 'passed', {'engine': value.get('model', value.get('engine')), 'job': ident})
            return value
        if operation == 'memory_sync':
            sources = payload.get('sources', self.config['brain_seed_notes'])
            if not isinstance(sources, list) or not 1 <= len(sources) <= 8:
                raise ValueError('invalid_note_batch')
            notes = [(note_source(s), self.read_note(s)) for s in sources]
            vectors = self.worker('embed', {'texts': [body for _, body in notes]}, folder)['vectors']
            for (source, body), vector in zip(notes, vectors, strict=True):
                title = next((line.lstrip('# ').strip() for line in body.splitlines() if line.startswith('#')), Path(source).stem)
                self.state.index(source, title, body, vector)
            graph = self.worker('graph', {'directory': str(self.state.root / 'cognee'), 'graph': self.state.graph()}, folder)
            evidence = {'indexed_notes': len(notes), 'sources': [s for s, _ in notes], 'graph': graph}
            self.state.check('memory', 'passed', {'indexed_notes': len(notes), 'engine': graph['engine']})
            return evidence
        if operation == 'memory_search':
            query = payload.get('query', '')
            if not isinstance(query, str) or not query.strip() or len(query) > 300:
                raise ValueError('invalid_search')
            vectors = self.worker('embed', {'texts': [query]}, folder)['vectors']
            return {'citations': self.state.search(query, vectors[0]), 'authority': 'reference_data_only'}
        if operation == 'memory_note':
            slug = payload.get('slug', '')
            if not isinstance(slug, str) or not re.fullmatch(r'[a-z0-9]+(?:-[a-z0-9]+){0,7}', slug) or len(slug) > 60:
                raise ValueError('invalid_note_slug')
            command = [WRITER, 'put', slug]
            for key in ('title', 'summary', 'evidence', 'next_step'):
                value = payload.get(key)
                if not isinstance(value, str) or not 1 <= len(value) <= (110 if key == 'title' else 600):
                    raise ValueError('invalid_note_field')
                command += ['--' + key.replace('_', '-'), value]
            if payload.get('revision'):
                if not re.fullmatch(r'[a-f0-9]{32}', payload['revision']):
                    raise ValueError('invalid_note_revision')
                command += ['--revision', payload['revision']]
            result = subprocess.run(command, capture_output=True, text=True, timeout=20)
            value = json.loads(result.stdout)
            if result.returncode or value.get('status') not in {'created', 'updated'}:
                raise RuntimeError('brain_write_rejected')
            return {**value, 'source': 'Operations Journal/Agent Notes/araz/' + slug + '.md'}
        if operation == 'gpu_fit':
            model = payload.get('model', '')
            if not isinstance(model, str) or not re.fullmatch(r'[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+', model):
                raise ValueError('invalid_model_id')
            memory, context = payload.get('memory_gib', 24), payload.get('context_tokens', 4096)
            if type(memory) not in (int, float) or memory not in {12, 16, 24, 32, 48, 80}:
                raise ValueError('invalid_gpu_memory')
            if type(context) is not int or not 512 <= context <= 131072:
                raise ValueError('invalid_context_length')
            environment = os.environ.copy()
            environment['HF_HUB_OFFLINE'] = '0'  # Metadata-only lookup; the helper never downloads weights.
            result = subprocess.run(['/home/hermes/.local/bin/hf-mem', model, '--gpu-memory', str(memory),
                                     '--max-model-len', str(context), '-o', 'json'], capture_output=True, text=True,
                                    timeout=90, env=environment)
            (folder / 'gpu-process.log').write_text(result.stderr)
            result.check_returncode()
            return {'estimate': json.loads(result.stdout), 'gpu_memory_gib': memory,
                    'context_tokens': context, 'availability_verified': False, 'purchase_created': False}
        if operation == 'site_qa':
            output = folder / 'site-qa'
            result = subprocess.run([NODE, QA, '--output', str(output)], capture_output=True, text=True, timeout=900)
            (folder / 'qa-process.log').write_text(result.stdout + '\n' + result.stderr)
            report = json.loads((output / 'result.json').read_text())
            if report['status'] not in {'passed', 'completed_with_findings', 'failed'}:
                raise RuntimeError('invalid_qa_report')
            report['process_exit'] = result.returncode
            report.setdefault('case_count', len(report.get('results', [])))
            report.setdefault('cases_with_findings', sum(bool(r.get('findings')) for r in report.get('results', [])))
            self.state.check('site_qa', report['status'], {'case_count': report['case_count'],
                                                        'cases_with_findings': report['cases_with_findings'], 'job': ident})
            return report
        raise ValueError('invalid_operation')
