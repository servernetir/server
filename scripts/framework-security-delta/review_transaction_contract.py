"""Offline exact vendor transaction contract. Never grants install authority.

The reviewed pin digest is immutable. This is intentionally not an installed
operator profile: it does not change ordinary path limits or perform writes.
"""
import argparse
import io
import json
import os
import re
import shutil
import stat
import tarfile
import tempfile
import zipfile
from pathlib import Path

import verify_release_candidate as v

RELEASE = 'framework-security-delta-20261204'
PIN_DIGEST = '38155b1c0db9c663feb6abdb58b21bf05ffd1b35f4f112e27abd682d3dd12ac5'
JOURNAL_LIMIT = 32768
PAYLOAD_LIMIT = 2_097_152
RAW_MAP_SHA = {
    'vendor/composer/autoload_classmap.php': 'a2dbef0bef03891fe01820366d767ba35f4f4f695e86fd0cb2c1b948ace22eac',
    'vendor/composer/autoload_static.php': '4fa4121b8f2b20142319fcae450d6b879ba5fe0d57079c547025fbd710fd5326',
}
HASH = re.compile(r'[a-f0-9]{64}\Z')
SEGMENT = re.compile(r'[A-Za-z0-9._-]{1,120}\Z')


def require(ok, reason):
    if not ok:
        raise ValueError(reason)


def review_rows(pins):
    require(type(pins) is dict and len(pins) == 50, 'exact 50 paths required')
    require(v.METADATA <= pins.keys(), 'missing metadata')
    require(v.digest(pins) == PIN_DIGEST, 'reviewed pins mismatch')
    rows, seen = [], set()
    # Framework first, then metadata, with lockfile last. No order supplied
    # by an artifact or operator request can change this sequence.
    for path in sorted(pins, key=lambda p: (p == 'composer.lock', p in v.METADATA, p)):
        entry = pins[path]
        require(type(entry) is dict and set(entry) == {'before', 'after'}, 'invalid pin')
        require(path in v.METADATA or path.startswith(v.FRAMEWORK), 'outside reviewed scope')
        destination = 'servernet_app/' + path
        require(len(destination) <= 320 and all(SEGMENT.fullmatch(p) and not p.startswith('.')
                for p in destination.split('/')), 'invalid transaction path')
        require(destination.lower() not in seen, 'case-fold collision')
        seen.add(destination.lower())
        before, after = entry['before'], entry['after']
        require((before is None or isinstance(before, str) and HASH.fullmatch(before))
                and isinstance(after, str) and HASH.fullmatch(after) and before != after,
                'invalid or unchanged hashes')
        require(path not in v.METADATA or before is not None, 'metadata must be replacement')
        rows.append({'destination': destination, 'before': before, 'after': after})
    require(sum(row['before'] is None for row in rows) == 2, 'two additions required')
    return rows


def journal_upper_bound(rows):
    # Match the existing transaction._record encoding. Max-width Linux stat
    # fields conservatively bound every recorded publication, including mtime.
    # This is sizing evidence, not a proof of runtime drain or journal integrity.
    wide = 2**64 - 1
    signed_ns = -(2**63)
    journal = {'schema': 1, 'phase': 'recovery_required', 'rows': rows,
               'before_modes': [None if r['before'] is None else [511, wide] for r in rows],
               'publications': [[wide, wide, 511, wide, signed_ns] for _ in rows]}
    return len((json.dumps(journal, separators=(',', ':'), ensure_ascii=True) + '\n').encode())


def review_contract(pins):
    rows = review_rows(pins)
    size = journal_upper_bound(rows)
    require(size <= JOURNAL_LIMIT, 'journal limit exceeded')
    return {'schema': 1, 'release': RELEASE, 'pin_digest': PIN_DIGEST,
            'rows': rows, 'journal_upper_bound_bytes': size, 'journal_limit_bytes': JOURNAL_LIMIT,
            'ordinary_transaction_cap': 32, 'production_install_authorized': False,
            'operator_enrolled': False, 'runtime_transition_verified': False}


def review_payload_capacity(payload, pins, *, reconciled):
    """Bound real bytes; raw Composer maps are never a reconciled stage."""
    review_rows(pins)
    require(type(payload) is dict and set(payload) == set(pins), 'payload scope mismatch')
    require(type(reconciled) is bool, 'invalid stage mode')
    sizes = {}
    for path, data in payload.items():
        require(type(data) is bytes and 0 < len(data) <= PAYLOAD_LIMIT,
                'transaction payload byte limit: ' + path)
        expected = pins[path]['after'] if reconciled or path not in v.MAPS else RAW_MAP_SHA[path]
        require(v.sha(data) == expected, 'payload postimage mismatch: ' + path)
        sizes[path] = len(data)
    return {'payload_files': len(sizes), 'payload_bytes': sum(sizes.values()),
            'max_payload_bytes': max(sizes.values()), 'payload_limit_bytes': PAYLOAD_LIMIT,
            'raw_map_sizes': {} if reconciled else {p: sizes[p] for p in sorted(v.MAPS)},
            'reconciled_stage_verified': reconciled, 'production_install_authorized': False}


def archive_payload(data):
    pins = v.verify_artifact(data)
    with zipfile.ZipFile(io.BytesIO(data)) as archive:
        tar = archive.read('framework-delta.tar.gz')
    with tarfile.open(fileobj=io.BytesIO(tar), mode='r:gz') as archive:
        payload = {m.name[len('payload/'):]: archive.extractfile(m).read()
                   for m in archive if m.isfile() and m.name.startswith('payload/')}
    review_payload_capacity(payload, pins, reconciled=False)
    return pins, payload


def inspect_archive(data):
    pins, payload = archive_payload(data)
    return pins, review_payload_capacity(payload, pins, reconciled=False)


def assemble_private_stage(data, reconciled_maps, parent):
    """Assemble a new offline private directory from the original pinned archive.

    Map bytes must be supplied by an authorized private handoff; they are not
    fetched from the live tree or inferred from the raw CI maps. Nothing here
    enrolls a profile, acquires a release lock, or authorizes installation.
    """
    pins, raw = archive_payload(data)
    return _assemble_verified_payload(raw, pins, reconciled_maps, parent)


def _assemble_verified_payload(raw, pins, reconciled_maps, parent):
    review_payload_capacity(raw, pins, reconciled=False)
    require(type(reconciled_maps) is dict and set(reconciled_maps) == set(v.MAPS),
            'exact two reconciled maps required')
    payload = dict(raw)
    payload.update(reconciled_maps)
    # Verify all 50 final hashes and bounds before creating anything.
    review_payload_capacity(payload, pins, reconciled=True)
    require(isinstance(parent, Path) and parent.is_absolute() and parent.resolve() == parent,
            'invalid private stage parent')
    st = parent.lstat()
    require(stat.S_ISDIR(st.st_mode) and st.st_uid == os.geteuid()
            and stat.S_IMODE(st.st_mode) == 0o700, 'private stage parent required')
    # Only a new random child of a caller-owned private directory is created.
    # This is offline staging, not an installer or a hostile-writer boundary.
    root = Path(tempfile.mkdtemp(prefix='framework-candidate-', dir=parent))
    try:
        for path, body in sorted(payload.items()):
            target = root / path
            directory = root
            for part in Path(path).parts[:-1]:
                directory = directory / part
                directory.mkdir(mode=0o700, exist_ok=True)
            fd = os.open(target, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
            with os.fdopen(fd, 'wb') as stream:
                stream.write(body)
        result = inspect_stage(root, pins)
        return root, result
    except BaseException:
        # Only clean up the random child created above. Never touch the
        # supplied parent or pre-existing candidate directories.
        shutil.rmtree(root)
        raise


def inspect_rebuild(root):
    pins = v.verify_rebuild(root)
    payload = {p: v.read_regular(root, 'payload/' + p) for p in pins}
    return pins, review_payload_capacity(payload, pins, reconciled=False)


def _identity(st):
    # Ignore atime: reading evidence may update it. Include metadata that
    # changes when a file is replaced, written or linked.
    return (st.st_dev, st.st_ino, st.st_mode, st.st_nlink, st.st_size,
            st.st_uid, st.st_gid, st.st_mtime_ns, st.st_ctime_ns)


def inspect_stage(root, pins):
    # Read-only evidence, not an installer or a substitute for the release
    # lock, trusted parent ancestry or a verified runtime admission fence.
    review_rows(pins)
    require(root.is_absolute() and root.is_dir() and root.resolve() == root, 'invalid stage root')
    children = {}
    for path in pins:
        parts = path.split('/')
        for i, part in enumerate(parts):
            children.setdefault('/'.join(parts[:i]), set()).add(part)
    actual = {}
    owner = os.geteuid()

    def private_entry(st, mode):
        require(st.st_uid == owner and stat.S_IMODE(st.st_mode) == mode,
                'nonprivate stage permissions or owner')

    dir_flags = os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW
    file_flags = os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK

    def walk(fd, prefix):
        before = os.fstat(fd)
        private_entry(before, 0o700)
        expected = children[prefix]
        seen = set()
        with os.scandir(fd) as entries:
            for entry in entries:
                name = entry.name
                path = prefix + '/' + name if prefix else name
                require(name in expected and name not in seen, 'unexpected stage entry')
                seen.add(name)
                entry_stat = os.stat(name, dir_fd=fd, follow_symlinks=False)
                if path in children:
                    require(stat.S_ISDIR(entry_stat.st_mode), 'nonregular stage entry')
                    child = os.open(name, dir_flags, dir_fd=fd)
                    try:
                        require(_identity(os.fstat(child)) == _identity(entry_stat), 'stage entry changed')
                        walk(child, path)
                    finally:
                        os.close(child)
                else:
                    require(stat.S_ISREG(entry_stat.st_mode), 'nonregular stage entry')
                    require(entry_stat.st_nlink == 1, 'linked stage file')
                    private_entry(entry_stat, 0o600)
                    require(0 < entry_stat.st_size <= PAYLOAD_LIMIT,
                            'transaction payload byte limit: ' + path)
                    child = os.open(name, file_flags, dir_fd=fd)
                    try:
                        require(_identity(os.fstat(child)) == _identity(entry_stat), 'stage entry changed')
                        data = bytearray()
                        while len(data) <= PAYLOAD_LIMIT:
                            block = os.read(child, min(65536, PAYLOAD_LIMIT + 1 - len(data)))
                            if not block:
                                break
                            data.extend(block)
                        require(len(data) == entry_stat.st_size, 'stage file size changed')
                        require(_identity(os.fstat(child)) == _identity(entry_stat), 'stage entry changed')
                        actual[path] = bytes(data)
                    finally:
                        os.close(child)
                require(_identity(os.stat(name, dir_fd=fd, follow_symlinks=False))
                        == _identity(entry_stat), 'stage entry changed')
        require(seen == expected, 'payload scope mismatch')
        require(_identity(os.fstat(fd)) == _identity(before), 'stage directory changed')

    root_stat = root.lstat()
    fd = os.open(root, dir_flags)
    try:
        require(_identity(os.fstat(fd)) == _identity(root_stat), 'stage root changed')
        walk(fd, '')
        require(_identity(root.lstat()) == _identity(root_stat), 'stage root changed')
    finally:
        os.close(fd)
    return review_payload_capacity(actual, pins, reconciled=True)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    source = parser.add_mutually_exclusive_group(required=True)
    source.add_argument('--rebuild', type=Path)
    source.add_argument('--archive', type=Path)
    parser.add_argument('--stage', type=Path)
    args = parser.parse_args()
    if args.rebuild is not None:
        require(args.stage is None, 'rebuild evidence cannot authorize a stage')
        pins, capacity = inspect_rebuild(args.rebuild.resolve())
    else:
        pins, capacity = inspect_archive(args.archive.read_bytes())
    result = review_contract(pins)
    result['raw_payload_capacity'] = capacity
    result['stage_capacity'] = None if args.stage is None else inspect_stage(args.stage.absolute(), pins)
    # Report only scope and sizing, not a release artifact or host information.
    print(json.dumps({k: val for k, val in result.items() if k != 'rows'}, sort_keys=True))


if __name__ == '__main__':
    main()
