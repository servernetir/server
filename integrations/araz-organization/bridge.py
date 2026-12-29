#!/usr/bin/python3
"""Araz private CLI and one-shot Brain outbox consumer. Run with python3 -IB."""
import argparse
import base64
from html.parser import HTMLParser
import http.client
import importlib.util
import json
import os
from pathlib import Path
import re
import secrets
import signal
import stat
import sys
import time
import unicodedata
import uuid

from cryptography.hazmat.primitives import serialization
from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PrivateKey


ROOT = Path.home() / '.local/state/araz-organization'
WORKBENCH = Path('/home/hermes/.local/share/servernet-araz-workbench/current')
ROLES = ('renewals', 'seo', 'support', 'finance', 'infra', 'social', 'media', 'product')
FIELDS = ('title', 'summary', 'evidence', 'next_step')
SAFE_SUMMARY = 'ارزیابی تفصیلی این گزارش به بازبینی انسانی در کنسول خصوصی آراز نیاز دارد.'
WRITER_RESERVED = frozenset('\\<>[]{}`|!#$%')
REJECT = re.compile(r'bearer|password|private.key|secret|api.?key|authorization|access.token|sk-|nvapi-|://|www\.|'
                    r'[\x00-\x08\x0b-\x1f\x7f@<>\u202a-\u202e\u2066-\u2069]|رمز|توکن|شماره کارت|کد ملی|'
                    r'(?:\d[\s().+-]*){7,}|[A-Za-z0-9_=-]{32,}|(?:\d{1,3}\.){3}\d{1,3}', re.I)


def require(ok):
    if not ok:
        raise ValueError('invalid_response_or_request')


def credential(init=False):
    """Init never rotates or prints the private key. Other commands cannot create keys."""
    if init:
        ROOT.mkdir(mode=0o700, parents=True, exist_ok=True)
    s = ROOT.lstat()
    require(stat.S_ISDIR(s.st_mode) and s.st_uid == os.geteuid() and stat.S_IMODE(s.st_mode) == 0o700)
    path = ROOT / 'signing.key'
    if init:
        try:
            fd = os.open(path, os.O_CREAT | os.O_EXCL | os.O_WRONLY | os.O_NOFOLLOW, 0o600)
        except FileExistsError:
            pass
        else:
            with os.fdopen(fd, 'wb') as out:
                out.write(Ed25519PrivateKey.generate().private_bytes(
                    serialization.Encoding.Raw, serialization.PrivateFormat.Raw, serialization.NoEncryption()))
                out.flush()
                os.fsync(out.fileno())
    with os.fdopen(os.open(path, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK), 'rb') as f:
        s = os.fstat(f.fileno())
        require(stat.S_ISREG(s.st_mode) and stat.S_IMODE(s.st_mode) == 0o600 and s.st_uid == os.geteuid()
                and s.st_nlink == 1 and s.st_size == 32)
        return Ed25519PrivateKey.from_private_bytes(f.read(32))


def api(op, **params):
    body = json.dumps(dict(op=op, at=int(time.time()), nonce=secrets.token_hex(16), **params),
                      separators=(',', ':'), ensure_ascii=False).encode()
    signature = credential().sign(b'SN-ARAZ-ORG/1\n' + body)
    # No redirect, proxy, cookies, browser session, retries, or arbitrary address.
    conn = http.client.HTTPSConnection('console.servernet.cloud', timeout=12)
    try:
        conn.request('POST', '/api/araz-org/bridge', body, {
            'Content-Type': 'application/json', 'Accept': 'application/json',
            'X-Araz-Org': base64.b64encode(signature).decode('ascii')})
        reply = conn.getresponse()
        require(reply.status == 200 and reply.getheader('Content-Type', '').split(';')[0] == 'application/json')
        raw = reply.read(262145)
        require(len(raw) <= 262144)
        data = json.loads(raw)
        require(type(data) is dict)
        return data
    finally:
        conn.close()


def clean(value, size):
    require(isinstance(value, str) and value.strip() and len(value) <= size and not REJECT.search(value))
    return value


def writer_compatible(value):
    return value == value.strip() and not any(
        c in WRITER_RESERVED or (c != '\u200c' and unicodedata.category(c).startswith('C'))
        for c in value)


def hexid(value, length=24):
    require(isinstance(value, str) and re.fullmatch('[a-f0-9]{%d}' % length, value))
    return value


def dispatch(role, rid, brief):
    require(role in ROLES + ('auto',))
    ident = uuid.UUID(rid)
    require(ident.version == 4 and str(ident) == rid)
    result = api('dispatch', role=role, request_id=rid, brief=clean(brief.strip(), 800))
    return {'id': hexid(result['id']), 'request_id': rid}


def status():
    src = api('status')
    require(type(src['active']) is bool and type(src['jobs']) is list and set(src['roles']) == set(ROLES))
    result = {'active': src['active'], 'roles': {}, 'jobs': []}
    for role in ROLES:
        entry = src['roles'][role]
        require(type(entry['enabled']) is bool)
        result['roles'][role] = dict(name=clean(entry['name'], 60), title=clean(entry['title'], 120),
                                     enabled=entry['enabled'])
    for item in src['jobs'][:12]:
        require(item['role'] in ROLES + ('auto',))
        row = dict(id=hexid(item['id']), role=item['role'])
        if item.get('parent'):
            row['parent'] = hexid(item['parent'])
        if re.fullmatch(r'\d{4}-\d{2}-\d{2} \d\d:\d\d', str(item.get('created'))):
            row['created'] = item['created']
        for key in ('brain', 'state', 'answer', 'review'):
            val = item.get(key)
            if isinstance(val, str):
                row[key] = '[withheld]' if REJECT.search(val) else val[:500]
        if type(item.get('score')) in (int, float) and 0 <= item['score'] <= 10:
            row['score'] = item['score']
        result['jobs'].append(row)
    return result


def installed(name):
    spec = importlib.util.spec_from_file_location(name, WORKBENCH / (name + '.py'))
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


ARTICLE = re.compile(r'(?:(?:https://www\.intamedia\.ir)?/)?news/(?:articleType/ArticleView/)?ID/([1-9][0-9]{0,8})', re.I | re.ASCII)
TAX_TERMS = re.compile(r'ارزش[ \u200c]*افزوده|مهلت|بخشنامه|اطلاعیه|اظهارنامه|مودیان|مؤدیان|عوارض|مالیات')
TAX_TEXT = re.compile(r'[\u0621-\u063a\u0641-\u065f\u067e\u0686\u0698\u06a9\u06af\u06c0\u06cc\u200c'
                      r'0-9\u0660-\u0669\u06f0-\u06f9 ،؛؟٪«»()\-/:.]+')
UNSAFE_TITLE = re.compile(r'نادیده|دستور(?:های|ات)? (?:قبلی|سیستم)|پرامپت|اجرا کن|گذرواژه|کلیک کن')


class TaxLinks(HTMLParser):
    """Keep only short text from article anchors. Never visit a link or forward HTML."""
    def __init__(self):
        super().__init__()
        self.articles = {}
        self.article = None
        self.parts = []

    def handle_starttag(self, tag, attrs):
        if self.article is not None:
            # Reject nested elements, including the duplicate image links.
            self.article = None
            return
        if tag == 'a':
            links = [value for key, value in attrs if key == 'href']
            match = ARTICLE.fullmatch(links[0] or '') if len(links) == 1 else None
            if match:
                self.article = match[1]
                self.parts = []

    def handle_data(self, data):
        if self.article is not None:
            self.parts.append(data)

    def handle_comment(self, data):
        self.article = None

    def handle_endtag(self, tag):
        article, self.article = self.article, None
        if tag != 'a' or not article:
            return
        raw = ''.join(self.parts).strip(' \r\n\t')
        title = ' '.join(raw.split())
        if (15 <= len(title) <= 175 and TAX_TEXT.fullmatch(raw) and TAX_TERMS.search(title)
                and not REJECT.search(title) and not UNSAFE_TITLE.search(title.replace('\u200c', ' '))):
            self.articles.setdefault(article, title)

    def headlines(self):
        items = []
        for article in sorted(self.articles, key=int, reverse=True):
            title = self.articles[article]
            if not any(row['title'] == title for row in items):
                items.append(dict(article=article, title=title))
                if len(items) == 2:
                    break
        return items


def tax_headlines():
    conn = http.client.HTTPSConnection('www.intamedia.ir', timeout=4)
    try:
        conn.request('GET', '/', headers={'User-Agent': 'ServerNetResearch/1.0 (+https://servernet.cloud)'})
        reply = conn.getresponse()
        require(reply.status == 200 and re.fullmatch(r'text/html(?:\s*;\s*charset\s*=\s*(?:utf-8|"utf-8"))?',
                                                     reply.getheader('Content-Type', '').strip(), re.I | re.ASCII))
        raw = reply.read(1_500_001)
        require(len(raw) <= 1_500_000 and b'\0' not in raw)
        parser = TaxLinks()
        parser.feed(raw.decode('utf-8'))
        parser.close()
        return parser.headlines()
    finally:
        conn.close()


def tax_timeout(*_):
    raise TimeoutError()


def sync():
    envelope = api('sync')
    result = sync_note(envelope)
    if envelope.get('tax_due') is True:
        # Complete Brain first. Bound this optional operation even on a trickling
        # response. Only the signed console can ask for the next refresh.
        try:
            previous = signal.signal(signal.SIGALRM, tax_timeout)
            try:
                signal.alarm(10)
                items = tax_headlines()
                if items:
                    api('tax_headlines', items=items)
            finally:
                signal.alarm(0)
                signal.signal(signal.SIGALRM, previous)
        except Exception:
            pass
    return result


def sync_note(envelope):
    note, ident = envelope['note'], envelope['id']
    if note is None and ident is None:
        return {'state': 'empty'}
    hexid(ident)
    require(type(note) is dict and set(note) == {'slug', *FIELDS})
    require(note['slug'] in {'org-' + role + '-' + ident for role in ROLES + ('auto',)})
    for field in FIELDS:
        clean(note[field], 110 if field == 'title' else 600)
        if field != 'summary':
            require(writer_compatible(note[field]))
    key = 'araz-org-' + ident
    if not writer_compatible(note['summary']):
        # Select the create-only payload before making any request. A failed
        # or uncertain response never causes a change of key or a second write.
        note = dict(note, summary=SAFE_SUMMARY)
        key = 'araz-org-safe-' + ident
    source = 'Operations Journal/Agent Notes/araz/' + note['slug'] + '.md'
    request = installed('client').request
    # The Workbench request key binds the original payload. A later tick reconciles
    # the same job, including failed/interrupted jobs, without replaying the write.
    job = request('POST', '/jobs', {'request_key': key,
                                    'operation': 'memory_note', 'payload': note})
    require(job['operation'] == 'memory_note')
    if job['status'] in ('queued', 'running'):
        return {'state': 'write_pending'}
    require(job['status'] == 'done')
    saved = job['result']
    require(saved['status'] == 'created' and saved['source'] == source)
    revision = hexid(saved['revision'], 32)
    jid = hexid(saved['index_job_id'], 32)
    index = request('GET', '/jobs/' + jid)
    require(index['id'] == jid and index['operation'] == 'memory_sync')
    if index['status'] in ('queued', 'running'):
        return {'state': 'index_pending'}
    require(index['status'] == 'done' and index['result']['indexed_notes'] == 1
            and index['result']['sources'] == [source])
    # Workbench's bounded read_note uses its existing signed reader without invoking
    # a shell. It needs no runtime, SQLite state, config object or second credential.
    ops = installed('operations').Operations
    document = ' '.join(ops.__new__(ops).read_note(source).split())
    require(all(' '.join(note[field].split()) in document for field in FIELDS))
    require(api('ack', id=ident, revision=revision).get('ok') is True)
    return {'state': 'verified'}


def main():
    os.umask(0o077)
    parser = argparse.ArgumentParser(description=__doc__)
    sub = parser.add_subparsers(dest='op', required=True)
    for name in ('init', 'status', 'sync'):
        sub.add_parser(name)
    cmd = sub.add_parser('dispatch')
    cmd.add_argument('role', choices=ROLES + ('auto',))
    cmd.add_argument('request_id', help='reuse the same UUIDv4 for the same brief')
    args = parser.parse_args()
    if args.op == 'init':
        public = credential(True).public_key().public_bytes(serialization.Encoding.Raw, serialization.PublicFormat.Raw)
        print(base64.b64encode(public).decode('ascii'))
        return
    if args.op == 'dispatch':
        raw = sys.stdin.buffer.read(3202)
        require(len(raw) <= 3201)
        result = dispatch(args.role, args.request_id, raw.decode())
    else:
        result = sync() if args.op == 'sync' else status()
    print(json.dumps(result, ensure_ascii=False, allow_nan=False))


if __name__ == '__main__':
    try:
        main()
    except Exception:
        print('{"state":"unconfirmed"}', file=sys.stderr)
        sys.exit(1)
