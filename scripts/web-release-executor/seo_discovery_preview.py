#!/usr/bin/env python3
"""Local owner-operated hash-only review of the fixed SEO packet.

This does not install or enroll any release, execute PHP, access secrets,
export source bytes, write runtime files, or confer an approval. It exists
only to establish exact candidate digests for independent production
overlays before an immutable manifest is enrolled and separately signed.
"""

import hashlib
import json
import os
from pathlib import Path
import pwd
import re
import sys

from seo_discovery_scope import (
    SEO_DISCOVERY_BASE_COMMIT,
    SEO_DISCOVERY_DEPENDENCY,
    SEO_DISCOVERY_OVERLAY_COUNTS,
    SEO_DISCOVERY_PATHS,
    SEO_DISCOVERY_PREVIEW_SHA256,
    SEO_DISCOVERY_RELEASE,
    SEO_DISCOVERY_SOURCE_COMMIT,
)
from transaction import LIMIT, ReleaseError, read_relative, shared_locks

HOME = Path('/home/servernetcloud')
HERE = Path(__file__).resolve().parent
SPEC_FILE = 'seo-discovery-preview.json'
MAX_SPEC = 32768
DIGEST = re.compile(r'[0-9a-f]{64}\Z')


def sha(data):
    return hashlib.sha256(data).hexdigest()


def require(condition, reason):
    if not condition:
        raise ReleaseError(reason)


def digest(value):
    return isinstance(value, str) and DIGEST.fullmatch(value) is not None


def unique_object(pairs):
    result = {}
    for key, value in pairs:
        require(key not in result, 'preview_duplicate_key')
        result[key] = value
    return result


def validate_spec(raw):
    # The spec is accepted only from the independently reviewed tooling,
    # never supplied by a caller or inferred from current production files.
    require(isinstance(raw, bytes) and 0 < len(raw) <= MAX_SPEC
            and sha(raw) == SEO_DISCOVERY_PREVIEW_SHA256, 'preview_spec_digest_mismatch')
    try:
        spec = json.loads(raw, object_pairs_hook=unique_object)
    except (ValueError, UnicodeError, RecursionError) as exc:
        raise ReleaseError('invalid_preview_spec') from exc
    require(isinstance(spec, dict)
            and set(spec) == {'schema', 'release', 'git_base_commit', 'git_source_commit',
                              'deployment_authorized', 'files', 'dependency'}
            and spec['schema'] == 'servernet-seo-discovery-preview/v1'
            and spec['release'] == SEO_DISCOVERY_RELEASE
            and spec['git_base_commit'] == SEO_DISCOVERY_BASE_COMMIT
            and spec['git_source_commit'] == SEO_DISCOVERY_SOURCE_COMMIT
            and spec['deployment_authorized'] is False, 'invalid_preview_identity')
    require(spec['dependency'] == {'destination': SEO_DISCOVERY_DEPENDENCY[0],
                                   'allowed_sha256': list(SEO_DISCOVERY_DEPENDENCY[1])},
            'invalid_preview_dependency')
    rows = spec['files']
    require(isinstance(rows, list) and len(rows) == len(SEO_DISCOVERY_PATHS), 'invalid_preview_scope')
    for row, (source, destination, operation) in zip(rows, SEO_DISCOVERY_PATHS, strict=True):
        require(isinstance(row, dict)
                and set(row) == {'source', 'destination', 'operation', 'before', 'git_sha256',
                                 'expected_after', 'edits'}
                and (row['source'], row['destination'], row['operation']) == (source, destination, operation)
                and digest(row['before']) and digest(row['git_sha256'])
                and row['before'] != row['git_sha256'], 'invalid_preview_scope')
        after = row['expected_after']
        if operation == 'replace':
            require(after == row['git_sha256'] and row['edits'] == [], 'invalid_preview_replacement')
            continue
        require(after is None if source.endswith('/SiteController.php')
                else digest(after) and after != row['before'], 'invalid_preview_overlay_result')
        require(isinstance(row['edits'], list)
                and len(row['edits']) == SEO_DISCOVERY_OVERLAY_COUNTS[source], 'invalid_preview_overlay_count')
        for edit in row['edits']:
            require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                    and isinstance(edit['old'], str) and edit['old']
                    and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                    and type(edit['count']) is int and edit['count'] == 1, 'invalid_preview_edit')
    # These two independently served copies must have the same exact bytes
    # before and after. Only their fixed destinations differ.
    require(all(rows[-2][field] == rows[-1][field]
                for field in ('before', 'git_sha256', 'expected_after')), 'inconsistent_robots_pins')
    return spec


def reconcile(before, edits):
    """Compute bytes in memory; require unique, reversible literal anchors."""
    candidate = before
    for edit in edits:
        old, new = edit['old'].encode(), edit['new'].encode()
        require(old and new and old != new and candidate.count(old) == edit['count'] == 1,
                'preview_overlay_anchor_mismatch')
        candidate = candidate.replace(old, new, 1)
        require(len(candidate) <= LIMIT, 'preview_candidate_too_large')
    restored = candidate
    for edit in reversed(edits):
        old, new = edit['old'].encode(), edit['new'].encode()
        require(restored.count(new) == 1, 'preview_reverse_anchor_mismatch')
        restored = restored.replace(new, old, 1)
    require(restored == before, 'preview_reverse_proof_failed')
    return candidate


def prove_row(row, before):
    require(sha(before) == row['before'], 'preview_live_drift:'+row['destination'])
    after = (sha(reconcile(before, row['edits'])) if row['operation'] == 'overlay'
             else row['git_sha256'])
    require(after != row['before'] and (row['expected_after'] is None or after == row['expected_after']),
            'preview_result_mismatch:'+row['destination'])
    return {key: row[key] for key in ('source', 'destination', 'operation', 'before')} | {'after': after}


def preview(home, raw):
    spec = validate_spec(raw)
    results = []
    # Existing lock protocol is the same as the operator. No candidate file
    # or private production backup is made; all content stays in memory.
    with shared_locks(home):
        dependency, allowed_hashes = SEO_DISCOVERY_DEPENDENCY
        dep_hash = sha(read_relative(home, dependency)[0])
        require(dep_hash in allowed_hashes, 'preview_market_dependency_drift')
        for row, (_, destination, _) in zip(spec['files'], SEO_DISCOVERY_PATHS, strict=True):
            results.append(prove_row(row, read_relative(home, destination)[0]))
    return {'schema': 'servernet-seo-discovery-preview-receipt/v1',
            'status': 'read_only_preview_verified',
            'release': SEO_DISCOVERY_RELEASE, 'git_base_commit': SEO_DISCOVERY_BASE_COMMIT,
            'git_source_commit': SEO_DISCOVERY_SOURCE_COMMIT, 'spec_sha256': sha(raw),
            'market_dependency_sha256': dep_hash, 'runtime_source_writes': 0,
            'deployment_authorized': False, 'files': results}


def main():
    require(len(sys.argv) == 1, 'preview_takes_no_arguments')
    require(os.geteuid() != 0 and pwd.getpwuid(os.geteuid()).pw_name == 'servernetcloud'
            and Path.home() == HOME and HOME.resolve() == HOME, 'unexpected_preview_account')
    raw = read_relative(HERE, SPEC_FILE, MAX_SPEC)[0]
    print(json.dumps(preview(HOME, raw), ensure_ascii=True, sort_keys=True))


if __name__ == '__main__':
    try:
        main()
    except (ReleaseError, OSError, ValueError, KeyError) as exc:
        reason = str(exc) if isinstance(exc, ReleaseError) else type(exc).__name__
        print(json.dumps({'status': 'stopped', 'reason': reason, 'runtime_source_writes': 0}))
        raise SystemExit(2)
