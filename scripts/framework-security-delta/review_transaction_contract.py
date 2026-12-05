"""Offline exact vendor transaction contract. Never grants install authority.

The reviewed pin digest is immutable. This is intentionally not an installed
operator profile: it does not change ordinary path limits or perform writes.
"""
import argparse
import json
import re
from pathlib import Path

import verify_release_candidate as v

RELEASE = 'framework-security-delta-20261204'
PIN_DIGEST = '38155b1c0db9c663feb6abdb58b21bf05ffd1b35f4f112e27abd682d3dd12ac5'
JOURNAL_LIMIT = 32768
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


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--rebuild', required=True, type=Path)
    args = parser.parse_args()
    result = review_contract(v.verify_rebuild(args.rebuild.resolve()))
    # Report only scope and sizing, not a release artifact or host information.
    print(json.dumps({k: val for k, val in result.items() if k != 'rows'}, sort_keys=True))


if __name__ == '__main__':
    main()
