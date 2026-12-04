#!/usr/bin/env python3
"""Build or verify the source-only deployment manifest."""
import argparse
import hashlib
import json
from pathlib import Path


def files(root):
    return {str(p.relative_to(root)): hashlib.sha256(p.read_bytes()).hexdigest()
            for p in sorted(root.rglob('*')) if p.is_file() and p != root / 'manifest.json'
            and '__pycache__' not in p.parts and not p.name.endswith('.pyc')}


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--check', action='store_true')
    args = parser.parse_args()
    root = Path(__file__).resolve().parent
    target = root / 'manifest.json'
    manifest = {'schema': 1, 'files': files(root)}
    if args.check:
        if json.loads(target.read_text()) != manifest:
            raise SystemExit('Source manifest mismatch')
        print('Source manifest verified:', len(manifest['files']), 'files')
    else:
        target.write_text(json.dumps(manifest, indent=2, sort_keys=True) + '\n')
        print('Source manifest written:', len(manifest['files']), 'files')
