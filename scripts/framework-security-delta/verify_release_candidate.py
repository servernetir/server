"""Read-only validation of the fixed PR809 artifact and reconciled staging bytes.

This is not an installer or an enrolled operator profile. Never use raw CI
Composer maps as release payload. No source files, permissions or locks change.
"""
import argparse
import hashlib
import io
import json
from pathlib import Path, PurePosixPath
import stat
import tarfile
import zipfile

ZIP_SHA = 'c1bb076bf0be8818bf55471dadc1d2af0305f396611b3f36c0abfa72d83c6b69'
TAR_SHA = '4dc94e12ea68ea17326628b1ec429c5d6f036e6a2f229fc88503611faa726d96'
FRAMEWORK = 'vendor/laravel/framework/'
MANIFEST_SHA = 'a36194f33f674e2c91170a7b1fc46ee0cd0a4518adfb0c85121a0b6f1adf8d34'
MAPS = {
    'vendor/composer/autoload_classmap.php': ('8766eabf70169cc158484bb99a27a803ca519eb644d1d73a7b4a20936b6ef19d', 'e4cbdc39db5a1f23389c3ef9c2b23d8113d2c96b8374965c52734f162903a798'),
    'vendor/composer/autoload_static.php': ('81ae23693f97f63cd4bdf2876db907df00dd1c6da623c757089f88822a97ba88', '222f9de0f35174ea13079bfef805996eef832382359ac3033103ae6d14104116'),
}
INVENTORY_SHA = {'before-inventory.json': 'c622d3d34d697943e93c22de92d4cca012912ee7c14e6c4482324dae95855617',
                 'after-inventory.json': '79acb3b072efa0ee421065eab27dd21958890cc252ebb1ebaa98131e1cfdfb83'}
INVENTORY_CANONICAL_SHA = {'before-inventory.json': '68dcc03dd4c8044693bd20ac37db72425a876bb694dc05cea25c1f183ffb4226',
                           'after-inventory.json': '059cb64da11cb3d4ebd428365d2e8e397fae0853d2106c9525cf283982c10d12'}
DELTA_SHA = 'd41658495c64248f49b2fe8e38eeeb750bea7bf4a7d94e378a5feafcea304c32'
PINS_SHA = '38155b1c0db9c663feb6abdb58b21bf05ffd1b35f4f112e27abd682d3dd12ac5'
METADATA = {'composer.lock', 'vendor/composer/installed.json', 'vendor/composer/installed.php', *MAPS}
TREE = {'before': (1953, '0efcb66bb5764f5e2aec917792933ecfd518a67e6d7e8f29142a143c56999483'),
        'after': (1955, 'bf17916e4d955cfca604dd92517f690253060de872aea2ef287fd12ecc4f9165')}


def require(ok, message):
    if not ok:
        raise ValueError(message)


def sha(data):
    return hashlib.sha256(data).hexdigest()


def digest(mapping):
    return sha(json.dumps(mapping, sort_keys=True, separators=(',', ':')).encode())


def unique_object(pairs):
    result = {}
    for key, value in pairs:
        require(key not in result, 'duplicate JSON key')
        result[key] = value
    return result


def canonical(name):
    p = PurePosixPath(name)
    require(not p.is_absolute() and p.as_posix() == name and '\\' not in name
            and all(part not in ('', '.', '..') for part in p.parts), 'invalid path')
    return name


def read_regular(root, name):
    canonical(name)
    root = Path(root)
    require(root.is_absolute() and not root.is_symlink() and root.resolve() == root,
            'root must be an absolute real directory')
    p = root
    for part in PurePosixPath(name).parts:
        p = p / part
        mode = p.lstat().st_mode
        require(not stat.S_ISLNK(mode), 'symlink: ' + name)
    require(stat.S_ISREG(p.lstat().st_mode), 'nonregular file: ' + name)
    return p.read_bytes()


def inventory(root):
    root = Path(root)
    require(root.is_absolute() and root.is_dir() and root.resolve() == root, 'invalid root')
    out = {}
    for p in root.rglob('*'):
        mode = p.lstat().st_mode
        require(stat.S_ISDIR(mode) or stat.S_ISREG(mode), 'nonregular entry')
        if stat.S_ISREG(mode):
            out[p.relative_to(root).as_posix()] = sha(p.read_bytes())
    return out


def verify_tree(mapping, phase):
    count, expected = TREE[phase]
    require(len(mapping) == count and digest(mapping) == expected, phase + ' framework tree mismatch')


def verify_artifact(data):
    require(sha(data) == ZIP_SHA, 'ZIP hash mismatch')
    with zipfile.ZipFile(io.BytesIO(data)) as z:
        require(sorted(z.namelist()) == ['SHA256SUMS', 'framework-delta.tar.gz'], 'unexpected ZIP inventory')
        tar = z.read('framework-delta.tar.gz')
    require(sha(tar) == TAR_SHA, 'TAR hash mismatch')
    files, seen = {}, set()
    with tarfile.open(fileobj=io.BytesIO(tar), mode='r:gz') as t:
        for entry in t:
            name = canonical(entry.name)
            require(name not in seen, 'duplicate archive path')
            seen.add(name)
            require(entry.isdir() or entry.isfile(), 'nonregular archive member')
            if entry.isfile():
                files[name] = t.extractfile(entry).read()
    return verify_files(files, original=True)


def verify_rebuild(root):
    # Isolated new build only. The ZIP and its run ID may expire/change, but
    # every source/payload hash and all manifest fields except run ID must
    # match the reviewed bytes. This is not authorization for a new artifact.
    files = {name: read_regular(root, name) for name in inventory(root)}
    return verify_files(files, original=False)


def verify_files(files, *, original):
    files = dict(files)
    names = ('delta.json', 'before-inventory.json', 'after-inventory.json')
    if original:
        for name, expected in INVENTORY_SHA.items():
            require(sha(files[name]) == expected, 'original inventory byte hash mismatch: ' + name)
    for name, expected in INVENTORY_CANONICAL_SHA.items():
        require(digest(json.loads(files[name], object_pairs_hook=unique_object)) == expected,
                'canonical inventory hash mismatch: ' + name)
    d, before, after = [json.loads(files.pop(n), object_pairs_hook=unique_object) for n in names]
    run = d.pop('run_id')
    require(isinstance(run, str) and run.isascii() and run.isdigit(), 'invalid CI run ID')
    require(not original or run == '47377058744', 'wrong original artifact run')
    require(digest(d) == DELTA_SHA and d['production_install_authorized'] is False, 'delta manifest mismatch')
    require(d['before'] == 'v13.43.0' and d['after'] == 'v13.44.1', 'wrong package version')
    require(before['composer.json'] == after['composer.json'] == MANIFEST_SHA, 'manifest changed')
    require(len(before) == 7655 and len(after) == 7657, 'inventory count mismatch')
    for phase, entries in [('before', before), ('after', after)]:
        verify_tree({k: v for k, v in entries.items() if k.startswith(FRAMEWORK)}, phase)
    diff = {k for k in before.keys() | after.keys() if before.get(k) != after.get(k)}
    rows = d['changes']
    require(len(rows) == len(diff) == 50 and {r['path'] for r in rows} == diff, 'delta scope mismatch')
    require(sum(r['before_sha256'] is None for r in rows) == 2, 'new path count mismatch')
    require(set(files) == {'payload/' + k for k in diff}, 'payload inventory mismatch')
    for row in rows:
        k = canonical(row['path'])
        require(k in METADATA or k.startswith(FRAMEWORK), 'outside release scope')
        require(row['before_sha256'] == before.get(k) and row['after_sha256'] == after.get(k)
                and row['after_sha256'] is not None, 'inconsistent or deleted path')
        require(sha(files['payload/' + k]) == row['after_sha256'], 'payload hash mismatch')
    require(METADATA <= diff, 'missing metadata')
    # The only authorized *candidate* postimages for the two maps are the
    # previously reconciled hashes, not the synthetic bytes in the CI archive.
    pins = {r['path']: dict(zip(('before', 'after'), MAPS.get(r['path'],
            (r['before_sha256'], r['after_sha256'])))) for r in rows}
    require(digest(pins) == PINS_SHA, 'reconciled pins mismatch')
    return pins


def verify_stage(root, pins):
    actual = inventory(root)
    require(actual == {k: v['after'] for k, v in pins.items()}, 'reconciled stage inventory/hash mismatch')


def verify_live(root, pins, phase):
    root = Path(root)
    require(sha(read_regular(root, 'composer.json')) == MANIFEST_SHA, 'manifest mismatch')
    # Check every framework file, not just changed paths, and reject symlinks.
    fw = root / FRAMEWORK
    require(fw.resolve() == fw, 'framework path is not a real directory')
    verify_tree({FRAMEWORK + k: v for k, v in inventory(fw).items()}, phase)
    for name in METADATA:
        require(sha(read_regular(root, name)) == pins[name][phase], 'metadata mismatch: ' + name)
    return {'phase': phase, 'framework_files': TREE[phase][0], 'metadata_files': len(METADATA)}


def main():
    p = argparse.ArgumentParser(description=__doc__)
    source = p.add_mutually_exclusive_group(required=True)
    source.add_argument('--archive', type=Path)
    source.add_argument('--rebuild', type=Path, help='fresh isolated delta, exact payload equivalence only')
    p.add_argument('--stage', type=Path)
    p.add_argument('--live-root', type=Path)
    p.add_argument('--phase', choices=('before', 'after'), default='before')
    a = p.parse_args()
    if a.rebuild is not None:
        require(a.stage is None and a.live_root is None, 'rebuild evidence is not an installation candidate')
        pins = verify_rebuild(a.rebuild)
    else:
        pins = verify_artifact(a.archive.read_bytes())
    result = {'original_archive_verified': a.archive is not None, 'rebuild_payload_equivalent': a.rebuild is not None,
              'paths': len(pins), 'pin_digest': digest(pins),
              'stage_verified': False, 'live': None, 'production_install_authorized': False}
    if a.stage is not None:
        verify_stage(a.stage, pins)
        result['stage_verified'] = True
    if a.live_root is not None:
        result['live'] = verify_live(a.live_root, pins, a.phase)
    print(json.dumps(result, sort_keys=True))


if __name__ == '__main__':
    main()
