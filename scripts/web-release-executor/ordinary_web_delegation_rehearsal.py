"""Offline design test for recurring, independently authorized web publication.

All snapshots in this module are synthetic, including the grant, admission and
lock/backup evidence. There is deliberately no production adapter, signature
creation, command dispatch, credential handling, file write or approval
conversion. A favorable result never authorizes the existing owner executor.
"""

from dataclasses import dataclass
from hashlib import sha256
import json
import re

from seo_discovery_scope import SEO_DISCOVERY_PATHS


REPOSITORY = 'servernetir/server'
ENVIRONMENT = 'production:servernet.cloud'
POLICY_CLASS = 'servernet-ordinary-public-web-source/v1'
MAX_LEASE_SECONDS = 30 * 24 * 60 * 60
MAX_SNAPSHOT_AGE = 60
MAX_ADMISSION_AGE = 24 * 60 * 60
HASH = re.compile(r'[0-9a-f]{64}\Z')
COMMIT = re.compile(r'[0-9a-f]{40}\Z')
ATTEMPT = re.compile(r'[0-9a-f]{32}\Z')
IDENTIFIER = re.compile(r'[a-z0-9][a-z0-9-]{2,89}\Z')


class RehearsalStop(ValueError):
    """Bounded failure reason, never a filesystem or system error."""


def require(condition, reason):
    if not condition:
        raise RehearsalStop(reason)


def matches(value, pattern):
    return type(value) is str and pattern.fullmatch(value) is not None


def canonical(value):
    return json.dumps(value, ensure_ascii=False, separators=(',', ':'), allow_nan=False).encode() + b'\n'


def digest(value):
    return sha256(canonical(value)).hexdigest()


def policy_document():
    """Proposed stable scope, not an issued grant."""
    return {
        'schema': POLICY_CLASS,
        'repository': REPOSITORY,
        'environment': ENVIRONMENT,
        'intent': 'install_reviewed_source_only',
        'destinations': [
            {'source': source, 'destination': destination, 'operation': operation}
            for source, destination, operation in SEO_DISCOVERY_PATHS
        ],
        'max_lease_seconds': MAX_LEASE_SECONDS,
        'independent_admission_per_release': True,
        'production_writes_authorized': False,
    }


@dataclass(frozen=True)
class FileRow:
    source: str
    destination: str
    operation: str
    before: str
    after: str

    def data(self):
        return {key: getattr(self, key) for key in ('source', 'destination', 'operation', 'before', 'after')}


@dataclass(frozen=True)
class GrantSnapshot:
    """Synthetic stand-in for the independent, revocable host registry."""
    grant_id: str
    runner_id: str
    policy_sha256: str
    not_before: int
    expires_at: int
    checked_at: int
    owner_grant_verified: bool
    active: bool


@dataclass(frozen=True)
class AdmissionSnapshot:
    """Synthetic independently reviewed, immutable release admission."""
    release: str
    repository: str
    environment: str
    git_source_commit: str
    manifest_sha256: str
    artifact_sha256: str
    rows: tuple[FileRow, ...]
    admitted_at: int
    source_reviewed: bool
    source_in_reviewed_develop: bool
    ci_verified: bool
    artifact_verified: bool
    sequential_compatibility_verified: bool


@dataclass(frozen=True)
class PreparedSnapshot:
    """Synthetic locked preflight and unclaimed attempt from the host ledger."""
    attempt_id: str
    plan_sha256: str
    checked_at: int
    state: str
    observed_preimages: tuple[tuple[str, str], ...]
    lock_held: bool
    backup_verified: bool
    lint_verified: bool
    runtime_review_verified: bool
    activation_plan_verified: bool


def manifest_for(admission):
    return {'schema': 'servernet-web-release/v1', 'release': admission.release,
            'git_source_commit': admission.git_source_commit, 'deployment_authorized': False,
            'files': [row.data() for row in admission.rows]}


def request_for(admission, attempt):
    # Data-only identifiers. No path, command, URL, credential or grant is
    # accepted from the requester.
    return {'repository': admission.repository, 'environment': admission.environment,
            'release': admission.release, 'git_source_commit': admission.git_source_commit,
            'manifest_sha256': admission.manifest_sha256, 'artifact_sha256': admission.artifact_sha256,
            'attempt_id': attempt, 'intent': 'install_reviewed_source_only'}


def plan_digest(grant, admission, attempt):
    return digest({'schema': 'servernet-ordinary-web-rehearsal-plan/v1',
                   'grant_id': grant.grant_id, 'runner_id': grant.runner_id,
                   'policy_sha256': grant.policy_sha256, 'request': request_for(admission, attempt)})


def validate_scope(rows):
    require(type(rows) is tuple and 0 < len(rows) <= len(SEO_DISCOVERY_PATHS), 'unexpected_scope_size')
    selected = []
    for row in rows:
        require(type(row) is FileRow and matches(row.before, HASH) and matches(row.after, HASH)
                and row.before != row.after, 'invalid_file_identity')
        key = (row.source, row.destination, row.operation)
        require(key in SEO_DISCOVERY_PATHS, 'destination_or_operation_not_delegated')
        selected.append(SEO_DISCOVERY_PATHS.index(key))
    require(selected == sorted(set(selected)), 'duplicate_or_reordered_destination')
    # The two independent document-root copies always travel together.
    robots = [row for row in rows if row.source == 'website/public/robots.txt']
    if robots:
        require(len(robots) == 2 and robots[0].before == robots[1].before
                and robots[0].after == robots[1].after, 'robots_copies_must_remain_identical')


def assess(request, *, grant, admission, prepared, now):
    """Synthetic decision only; never installs or issues an approval."""
    require(type(grant) is GrantSnapshot and type(admission) is AdmissionSnapshot
            and type(prepared) is PreparedSnapshot, 'missing_independent_registry_state')
    require(type(now) is int and now > 0, 'invalid_clock')
    require(matches(grant.grant_id, IDENTIFIER) and matches(grant.runner_id, IDENTIFIER)
            and grant.policy_sha256 == digest(policy_document()), 'grant_identity_mismatch')
    require(grant.owner_grant_verified is True and grant.active is True
            and type(grant.not_before) is int and type(grant.expires_at) is int
            and 0 < grant.not_before <= now < grant.expires_at <= grant.not_before + MAX_LEASE_SECONDS,
            'grant_absent_revoked_or_expired')
    require(type(grant.checked_at) is int and 0 <= now - grant.checked_at <= MAX_SNAPSHOT_AGE,
            'stale_grant_registry')
    require(admission.repository == REPOSITORY and admission.environment == ENVIRONMENT
            and matches(admission.release, IDENTIFIER) and matches(admission.git_source_commit, COMMIT)
            and matches(admission.manifest_sha256, HASH) and matches(admission.artifact_sha256, HASH),
            'admission_identity_mismatch')
    require(type(admission.admitted_at) is int and 0 <= now - admission.admitted_at <= MAX_ADMISSION_AGE
            and all(flag is True for flag in (admission.source_reviewed, admission.source_in_reviewed_develop,
                                             admission.ci_verified, admission.artifact_verified,
                                             admission.sequential_compatibility_verified)),
            'missing_independent_release_review')
    validate_scope(admission.rows)
    require(admission.manifest_sha256 == digest(manifest_for(admission)), 'manifest_identity_mismatch')
    require(type(prepared.attempt_id) is str and matches(prepared.attempt_id, ATTEMPT)
            and type(request) is dict and request == request_for(admission, prepared.attempt_id),
            'request_identity_mismatch')
    require(prepared.state == 'prepared_unclaimed'
            and prepared.plan_sha256 == plan_digest(grant, admission, prepared.attempt_id),
            'attempt_unavailable_or_already_claimed')
    require(type(prepared.checked_at) is int and 0 <= now - prepared.checked_at <= MAX_SNAPSHOT_AGE
            and all(flag is True for flag in (prepared.lock_held, prepared.backup_verified, prepared.lint_verified,
                                             prepared.runtime_review_verified, prepared.activation_plan_verified)),
            'missing_locked_preflight')
    require(prepared.observed_preimages == tuple((row.destination, row.before) for row in admission.rows),
            'live_preimage_drift')
    return {'outcome': 'eligible_in_offline_rehearsal',
            'production_writes_authorized': False, 'production_work_performed': False,
            'grant_id': grant.grant_id, 'release': admission.release,
            'attempt_id': prepared.attempt_id, 'plan_sha256': prepared.plan_sha256,
            'next_production_requirement': 'independently_provisioned_runner_and_atomic_claim'}
