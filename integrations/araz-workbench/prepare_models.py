#!/usr/bin/env python3
"""Download explicit official model files at immutable Hugging Face revisions."""
import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import urllib.request


def download(runtime: Path, manifest: dict):
    os.umask(0o077)
    receipt = runtime / 'model-preparation.json'
    checksums = {}
    for label, item in manifest.items():
        repo, revision = item['repo_id'], item['revision']
        if not re.fullmatch(r'[a-z0-9]{40}', revision) or not repo.startswith(('Qwen/', 'docling-project/', 'dropbox-dash/')):
            raise ValueError('unpinned_model')
        directory = (runtime / 'models' / label if label in {'embedding', 'asr', 'asr_whisper'}
                     else runtime / 'docling-models' / repo.replace('/', '--'))
        directory.mkdir(parents=True, exist_ok=True)
        marker = directory / 'source.json'
        if marker.exists():
            if json.loads(marker.read_text()) != item:
                raise ValueError('existing_model_revision_mismatch')
            continue
        api = f'https://huggingface.co/api/models/{repo}/revision/{revision}'
        with urllib.request.urlopen(api, timeout=30) as response:
            metadata = json.load(response)
        if metadata['sha'] != revision:
            raise ValueError('unexpected_model_revision')
        files = [s['rfilename'] for s in metadata['siblings']
                 if s['rfilename'].endswith(('.json', '.safetensors', '.txt', '.jinja'))
                 or (label == 'asr_whisper' and s['rfilename'] == 'model.bin')]
        if label == 'table':
            files = [f for f in files if f.startswith('model_artifacts/tableformer/accurate/')]
        checksums[label] = {}
        for filename in files:
            if Path(filename).is_absolute() or '..' in Path(filename).parts:
                raise ValueError('unsafe_model_filename')
            receipt.write_text(json.dumps({'phase': 'downloading', 'model': label, 'file': filename}))
            target = directory / filename
            target.parent.mkdir(parents=True, exist_ok=True)
            if target.exists():
                raise FileExistsError('Inspect an incomplete model preparation before resuming')
            digest = hashlib.sha256()
            with urllib.request.urlopen(f'https://huggingface.co/{repo}/resolve/{revision}/{filename}', timeout=90) as response, target.open('xb') as output:
                while chunk := response.read(1024 * 1024):
                    output.write(chunk)
                    digest.update(chunk)
            checksums[label][filename] = digest.hexdigest()
        (directory / 'checksums.json').write_text(json.dumps(checksums[label], indent=2))
        marker.write_text(json.dumps(item))
    (runtime / 'models.lock.json').write_text(json.dumps(manifest, indent=2))
    receipt.write_text(json.dumps({'phase': 'prepared', 'models': manifest}, indent=2))


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--runtime', type=Path, required=True)
    parser.add_argument('--manifest', type=Path, required=True)
    args = parser.parse_args()
    download(args.runtime, json.loads(args.manifest.read_text()))
