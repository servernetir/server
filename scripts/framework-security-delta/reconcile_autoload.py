"""Prepare private Composer map candidates; never install or alter an input file.

Only for the audited framework v13.43.0 -> v13.44.1 delta. A production
snapshot is an independent, private input; this is not a release operator.
"""
import argparse
import hashlib
import json
import os
from pathlib import Path
import re

NAMES = ('autoload_classmap.php', 'autoload_static.php')
ADDITIONS = {
    r'Illuminate\Foundation\Cloud\LineFormatter': 'vendor/laravel/framework/src/Illuminate/Foundation/Cloud/LineFormatter.php',
    r'Illuminate\Foundation\Http\Concerns\InteractsWithModels': 'vendor/laravel/framework/src/Illuminate/Foundation/Http/Concerns/InteractsWithModels.php',
}
OLD_FRAMEWORK_DIGEST = '9834e0f5ad84caeebc647251491aed677e1d71cdb2cdcc9f685d4818e2e27c6d'
NEW_FRAMEWORK_DIGEST = 'c8077c7abcfea9b7a712215bd6e31babca0460af7c8b29804c86c4e897883946'
# Composer-generated PHP uses single-quoted strings. Reject unknown syntax,
# duplicate keys, unusual paths or arbitrary statements inside the map.
ROW = re.compile(r"^([ ]+)'((?:[^'\\]|\\[\\'])+)' => (\$vendorDir|\$baseDir|__DIR__ \. '/\.\.(?:/\.\.)?') \. '((?:[^'\\]|\\[\\'])+)',\n$")


def require(ok, message):
    if not ok:
        raise ValueError(message)


def sha(data):
    return hashlib.sha256(data).hexdigest()


def unquote(value):
    return value.replace("\\'", "'").replace('\\\\', '\\')


def parse(data, name):
    require(name in NAMES, 'unknown map')
    source = data.decode('utf-8')
    require('\r' not in source, 'unexpected newline encoding')
    start = 'return array(\n' if name == NAMES[0] else '    public static $classMap = array (\n'
    end = ');\n' if name == NAMES[0] else '    );\n'
    require(source.count(start) == 1, 'classmap marker missing or ambiguous')
    prefix, rest = source.split(start, 1)
    require(end in rest, 'classmap closing marker missing')
    body, suffix = rest.split(end, 1)
    rows = {}
    for line in body.splitlines(keepends=True):
        match = ROW.fullmatch(line)
        require(match is not None, 'unrecognized Composer map row')
        indent, raw_class, origin, raw_path = match.groups()
        require(indent == ('    ' if name == NAMES[0] else '        '), 'unexpected row indentation')
        require(origin in (('$vendorDir', '$baseDir') if name == NAMES[0] else ("__DIR__ . '/..'", "__DIR__ . '/../..'")), 'unexpected map path origin')
        key, path = unquote(raw_class), unquote(raw_path)
        require(key not in rows and path.startswith('/') and all(p not in ('', '.', '..') for p in path[1:].split('/')), 'duplicate or noncanonical map row')
        vendor = origin in ('$vendorDir', "__DIR__ . '/..'")
        rows[key] = ('vendor' + path if vendor else path[1:], line)
    return prefix + start, rows, end + suffix


def semantic(rows):
    return {k: v[0] for k, v in rows.items()}


def framework(rows):
    return {k: v for k, v in semantic(rows).items() if v.startswith('vendor/laravel/framework/')}


def digest(mapping):
    return sha(json.dumps(mapping, sort_keys=True, ensure_ascii=False, separators=(',', ':')).encode())


def reconcile(live, candidate, expected_live_sha, expected_candidate_sha):
    require(set(live) == set(candidate) == set(expected_live_sha) == set(expected_candidate_sha) == set(NAMES), 'exact two-map scope required')
    result = {}
    old_maps, new_maps, candidate_maps = [], [], []
    for name in NAMES:
        require(sha(live[name]) == expected_live_sha[name], 'live snapshot hash mismatch')
        require(sha(candidate[name]) == expected_candidate_sha[name], 'candidate hash mismatch')
        head, old, tail = parse(live[name], name)
        _, new, _ = parse(candidate[name], name)
        f_old, f_new = framework(old), framework(new)
        require(digest(f_old) == OLD_FRAMEWORK_DIGEST and digest(f_new) == NEW_FRAMEWORK_DIGEST, 'framework mapping digest mismatch')
        require(not (set(ADDITIONS) & set(old)), 'new class already present in live map')
        require(f_new == (f_old | ADDITIONS), 'unexpected framework map delta')
        # Insert only the two exact candidate rows. Keep original row ordering,
        # the live static class name, prefixes, files and all non-framework data.
        merged = dict(old)
        merged.update({key: new[key] for key in ADDITIONS})
        output = (head + ''.join(v[1] for v in merged.values()) + tail).encode()
        h2, actual, t2 = parse(output, name)
        require(h2 == head and t2 == tail and semantic(actual) == (semantic(old) | ADDITIONS), 'reconciliation changed unrelated data')
        require(all(actual[k][1] == old[k][1] for k in old), 'original row bytes changed')
        result[name] = output
        old_maps.append(semantic(old))
        new_maps.append(semantic(actual))
        candidate_maps.append(semantic(new))
    require(candidate_maps[0] == candidate_maps[1], 'CI candidate maps disagree')
    require(old_maps[0] == old_maps[1], 'live static and ordinary maps disagree')
    require(new_maps[0] == new_maps[1], 'candidate static and ordinary maps disagree')
    return result


def write_private_maps(output, maps):
    require(set(maps) == set(NAMES), 'exact two-map scope required')
    output.mkdir(mode=0o700)
    for name in NAMES:
        fd = os.open(output / name, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
        with os.fdopen(fd, 'wb') as stream:
            stream.write(maps[name])


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--live-snapshot', type=Path, required=True)
    parser.add_argument('--candidate', type=Path, required=True, help='directory containing the two CI-generated maps')
    parser.add_argument('--expected-live', type=Path, required=True, help='JSON map basename to SHA256')
    parser.add_argument('--expected-candidate', type=Path, required=True, help='JSON map basename to SHA256')
    parser.add_argument('--output', type=Path, required=True, help='new private staging directory, never a live vendor path')
    args = parser.parse_args()
    require(not args.output.exists(), 'output must not already exist')
    out = reconcile({n: (args.live_snapshot / n).read_bytes() for n in NAMES}, {n: (args.candidate / n).read_bytes() for n in NAMES}, json.loads(args.expected_live.read_text()), json.loads(args.expected_candidate.read_text()))
    write_private_maps(args.output, out)
    print(json.dumps({'scope': 'private stage only; not installed', 'after_sha256': {n: sha(v) for n, v in out.items()}}))


if __name__ == '__main__':
    main()
