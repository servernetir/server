"""Validate one-time release delegation in an offline rehearsal, never execute it.

The two snapshots model independently obtained host state. Passing caller JSON as
those snapshots would break the trust model. No plugin or production adapter is
attached, and success does not substitute for existing installation approvals.
"""

from dataclasses import dataclass
from pathlib import Path
import re
import subprocess
import tempfile

from bundle import canonical, parse, require, sha
from rollout_rehearsal import BROWSER_PUSH_STEPS, proposal
from transaction import ReleaseError


SCHEMA = 'servernet-release-delegation/v1'
ACTIONS = tuple(step.id for step in BROWSER_PUSH_STEPS)
MAX_POLICY_BYTES = 16_384
MAX_POLICY_TTL = 30 * 24 * 60 * 60
MAX_CONTROL_AGE = 60
ED25519_PEM = rb'-----BEGIN PUBLIC KEY-----\nMCowBQYDK2VwAyEA[A-Za-z0-9+/]{43}=\n-----END PUBLIC KEY-----\n'


@dataclass(frozen=True)
class ControlSnapshot:
    """From the independent operator's current registry; None means revoked."""

    runner_id: str
    policy_sha256: str | None
    signer_public_pem: bytes
    checked_at: int


@dataclass(frozen=True)
class ProgressSnapshot:
    """From the operator's reconciled attempt ledger, not the release request."""

    attempt_id: str
    plan_sha256: str
    status: str
    completed_actions: tuple[str, ...]


def subject():
    plan = proposal()
    return {'repository': plan['repository'], 'environment': plan['target_for_review'],
            'release': plan['release'], 'git_source_commit': plan['git_source_commit'],
            'plan_sha256': sha(canonical(plan))}


def verify_ed25519(content, signature, public_pem):
    require(type(signature) is bytes and len(signature) == 64, 'invalid_delegation_signature')
    require(type(public_pem) is bytes and re.fullmatch(ED25519_PEM, public_pem), 'invalid_delegation_signer')
    try:
        with tempfile.TemporaryDirectory(prefix='release-delegation-check-') as temporary:
            root = Path(temporary)
            (root/'policy.json').write_bytes(content)
            (root/'policy.sig').write_bytes(signature)
            (root/'signer.pem').write_bytes(public_pem)
            result = subprocess.run(
                ['/usr/bin/openssl', 'pkeyutl', '-verify', '-pubin', '-rawin', '-inkey', str(root/'signer.pem'),
                 '-in', str(root/'policy.json'), '-sigfile', str(root/'policy.sig')],
                stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                env={'LC_ALL': 'C', 'PATH': '/usr/bin:/bin'}, timeout=5, check=False,
            )
    except (OSError, subprocess.TimeoutExpired) as error:
        raise ReleaseError('delegation_verifier_unavailable') from error
    require(result.returncode == 0, 'invalid_delegation_signature')


def assess(policy_bytes, signature, *, request, control, progress, now):
    """Fail closed and return rehearsal evidence only, even for an eligible step."""
    require(type(control) is ControlSnapshot and type(progress) is ProgressSnapshot, 'missing_independent_state')
    require(type(now) is int and type(control.checked_at) is int
            and 0 < control.checked_at <= now <= control.checked_at + MAX_CONTROL_AGE, 'invalid_control_freshness')
    require(type(control.runner_id) is str and re.fullmatch(r'[a-z][a-z0-9-]{2,47}', control.runner_id),
            'invalid_release_runner')
    require(type(policy_bytes) is bytes and 0 < len(policy_bytes) <= MAX_POLICY_BYTES, 'invalid_policy_size')
    digest = sha(policy_bytes)
    require(control.policy_sha256 == digest, 'policy_inactive_or_revoked')

    policy = parse(policy_bytes)
    target = subject()
    require(isinstance(policy, dict) and set(policy) == {
        'schema', 'subject', 'runner_id', 'not_before', 'expires_at', 'allowed_actions',
    }, 'invalid_policy_fields')
    require(policy['schema'] == SCHEMA and policy['subject'] == target and policy['runner_id'] == control.runner_id,
            'delegation_identity_mismatch')
    start, end = policy['not_before'], policy['expires_at']
    require(type(start) is int and type(end) is int and 0 < start <= now < end <= start + MAX_POLICY_TTL,
            'delegation_outside_window')
    allowed = policy['allowed_actions']
    require(isinstance(allowed, list) and 0 < len(allowed) <= len(ACTIONS)
            and allowed == [action for action in ACTIONS if action in allowed], 'invalid_delegated_actions')
    require(policy_bytes == canonical(policy), 'noncanonical_delegation')
    verify_ed25519(policy_bytes, signature, control.signer_public_pem)

    require(isinstance(request, dict) and set(request) == {'subject', 'action', 'attempt_id'}
            and request['subject'] == target, 'invalid_delegation_request')
    action, attempt = request['action'], request['attempt_id']
    require(type(action) is str and action in allowed, 'stage_not_delegated')
    require(type(attempt) is str and re.fullmatch(r'[0-9a-f]{32}', attempt)
            and progress.attempt_id == attempt and progress.plan_sha256 == target['plan_sha256']
            and progress.status == 'active', 'release_attempt_not_eligible')
    require(type(progress.completed_actions) is tuple and progress.completed_actions == ACTIONS[:ACTIONS.index(action)],
            'stage_must_follow_verified_predecessors')
    return {'outcome': 'eligible_in_rehearsal', 'production_writes_authorized': False,
            'step': action, 'attempt_id': attempt, 'policy_sha256': digest, 'subject': target}
