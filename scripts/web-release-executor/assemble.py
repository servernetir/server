#!/usr/bin/env python3
"""On a trusted development checkout, export pinned Git objects as private data."""

import argparse
import os
import subprocess
from pathlib import Path

from bundle import HERE, MAX_BLOB, MAX_JSON, PROFILE_NAMES, RELEASE, RELAY_RELEASE, canonical, profile, require, sha, validate_metadata


def git(repo, *args):
    return subprocess.run(['git', '--no-replace-objects', '-C', str(repo), *args],
                          check=True, stdin=subprocess.DEVNULL, stdout=subprocess.PIPE,
                          stderr=subprocess.DEVNULL, timeout=15).stdout


def blob(repo, commit, path, limit):
    ref = f'{commit}:{path}'
    require(git(repo, 'cat-file', '-t', ref) == b'blob\n', 'not_a_git_blob')
    size = int(git(repo, 'cat-file', '-s', ref))
    require(0 < size <= limit, 'unexpected_git_blob_size')
    data = git(repo, 'cat-file', 'blob', ref)
    require(len(data) == size, 'unexpected_git_blob_read')
    return data


def put(path, value):
    fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
    with os.fdopen(fd, 'wb') as handle:
        handle.write(value)


def assemble(repo, output, enrolled):
    for key in ('manifest_commit', 'git_source_commit'):
        git(repo, 'merge-base', '--is-ancestor', enrolled[key], 'refs/remotes/origin/develop')
    commit, release = enrolled['manifest_commit'], enrolled['release']
    manifest = blob(repo, commit, f'scripts/releases/{release}/manifest.json', MAX_JSON)
    overlays = (canonical({}) if release == RELAY_RELEASE else
                blob(repo, commit, f'scripts/{release}/reconciliation-overlays.json', MAX_JSON))
    validate_metadata(manifest, overlays, enrolled)
    blobs = []
    for pinned in enrolled['git_blobs']:
        data = blob(repo, enrolled['git_source_commit'], pinned['source'], MAX_BLOB)
        require(sha(data) == pinned['sha256'], 'git_blob_digest_mismatch')
        blobs.append(data)
    # Entire immutable input is verified before creating a capsule.
    require(output.parent.is_dir() and output.parent.resolve() == output.parent, 'invalid_output_parent')
    output.mkdir(mode=0o700)
    (output/'sources').mkdir(mode=0o700)
    put(output/'manifest.json', manifest)
    put(output/'reconciliation-overlays.json', overlays)
    for index, data in enumerate(blobs):
        put(output/'sources'/f'{index:02d}', data)
    return len(blobs)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('output', type=Path, help='New absolute destination in a private development workspace')
    parser.add_argument('--release', choices=PROFILE_NAMES, default=RELEASE)
    args = parser.parse_args()
    require(args.output.is_absolute() and '..' not in args.output.parts, 'invalid_output_path')
    count = assemble(HERE.parents[1], args.output, profile(args.release))
    print(f'capsule_complete: {count} verified Git blobs; no runtime deployment')
