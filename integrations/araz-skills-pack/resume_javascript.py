#!/usr/bin/python3 -B
"""Resume only the reconciled npm-config failure before JS dependencies existed."""
import fcntl
import hashlib
import json
import os
from pathlib import Path
from prepare_tools import BASE, ROOT, NODE_HASH, tool_environment, finish_tools, status


def main():
    if os.getuid() == 0 or Path.home() != Path('/home/hermes'):
        raise SystemExit('Run only as hermes')
    os.umask(0o077)
    with (BASE / 'prepare.lock').open('a') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        previous = json.loads((ROOT / 'status.json').read_text())
        if previous.get('stage') != 'failed' or previous.get('error_type') != 'CalledProcessError':
            raise SystemExit('Unexpected preparation state')
        if (ROOT / 'javascript/package-lock.json').exists() or (ROOT / 'javascript/node_modules').exists():
            raise SystemExit('Existing JS install requires separate reconciliation')
        package = json.loads((ROOT / 'javascript/package.json').read_text())
        if package != {'name': 'servernet-araz-private-tools', 'private': True, 'version': '1.0.0', 'dependencies': {'@playwright/cli': '0.1.25'}}:
            raise SystemExit('Unexpected JS package')
        if hashlib.sha256((ROOT / 'node-v22.23.5-linux-x64.tar.xz').read_bytes()).hexdigest() != NODE_HASH:
            raise SystemExit('Node archive hash mismatch')
        if not (ROOT / 'requirements.lock').is_file() or not (ROOT / 'python/bin/hf').is_file():
            raise SystemExit('Python preparation incomplete')
        evidence = ROOT / 'status-before-javascript-resume.json'
        if evidence.exists():
            raise SystemExit('Resume has already been attempted; reconcile it')
        evidence.write_text(json.dumps(previous, sort_keys=True) + '\n')
        env = tool_environment()
        env['PATH'] = str(ROOT / 'node/bin') + ':/usr/bin:/bin'
        try:
            finish_tools(env)
        except Exception as error:
            status('failed', error_type=type(error).__name__)
            raise


if __name__ == '__main__':
    main()
