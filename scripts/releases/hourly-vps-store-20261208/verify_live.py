"""Temporary: reproduce release candidates from live preimages (read-only)."""
import hashlib, json, sys, urllib.request
from pathlib import Path
C = sys.argv[1]
BASE = f'https://raw.githubusercontent.com/servernetir/server/{C}/scripts/releases/hourly-vps-store-20261208/'
def get(n): return urllib.request.urlopen(BASE + n, timeout=30).read()
H = Path.home()
sha = lambda b: hashlib.sha256(b).hexdigest()
def apply(data, edits, reverse=True):
    out = data
    for e in edits:
        o, n = e['old'].encode(), e['new'].encode()
        assert out.count(o) == 1, ('anchor', e['old'][:60])
        out = out.replace(o, n, 1)
    if reverse:
        back = out
        for e in reversed(edits):
            assert back.count(e['new'].encode()) == 1, ('reverse', e['new'][:60])
            back = back.replace(e['new'].encode(), e['old'].encode(), 1)
        assert back == data
    return out
ov = json.loads(get('overlay-draft.json'))
for src, entry in ov.items():
    dest = H / src.replace('website/', 'servernet_app/', 1)
    live = dest.read_bytes()
    assert sha(live) == entry['source_sha256'], ('live drift', src)
    print('overlay', src, sha(apply(live, entry['edits'])))
ve = json.loads(get('verify-edits.json'))
for src, edits in ve.items():
    dest = H / src.replace('website/', 'servernet_app/', 1)
    got = apply(dest.read_bytes(), edits, reverse=False)
    rec = get('reconciled/' + dest.name)
    print('reconciled', dest.name, sha(got) == sha(rec), sha(rec))
