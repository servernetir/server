#!/usr/bin/env python3
"""Build private, offline country indexes. Python 3.6+ on Linux.

Download user-country.csv from SOURCE into a private directory. Verify the
release's asset digest at RELEASE before passing an updated --sha256.
Run as the application owner, never as part of a visitor request:
  python3 build.py --input-dir /private/stage --output-dir /private/visitor-country
The output is a relative symlink. Retain the previous generation for rollback.
"""
import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import socket
import stat
import tempfile
import time


SOURCE = 'https://github.com/sapics/ip-location-db/releases/download/latest/user-country.csv'
RELEASE = 'https://api.github.com/repos/sapics/ip-location-db/releases/tags/latest'
# PDDL v1.0, downloaded 2026-12-21, asset updated 2026-12-20T23:54:52Z.
PIN = '89b7f1519a2295399c95af1f24c7c7e9be515b984a3b8b60298b9b894074788e'
MIN_ROWS, MAX_ROWS = 100000, 2000000
MAX_BYTES = 128 * 1024 * 1024


def convert(source, dest, expected):
    source_hash = hashlib.sha256()
    hashes = {v: hashlib.sha256() for v in (4, 6)}
    counts = {4: 0, 6: 0}
    previous = {4: b'', 6: b''}
    countries = set()
    total = 0
    with source.open('rb') as raw, (dest / 'v4.bin').open('xb') as v4, (dest / 'v6.bin').open('xb') as v6:
        while True:
            line = raw.readline(128)
            if not line:
                break
            total += len(line)
            if total > MAX_BYTES or len(line) == 128:
                raise ValueError('input or line too large')
            source_hash.update(line)
            first, last, cc = line.rstrip(b'\r\n').split(b',')
            if not re.fullmatch(b'[A-Z]{2}', cc):
                raise ValueError('invalid country')
            version = 6 if b':' in first else 4
            family = socket.AF_INET6 if version == 6 else socket.AF_INET
            lo = socket.inet_pton(family, first.decode('ascii'))
            hi = socket.inet_pton(family, last.decode('ascii'))
            if lo > hi or lo <= previous[version]:
                raise ValueError('unordered or overlapping range')
            previous[version] = hi
            counts[version] += 1
            if counts[version] > MAX_ROWS:
                raise ValueError('too many records')
            countries.add(cc)
            # Inclusive bounds, network byte order, then two ASCII bytes.
            record = lo + hi + cc
            (v4 if version == 4 else v6).write(record)
            hashes[version].update(record)
        for handle in (v4, v6):
            handle.flush()
            os.fsync(handle.fileno())
    if source_hash.hexdigest() != expected:
        raise ValueError('release digest mismatch')
    if min(counts.values()) < MIN_ROWS or len(countries) < 200 or not set(b'IR DE TR RU AZ FR SA US AE'.split()) <= countries:
        raise ValueError('insufficient address or country coverage')
    files = {}
    for version, width in ((4, 10), (6, 34)):
        file = dest / ('v%d.bin' % version)
        if file.stat().st_size != width * counts[version]:
            raise ValueError('record size mismatch')
        files[file.name] = dict(rows=counts[version], width=width, sha256=hashes[version].hexdigest())
    return dict(format=1, source=SOURCE, release=RELEASE, license='PDDL-1.0', sha256=expected,
                bytes=total, built_at=int(time.time()), countries=len(countries), files=files)


def build(input_dir, output, expected):
    if not re.fullmatch('[a-f0-9]{64}', expected):
        raise ValueError('expected lowercase SHA-256')
    source = input_dir / 'user-country.csv'
    info = source.lstat()
    if not stat.S_ISREG(info.st_mode) or info.st_size > MAX_BYTES:
        raise ValueError('expected a regular, bounded source file')
    parent = output.parent.resolve(strict=False)
    if not output.name or output.name in ('.', '..') or {'public_html', 'public', 'htdocs', 'www'}.intersection(parent.parts):
        raise ValueError('choose a private output directory')
    parent.mkdir(parents=True, mode=0o700, exist_ok=True)
    link = parent / output.name
    prefix = '.' + link.name + '-generation-'
    if os.path.lexists(link):
        if not link.is_symlink() or not re.fullmatch(re.escape(prefix) + '[a-z0-9_]+', os.readlink(link)):
            raise ValueError('refusing to replace an unmanaged destination')
    with tempfile.TemporaryDirectory(dir=str(parent), prefix='.country-build-') as tmp:
        stage = Path(tmp) / 'data'
        stage.mkdir(mode=0o700)
        manifest = convert(source, stage, expected)
        with (stage / 'manifest.json').open('x') as meta:
            json.dump(manifest, meta, sort_keys=True, indent=2)
            meta.write('\n')
            meta.flush()
            os.fsync(meta.fileno())
        generation = parent / (prefix + Path(tmp).name.split('-')[-1])
        stage.rename(generation)
        pending = Path(tmp) / 'current'
        pending.symlink_to(generation.name)
        os.replace(pending, link)
    return manifest


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--input-dir', type=Path, required=True)
    parser.add_argument('--output-dir', type=Path, required=True)
    parser.add_argument('--sha256', default=PIN)
    args = parser.parse_args()
    os.umask(0o077)
    try:
        print(json.dumps(build(args.input_dir, args.output_dir, args.sha256), sort_keys=True))
    except (ValueError, OSError) as exc:
        parser.exit(1, 'Country index not published: %s\n' % exc)
