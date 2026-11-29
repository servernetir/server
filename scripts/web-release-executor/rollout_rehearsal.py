#!/usr/bin/env python3
"""Data-only rehearsal of the full ServerNet ticket notification rollout.

This module has no host, network, database, credential or deployment adapter.
It does not consume live receipts. Simulated outcomes cannot authorize an action.
"""

import argparse
import json
from dataclasses import dataclass

from bundle import BROWSER_PUSH_SOURCE_A, BROWSER_PUSH_SOURCE_B, canonical, profile, require, sha


GIT_SOURCE = 'a357ea78290620ba311a202908f9ca97c11020fc'
PREREQUISITE_INPUTS = (
    ('website/composer.json', 'dd38bc9d752ed4f905dfbe5e56baac3ff7df25c38dc9afe97cac46690a90e2fa'),
    ('website/composer.lock', '552ca38059e06789182ed48282641949252509eab9cf825b93f702b1a615d085'),
    ('website/database/migrations/2026_11_29_173000_create_browser_push_tables.php',
     'cb17fbc9addb4529f22975278ccde693f7807aea88187639297be8b00a344aa9'),
)


@dataclass(frozen=True)
class Step:
    id: str
    authority: str
    effect: str
    acceptance: tuple[str, ...]


# Ordered intentionally. Neither the caller nor a capsule supplies actions,
# executable commands, configuration values, paths, or an approval identity.
BROWSER_PUSH_STEPS = (
    Step('review_release', 'read_only', 'none',
         ('reviewed_develop_sha', 'passing_ci_on_candidate', 'immutable_artifact_and_pinned_manifests')),
    Step('check_live_preimages', 'read_only', 'none',
         ('all_43_preimages_match', 'overlay_anchors_unique_and_reversible', 'both_push_flags_off')),
    Step('verify_backups', 'approved_host_operator', 'private_backup_only',
         ('private_file_backup_with_digests', 'database_backup_verified_with_restore_rehearsal')),
    Step('prepare_source_a', 'approved_host_operator', 'private_release_state_only',
         ('prepare_revalidated_paths_under_shared_lock', '31_inert_additions_and_no_overwrite')),
    Step('apply_source_a', 'owner_signed_source_attempt', 'source_files',
         ('same_attempt_ed25519_signature', 'verified_source_a_hashes', 'both_push_flags_off')),
    Step('install_locked_vendor', 'separate_vendor_approval', 'locked_vendor_and_composer_metadata',
         ('same_lock_artifact_hash_and_platform', 'reversible_vendor_switch', 'both_push_flags_off')),
    Step('apply_additive_schema', 'separate_database_approval', 'one_pinned_additive_migration',
         ('single_migration_only', 'verified_backup_still_valid', 'both_new_tables_verified')),
    Step('prepare_source_b', 'approved_host_operator', 'private_release_state_only',
         ('source_a_vendor_schema_verified', 'both_flags_off', 'preimages_and_lint_rechecked_under_shared_lock')),
    Step('apply_source_b', 'owner_signed_source_attempt', 'source_files',
         ('independent_same_attempt_ed25519_signature', 'verified_source_b_hashes', 'both_push_flags_off')),
    Step('configure_private_pilot', 'separate_activation_approval', 'host_private_settings',
         ('vapid_secret_confined_to_host', 'approved_test_account_only', 'public_flag_off')),
    Step('verify_private_pilot', 'approved_test_account_and_device', 'pilot_only_test_data',
         ('reply_committed_and_received_with_tab_closed', 'click_opens_correct_owned_ticket',
          'internal_note_does_not_notify', 'no_duplicate_delivery', 'ticket_email_sms_regression_checked')),
    Step('enable_public', 'separate_public_rollout_approval', 'single_public_flag',
         ('verified_real_pilot_receipt', 'kill_switch_and_fallback_channels_ready')),
    Step('verify_public', 'read_only', 'none',
         ('main_and_console_web_health', 'reply_queue_progress_and_error_budget')),
)


def proposal():
    pins = [profile(release) for release in (BROWSER_PUSH_SOURCE_A, BROWSER_PUSH_SOURCE_B)]
    require(all(p['git_source_commit'] == GIT_SOURCE for p in pins), 'unexpected_rollout_source')
    require(tuple(len(p['git_blobs']) for p in pins) == (31, 9), 'unexpected_source_scope')
    return {
        'schema': 'servernet-release-rehearsal/v1',
        'release': 'browser-push-full-rollout-20261129',
        'repository': 'servernetir/server',
        'target_for_review': 'production:servernet.cloud',
        'git_source_commit': GIT_SOURCE,
        'run_mode': 'offline_rehearsal_only',
        'production_writes_authorized': False,
        'source_pins': [
            {k: p[k] for k in ('release', 'manifest_commit', 'manifest_sha256', 'overlay_sha256')}
            | {'file_count': len(p['git_blobs'])}
            for p in pins
        ],
        'prerequisite_inputs': [{'path': path, 'sha256': digest} for path, digest in PREREQUISITE_INPUTS],
        'steps': [
            {'id': s.id, 'after': BROWSER_PUSH_STEPS[i-1].id if i else None,
             'required_authority': s.authority, 'planned_effect': s.effect,
             'acceptance': list(s.acceptance)}
            for i, s in enumerate(BROWSER_PUSH_STEPS)
        ],
        'fault_policy': {
            'unknown': 'stop_and_reconcile_effect_before_any_retry',
            'failed': 'stop_and_review_or_revert_under_separate_authority',
            'after_pilot': 'request_scoped_disable_if_effective_activation_or_health_is_uncertain',
            'rollback_source': 'separate_signed_attempt_preserving_newer_changes',
            'rollback_schema': 'no_automatic_down_migration_or_data_restore',
        },
    }


def rehearse(simulated_events=()):
    """Teach dependency and stopping behavior with synthetic, ordered outcomes."""
    plan = proposal()
    digest = sha(canonical(plan))
    require(isinstance(simulated_events, (tuple, list))
            and len(simulated_events) <= len(BROWSER_PUSH_STEPS), 'unexpected_simulation_events')
    result = {'mode': 'simulation', 'plan_sha256': digest, 'production_writes_authorized': False,
              'production_work_performed': False, 'completed_in_simulation': [], 'next_step': None}
    for i, event in enumerate(simulated_events):
        expected = BROWSER_PUSH_STEPS[i].id
        require(isinstance(event, dict) and set(event) == {'step', 'illustrative_outcome', 'plan_sha256'}
                and event['step'] == expected and event['plan_sha256'] == digest, 'simulation_event_mismatch')
        outcome = event['illustrative_outcome']
        require(outcome in ('verified', 'failed', 'unknown'), 'unexpected_simulation_outcome')
        if outcome != 'verified':
            require(i+1 == len(simulated_events), 'simulation_continues_after_stop')
            return result | {'state': 'stopped_in_simulation', 'stopped_at': expected,
                             'handling': plan['fault_policy'][outcome]}
        result['completed_in_simulation'].append(expected)
    count = len(simulated_events)
    if count == len(BROWSER_PUSH_STEPS):
        return result | {'state': 'sequence_completed_in_simulation'}
    return result | {'state': 'awaiting_simulated_step', 'next_step': plan['steps'][count]}


if __name__ == '__main__':
    # No command dispatch, credentials, live inputs, application boot or connection.
    argparse.ArgumentParser(description=__doc__).parse_args()
    print(json.dumps({'proposal': proposal(), 'rehearsal': rehearse()}, indent=2))
