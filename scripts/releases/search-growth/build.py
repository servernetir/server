"""Prepare one growth release from a reviewed plan, without touching production.

    build.py manifest <plan.json>   writes manifest.json and reconciliation-overlays.json
    build.py profile <release>      registers the committed manifest with the executor

Commit the application change first, the manifest second and the profile third:
each step pins the commit before it. The plan is
{"release", "commit", "files": [{"path", "before", "edits"?, "after"?}]}, with
paths relative to website/. "before" is the live digest (null for a new file).
A file that differs in production carries "edits" against the live text and the
digest those edits produce there, so an unrelated live difference is preserved.
"""
import hashlib
import json
from pathlib import Path
import re
import subprocess
import sys

REPO = Path(__file__).resolve().parents[3]
EXECUTOR = REPO / 'scripts/web-release-executor'
CHANGED = ('search_growth_scope.py', 'search-growth-profiles.json')
# Files that gained the generic hook in the first round only.
HOOKS = ('bundle.py', 'release_operator.py', 'transaction.py')


def canonical(value):
    return json.dumps(value, ensure_ascii=False, separators=(',', ':'), allow_nan=False).encode() + b'\n'


def sha(data):
    return hashlib.sha256(data).hexdigest()


def git(*args):
    return subprocess.check_output(['git', '-C', str(REPO), *args])


def destination(path):
    if path.startswith('public/assets/'):
        return 'public_html/' + path.removeprefix('public/')
    return 'servernet_app/' + path


def manifest(plan):
    release, commit = plan['release'], plan['commit']
    assert re.fullmatch(r'search-growth-\d{8}(?:-[a-z0-9]{1,12})?', release) and re.fullmatch('[a-f0-9]{40}', commit)
    rows, overlays = [], {}
    for item in plan['files']:
        source = 'website/' + item['path']
        digest = sha(git('show', f'{commit}:{source}'))
        if 'edits' in item:
            operation, digest = 'overlay', item['after']
            overlays[source] = {'source_sha256': item['before'], 'proposed_sha256': digest,
                                'edits': [{'old': old, 'new': new, 'count': 1} for old, new in item['edits']]}
        else:
            operation = 'add' if item['before'] is None else 'replace'
        rows.append({'source': source, 'destination': destination(item['path']), 'operation': operation,
                     'before': item['before'], 'after': digest})
    folder = REPO / 'scripts/releases' / release
    folder.mkdir(parents=True, exist_ok=True)
    (folder / 'manifest.json').write_bytes(canonical({
        'schema': 'servernet-web-release/v1', 'release': release, 'git_source_commit': commit,
        'deployment_authorized': False, 'files': rows}))
    (folder / 'reconciliation-overlays.json').write_bytes(canonical(overlays))


def profile(release):
    folder = 'scripts/releases/' + release
    commit = git('log', '-1', '--format=%H', '--', folder + '/manifest.json').decode().strip()
    raw = git('show', f'{commit}:{folder}/manifest.json')
    overlays = git('show', f'{commit}:{folder}/reconciliation-overlays.json')
    data = json.loads(raw)
    source = data['git_source_commit']
    enrolled = {'release': release, 'repository': 'servernetir/server', 'manifest_commit': commit,
                'git_source_commit': source, 'manifest_sha256': sha(raw), 'overlay_sha256': sha(overlays),
                'git_blobs': [{'source': row['source'], 'destination': row['destination'],
                               'sha256': sha(git('show', f"{source}:{row['source']}"))} for row in data['files']]}
    pins = {}
    for name in CHANGED + HOOKS:
        shown = subprocess.run(['git', '-C', str(REPO), 'show', f'origin/develop:scripts/web-release-executor/{name}'],
                               capture_output=True)
        pins[name] = [sha(shown.stdout) if shown.returncode == 0 else None]
    path = EXECUTOR / CHANGED[1]
    profiles = json.loads(path.read_bytes()) if path.exists() else {}
    assert release not in profiles, 'round_already_registered'
    path.write_bytes(canonical(profiles | {release: enrolled}))
    module = EXECUTOR / CHANGED[0]
    text = module.read_text()
    entry = (f"    '{release}': Round(\n        '{sha(canonical(enrolled))}',\n"
             f"        '{sha(canonical(data['files']))}'),\n")
    marker = 'ROUNDS = {\n'
    assert text.count(marker) == 1
    module.write_text(text.replace(marker, marker + entry))
    for name in list(pins):
        pins[name].append(sha((EXECUTOR / name).read_bytes()))
        if pins[name][0] == pins[name][1]:
            del pins[name]
    (REPO / folder / 'enrollment.json').write_text(json.dumps(pins, indent=1) + '\n')


if __name__ == '__main__':
    if sys.argv[1] == 'manifest':
        manifest(json.loads(Path(sys.argv[2]).read_text()))
    else:
        profile(sys.argv[2])
