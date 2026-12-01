"""Revocable owner delegation for the trusted, same-account release operator.

This policy is provisioned by the authorized host operator, never by a capsule.
It is an operational trust boundary, not isolation from this Unix account's owner.
"""

import os
from pathlib import Path
import secrets
import stat
import time

from bundle import PROFILE_NAMES, canonical, parse, require, sha
from transaction import read_relative

POLICY = '.config/servernet/release/automation.json'
ENVIRONMENT = 'production:servernet.cloud'
MODE = 'owner_delegated'
SCHEMA = 'servernet-release-owner-delegation/v1'


def policy_directory(home, create=False):
    current = Path(home)
    for name in POLICY.split('/')[:-1]:
        current = current/name
        try:
            info = current.lstat()
        except FileNotFoundError:
            if not create:
                return None
            current.mkdir(mode=0o700)
            info = current.lstat()
        require(stat.S_ISDIR(info.st_mode) and not current.is_symlink()
                and info.st_uid == os.geteuid() and not info.st_mode & 0o022,
                'unsafe_delegation_directory')
    return current


def read_policy(home):
    if policy_directory(home) is None:
        return None
    found = read_relative(home, POLICY, 8192, missing=True)
    if found is None:
        return None
    raw, mode = found
    require(mode == 0o600, 'unsafe_delegation_mode')
    policy = parse(raw)
    require(isinstance(policy, dict) and set(policy) == {
        'schema', 'environment', 'enabled', 'policy_id', 'issued_at',
        'release_catalog', 'actions', 'authority'}, 'invalid_delegation_policy')
    require(raw == canonical(policy) and policy['schema'] == SCHEMA
            and policy['environment'] == ENVIRONMENT
            and type(policy['enabled']) is bool
            and isinstance(policy['policy_id'], str)
            and len(policy['policy_id']) == 32
            and all(c in '0123456789abcdef' for c in policy['policy_id'])
            and type(policy['issued_at']) is int and policy['issued_at'] > 0
            and policy['release_catalog'] == 'trusted_installed_profiles'
            and policy['actions'] == ['apply', 'rollback']
            and policy['authority'] == 'owner_standing_authorization',
            'invalid_delegation_policy')
    return policy


def configure(home, enabled):
    """Caller holds shared release locks and has explicit owner authorization."""
    require(type(enabled) is bool, 'invalid_delegation_setting')
    previous = read_policy(home)
    if previous is not None and previous['enabled'] is enabled:
        return previous
    parent = policy_directory(home, create=True)
    policy = {'schema': SCHEMA, 'environment': ENVIRONMENT, 'enabled': enabled,
              'policy_id': secrets.token_hex(16), 'issued_at': int(time.time()),
              'release_catalog': 'trusted_installed_profiles',
              'actions': ['apply', 'rollback'], 'authority': 'owner_standing_authorization'}
    temporary = parent/('automation-'+secrets.token_hex(12)+'.tmp')
    fd = os.open(temporary, os.O_CREAT | os.O_EXCL | os.O_WRONLY | os.O_NOFOLLOW, 0o600)
    try:
        with os.fdopen(fd, 'wb') as stream:
            stream.write(canonical(policy)); stream.flush(); os.fsync(stream.fileno())
        os.replace(temporary, Path(home)/POLICY)
        directory = os.open(parent, os.O_DIRECTORY | os.O_NOFOLLOW)
        try:
            os.fsync(directory)
        finally:
            os.close(directory)
    finally:
        if temporary.exists():
            temporary.unlink()
    require(read_policy(home) == policy, 'delegation_write_verification_failed')
    return policy


def authorization(home, release):
    require(isinstance(release, str) and release in PROFILE_NAMES, 'release_not_enrolled')
    policy = read_policy(home)
    if policy is None or not policy['enabled']:
        return None
    return {'mode': MODE, 'policy_id': policy['policy_id'],
            'policy_sha256': sha(canonical(policy))}


def verify(home, plan, action):
    require(action in ('apply', 'rollback'), 'invalid_delegated_action')
    current = authorization(home, plan['release'])
    require(current is not None, 'delegation_not_active')
    require(plan.get('authorization') == current, 'delegation_changed_prepare_again')
    require(plan.get('signer_sha256') is None, 'delegated_plan_cannot_claim_owner_signature')
    return current
