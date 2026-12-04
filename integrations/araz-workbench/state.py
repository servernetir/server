"""Private workbench state. No production application tables are accessed."""
from __future__ import annotations

from contextlib import contextmanager
import hashlib
import json
import math
import os
from pathlib import Path
import re
import sqlite3
import struct
import time
import unicodedata
import uuid

OPERATIONS = {'document', 'transcribe', 'memory_sync', 'memory_search', 'site_qa', 'gpu_fit', 'memory_note', 'incident_snapshot'}
EVENT_FIELDS = {'kind', 'model', 'provider', 'tool', 'status', 'elapsed_ms', 'input_tokens',
                'output_tokens', 'cost_usd', 'cost_source', 'correlation', 'error_type'}


def normalize(text: str) -> str:
    return unicodedata.normalize('NFKC', text).translate(str.maketrans('يك', 'یک')).replace('\u200c', ' ').casefold()


def validate_key(key: str) -> str:
    if not isinstance(key, str) or not re.fullmatch(r'[A-Za-z0-9_-]{12,100}', key):
        raise ValueError('invalid_request_key')
    return key


def safe_event(payload: dict) -> dict:
    """Never retain request/response bodies, arguments, URLs, or arbitrary tags."""
    clean = {}
    for key in EVENT_FIELDS:
        value = payload.get(key)
        if value is None:
            continue
        if key == 'cost_usd':
            if type(value) in (float, int) and math.isfinite(value) and 0 <= value <= 1000:
                clean[key] = value
            continue
        if key in {'elapsed_ms', 'input_tokens', 'output_tokens'}:
            if type(value) is int and 0 <= value <= 10**12:
                clean[key] = value
        elif isinstance(value, str) and len(value) <= 160:
            if re.fullmatch(r'[A-Za-z0-9_./:+ -]+', value) and '://' not in value and '@' not in value:
                clean[key] = value
    if clean.get('kind') not in {'llm', 'tool', 'job', 'acceptance'}:
        raise ValueError('invalid_event_kind')
    return clean


class State:
    def __init__(self, root: Path):
        self.root = root
        root.mkdir(parents=True, exist_ok=True, mode=0o700)
        if root.is_symlink() or root.stat().st_mode & 0o077:
            raise ValueError('state_directory_not_private')
        self.path = root / 'workbench.sqlite'
        if self.path.is_symlink():
            raise ValueError('unsafe_database')
        with self.db() as db:
            db.executescript('''
              PRAGMA journal_mode=WAL;
              CREATE TABLE IF NOT EXISTS jobs(id TEXT PRIMARY KEY, request_key TEXT UNIQUE,
                operation TEXT, payload TEXT, fingerprint TEXT, status TEXT, created REAL,
                started REAL, ended REAL, result TEXT, error_type TEXT);
              CREATE TABLE IF NOT EXISTS events(id INTEGER PRIMARY KEY, created REAL, payload TEXT);
              CREATE TABLE IF NOT EXISTS documents(source TEXT PRIMARY KEY, title TEXT, body TEXT,
                digest TEXT, updated REAL, vector BLOB);
              CREATE TABLE IF NOT EXISTS edges(source TEXT, target TEXT, PRIMARY KEY(source,target));
              CREATE TABLE IF NOT EXISTS checks(name TEXT PRIMARY KEY, checked REAL, status TEXT, evidence TEXT);
            ''')
        self.path.chmod(0o600)

    @contextmanager
    def db(self):
        connection = sqlite3.connect(self.path, timeout=5)
        connection.row_factory = sqlite3.Row
        try:
            with connection:
                yield connection
        finally:
            connection.close()

    def submit(self, operation: str, payload: dict, key: str) -> dict:
        validate_key(key)
        if operation not in OPERATIONS or not isinstance(payload, dict):
            raise ValueError('invalid_operation')
        encoded = json.dumps(payload, sort_keys=True, ensure_ascii=False)
        if len(encoded.encode()) > 24000:
            raise ValueError('payload_too_large')
        fingerprint = hashlib.sha256((operation + encoded).encode()).hexdigest()
        with self.db() as db:
            db.execute('BEGIN IMMEDIATE')
            old = db.execute('SELECT * FROM jobs WHERE request_key=?', (key,)).fetchone()
            if old:
                if old['fingerprint'] != fingerprint:
                    raise ValueError('request_key_conflict')
                return self.job_view(old)
            if db.execute("SELECT count(*) FROM jobs WHERE status IN ('queued','running')").fetchone()[0] >= 5:
                raise ValueError('queue_full')
            ident = uuid.uuid4().hex
            db.execute('INSERT INTO jobs(id,request_key,operation,payload,fingerprint,status,created) VALUES(?,?,?,?,?,?,?)',
                       (ident, key, operation, encoded, fingerprint, 'queued', time.time()))
            row = db.execute('SELECT * FROM jobs WHERE id=?', (ident,)).fetchone()
        return self.job_view(row)

    @staticmethod
    def job_view(row) -> dict:
        item = {key: row[key] for key in ('id', 'operation', 'status', 'created', 'started', 'ended', 'error_type')}
        item['result'] = json.loads(row['result']) if row['result'] else None
        return item

    def jobs(self) -> list[dict]:
        with self.db() as db:
            return [self.job_view(r) for r in db.execute('SELECT * FROM jobs ORDER BY created DESC LIMIT 50')]

    def job(self, ident: str) -> dict:
        if not re.fullmatch(r'[a-f0-9]{32}', ident):
            raise ValueError('invalid_job')
        with self.db() as db:
            row = db.execute('SELECT * FROM jobs WHERE id=?', (ident,)).fetchone()
            if row is None:
                raise LookupError('job_not_found')
            return self.job_view(row)

    def claim(self):
        with self.db() as db:
            db.execute('BEGIN IMMEDIATE')
            row = db.execute("SELECT * FROM jobs WHERE status='queued' ORDER BY created LIMIT 1").fetchone()
            if row is None:
                return None
            db.execute("UPDATE jobs SET status='running',started=? WHERE id=?", (time.time(), row['id']))
            return {'id': row['id'], 'operation': row['operation'], 'payload': json.loads(row['payload'])}

    def finish(self, ident: str, result: dict | None = None, error_type: str | None = None):
        with self.db() as db:
            db.execute("UPDATE jobs SET status=?,ended=?,result=?,error_type=? WHERE id=? AND status='running'",
                       ('failed' if error_type else 'done', time.time(), json.dumps(result, ensure_ascii=False), error_type, ident))

    def interrupt_running(self):
        with self.db() as db:
            db.execute("UPDATE jobs SET status='interrupted',ended=?,error_type='worker_restarted' WHERE status='running'", (time.time(),))

    def finish_note_and_index(self, ident: str, result: dict):
        """Complete a committed note and enqueue its read-only index update atomically."""
        key = validate_key('brain-index-' + result['revision'])
        payload = json.dumps({'sources': [result['source']]}, sort_keys=True, ensure_ascii=False)
        fingerprint = hashlib.sha256(('memory_sync' + payload).encode()).hexdigest()
        with self.db() as db:
            db.execute('BEGIN IMMEDIATE')
            row = db.execute('SELECT status,operation FROM jobs WHERE id=?', (ident,)).fetchone()
            if not row or row['status'] != 'running' or row['operation'] != 'memory_note':
                raise ValueError('note_job_not_running')
            previous = db.execute('SELECT id,fingerprint FROM jobs WHERE request_key=?', (key,)).fetchone()
            if previous and previous['fingerprint'] != fingerprint:
                raise ValueError('index_request_conflict')
            followup = previous['id'] if previous else uuid.uuid4().hex
            result = {**result, 'index_job_id': followup}
            db.execute("UPDATE jobs SET status='done',ended=?,result=? WHERE id=?", (time.time(), json.dumps(result, ensure_ascii=False), ident))
            if previous is None:
                # The completed note frees one queue slot in this same transaction.
                db.execute('INSERT INTO jobs(id,request_key,operation,payload,fingerprint,status,created) VALUES(?,?,?,?,?,?,?)',
                           (followup, key, 'memory_sync', payload, fingerprint, 'queued', time.time()))
        return result

    def event(self, payload: dict):
        clean = safe_event(payload)
        with self.db() as db:
            db.execute('INSERT INTO events(created,payload) VALUES(?,?)', (time.time(), json.dumps(clean)))
            db.execute('DELETE FROM events WHERE id < (SELECT COALESCE(max(id),0)-10000 FROM events)')
        return clean

    def events(self) -> list[dict]:
        with self.db() as db:
            return [{'at': row['created'], **json.loads(row['payload'])}
                    for row in db.execute('SELECT * FROM events ORDER BY id DESC LIMIT 100')]

    def check(self, name: str, status: str, evidence: dict):
        with self.db() as db:
            db.execute('INSERT OR REPLACE INTO checks VALUES(?,?,?,?)',
                       (name, time.time(), status, json.dumps(evidence)))

    def checks(self) -> dict:
        with self.db() as db:
            return {r['name']: {'checked_at': r['checked'], 'status': r['status'], 'evidence': json.loads(r['evidence'])}
                    for r in db.execute('SELECT * FROM checks')}

    def index(self, source: str, title: str, body: str, vector: list[float] | None = None):
        if not source.endswith('.md') or source.startswith('/') or '..' in Path(source).parts:
            raise ValueError('invalid_note_source')
        if len(body) > 40000:
            raise ValueError('note_too_large')
        blob = None
        if vector is not None:
            if len(vector) != 1024 or not all(type(v) in (float, int) and math.isfinite(v) for v in vector):
                raise ValueError('invalid_vector')
            blob = struct.pack('<1024f', *vector)
        digest = hashlib.sha256(body.encode()).hexdigest()
        with self.db() as db:
            db.execute('INSERT OR REPLACE INTO documents VALUES(?,?,?,?,?,?)',
                       (source, title[:160], body, digest, time.time(), blob))
            db.execute('DELETE FROM edges WHERE source=?', (source,))
            for target in re.findall(r'\[\[([^\]|]+)', body):
                if len(target) <= 180 and '..' not in Path(target).parts:
                    db.execute('INSERT OR IGNORE INTO edges VALUES(?,?)', (source, target))

    def search(self, query: str, vector: list[float] | None = None) -> list[dict]:
        terms = set(re.findall(r'\w+', normalize(query)))
        if not terms or len(query) > 300:
            raise ValueError('invalid_search')
        if vector is not None and (len(vector) != 1024 or not all(math.isfinite(v) for v in vector)):
            raise ValueError('invalid_vector')
        ranked = []
        with self.db() as db:
            for row in db.execute('SELECT * FROM documents'):
                words = set(re.findall(r'\w+', normalize(row['title'] + ' ' + row['body'])))
                lexical = len(terms & words) / len(terms)
                semantic = None
                if vector is not None and row['vector']:
                    stored = struct.unpack('<1024f', row['vector'])
                    semantic = sum(a * b for a, b in zip(vector, stored))
                score = lexical + (semantic or 0)
                if score > 0:
                    lines = row['body'].splitlines()
                    match = next((i for i, line in enumerate(lines) if terms & set(re.findall(r'\w+', normalize(line)))), 0)
                    start = max(0, match - 3)
                    selected, size = [], 0
                    for line in lines[start:start + 35]:
                        if size + len(line) > 4000:
                            break
                        selected.append(line)
                        size += len(line) + 1
                    if not selected:
                        selected = [lines[start][:4000]] if lines else ['']
                    ranked.append({'source': row['source'], 'title': row['title'], 'digest': row['digest'],
                                   'indexed_at': row['updated'], 'excerpt': '\n'.join(selected),
                                   'line_start': start + 1, 'line_end': start + len(selected),
                                   'score': round(score, 4), 'retrieval': 'hybrid' if semantic is not None else 'lexical'})
        return sorted(ranked, key=lambda x: x['score'], reverse=True)[:5]

    def graph(self) -> dict:
        with self.db() as db:
            nodes = [{'id': r['source'], 'label': r['title']} for r in db.execute('SELECT source,title FROM documents LIMIT 100')]
            edges = [dict(r) for r in db.execute('SELECT source,target FROM edges LIMIT 300')]
        return {'nodes': nodes, 'edges': edges}
