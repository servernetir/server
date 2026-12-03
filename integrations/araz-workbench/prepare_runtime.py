#!/usr/bin/env python3
"""Prepare private, pinned runtimes without changing Hermes or starting services."""
from __future__ import annotations

import argparse
import hashlib
import json
import os
from pathlib import Path
import subprocess
import tarfile
import urllib.request
import zipfile

ROOT = Path('/home/hermes/.local/share/servernet-araz-workbench/20261204-v1')
UV = Path('/home/hermes/.hermes/tools/uv-0.13.5-linux-x64/uv')

CORE = '''[project]
name = "servernet-araz-workers"
version = "1.0.0"
requires-python = ">=3.12,<3.13"
dependencies = [
  "docling==2.156.0", "transformers==5.25.1", "torch==2.15.0+cpu",
  "torchvision==0.29.2+cpu", "accelerate>=1.1,<2", "soundfile==0.13.1",
  "soxr>=0.5,<2", "langfuse==5.3.0", "langfuse-lite==0.1.1",
  "httpx==0.28.1", "PyYAML==6.0.3", "reportlab>=4.4,<5",
]
[[tool.uv.index]]
name = "pytorch-cpu"
url = "https://download.pytorch.org/whl/cpu"
explicit = true
[tool.uv.sources]
torch = { index = "pytorch-cpu" }
torchvision = { index = "pytorch-cpu" }
'''
COGNEE = '''[project]
name = "servernet-araz-memory"
version = "1.0.0"
requires-python = ">=3.12,<3.13"
dependencies = ["cognee==1.6.11", "PyYAML==6.0.3"]
'''
VOICE = '''[project]
name = "servernet-araz-voice"
version = "1.0.0"
requires-python = ">=3.12,<3.13"
dependencies = ["faster-whisper==1.2.1", "soundfile==0.13.1", "av==16.0.1"]
'''


def receipt(root: Path, phase: str, **fields):
    target = root / 'preparation.json'
    data = {'schema': 1, 'phase': phase, **fields}
    temporary = target.with_suffix('.tmp')
    temporary.write_text(json.dumps(data, indent=2))
    os.replace(temporary, target)


def fetch(root: Path, asset: dict) -> Path:
    name = asset['name']
    if Path(name).name != name or not asset['url'].startswith('https://github.com/grafana/'):
        raise ValueError('Unapproved binary source')
    expected = asset['digest'].removeprefix('sha256:')
    if len(expected) != 64:
        raise ValueError('A pinned SHA-256 is required')
    destination = root / 'downloads' / name
    destination.parent.mkdir(exist_ok=True)
    if destination.exists():
        raise FileExistsError('Reconcile an existing download before resuming')
    digest = hashlib.sha256()
    with urllib.request.urlopen(asset['url'], timeout=45) as response, destination.open('xb') as output:
        size = 0
        while chunk := response.read(1024 * 1024):
            size += len(chunk)
            if size > asset['size'] + 1024:
                raise ValueError('Unexpected artifact size')
            output.write(chunk)
            digest.update(chunk)
    if digest.hexdigest() != expected:
        raise ValueError('Binary checksum mismatch')
    return destination


def prepare(root: Path, assets: list[dict]):
    os.umask(0o077)
    if root.exists():
        raise FileExistsError('Preparation already exists; inspect its receipt')
    root.mkdir(parents=True)
    receipt(root, 'started')
    for label, content in [('core', CORE), ('memory', COGNEE), ('voice', VOICE)]:
        directory = root / label
        directory.mkdir()
        (directory / 'pyproject.toml').write_text(content)
        receipt(root, 'resolving', component=label)
        subprocess.run([str(UV), 'lock', '--project', str(directory), '--python', '/usr/bin/python3'], check=True)
        receipt(root, 'installing', component=label)
        subprocess.run([str(UV), 'sync', '--project', str(directory), '--python', '/usr/bin/python3',
                        '--frozen', '--no-install-project'], check=True)
    for asset in assets:
        receipt(root, 'downloading', component=asset['name'])
        source = fetch(root, asset)
        directory = root / asset['kind']
        directory.mkdir()
        if source.name.endswith('.deb'):
            subprocess.run(['/usr/bin/dpkg-deb', '-x', str(source), str(directory)], check=True)
        elif source.name.endswith('.zip'):
            with zipfile.ZipFile(source) as bundle:
                for info in bundle.infolist():
                    if '/' in info.filename or info.filename.startswith('.'):
                        raise ValueError('Unexpected zip member')
                bundle.extractall(directory)
            for path in directory.iterdir():
                path.chmod(0o700)
        else:
            with tarfile.open(source) as bundle:
                bundle.extractall(directory, filter='data')
    receipt(root, 'prepared', runtime=str(root), assets=assets,
            locks={label: hashlib.sha256((root / label / 'uv.lock').read_bytes()).hexdigest()
                   for label in ('core', 'memory', 'voice')})


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--assets', required=True, type=Path)
    args = parser.parse_args()
    try:
        prepare(ROOT, json.loads(args.assets.read_text()))
    except Exception as error:
        if ROOT.exists():
            receipt(ROOT, 'failed', error_type=type(error).__name__)
        raise
