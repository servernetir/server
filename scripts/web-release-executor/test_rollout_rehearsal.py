import json
import subprocess
import sys
import unittest

from assemble import git, integration_blob
from bundle import HERE, MAX_BLOB, canonical, sha
from rollout_rehearsal import GIT_SOURCE, PREREQUISITE_INPUTS, proposal, rehearse
from transaction import ReleaseError


class RolloutRehearsalTest(unittest.TestCase):
    def setUp(self):
        self.plan = proposal()
        self.steps = [s['id'] for s in self.plan['steps']]
        self.digest = sha(canonical(self.plan))

    def event(self, step, outcome='verified'):
        return {'step': step, 'illustrative_outcome': outcome, 'plan_sha256': self.digest}

    def assert_rehearsal_only(self, report):
        self.assertIs(report['production_work_performed'], False)
        self.assertIs(report['production_writes_authorized'], False)
        self.assertEqual(report['mode'], 'simulation')

    def test_all_43_inputs_and_prerequisites_are_covered_without_granting_authority(self):
        self.assertFalse(self.plan['production_writes_authorized'])
        self.assertEqual([31, 9], [p['file_count'] for p in self.plan['source_pins']])
        self.assertEqual(3, len(self.plan['prerequisite_inputs']))
        self.assertEqual(13, len(set(self.steps)))
        self.assertEqual([None, *self.steps[:-1]], [s['after'] for s in self.plan['steps']])
        self.assertEqual(self.digest, sha(canonical(proposal())))
        initial = rehearse()
        self.assert_rehearsal_only(initial)
        self.assertEqual('review_release', initial['next_step']['id'])

    def test_source_vendor_schema_and_activation_keep_separate_prerequisites(self):
        steps = {s['id']: s for s in self.plan['steps']}
        self.assertEqual('owner_signed_source_attempt', steps['apply_source_a']['required_authority'])
        self.assertEqual('owner_signed_source_attempt', steps['apply_source_b']['required_authority'])
        self.assertEqual('separate_vendor_approval', steps['install_locked_vendor']['required_authority'])
        self.assertEqual('separate_database_approval', steps['apply_additive_schema']['required_authority'])
        self.assertEqual('apply_additive_schema', steps['prepare_source_b']['after'])
        self.assertEqual('verify_private_pilot', steps['enable_public']['after'])
        self.assertEqual('separate_public_rollout_approval', steps['enable_public']['required_authority'])
        self.assertIn('public_flag_off', steps['configure_private_pilot']['acceptance'])
        self.assertIn('reply_committed_and_received_with_tab_closed', steps['verify_private_pilot']['acceptance'])
        self.assertEqual('no_automatic_down_migration_or_data_restore', self.plan['fault_policy']['rollback_schema'])

    def test_each_reviewed_prefix_has_exactly_the_expected_next_step(self):
        for i, next_step in enumerate(self.steps):
            with self.subTest(next_step=next_step):
                r = rehearse([self.event(s) for s in self.steps[:i]])
                self.assert_rehearsal_only(r)
                self.assertEqual(next_step, r['next_step']['id'])
                self.assertEqual(self.steps[:i], r['completed_in_simulation'])

    def test_unknown_or_failed_at_any_stage_stops_without_retry_or_promotion(self):
        for i, step in enumerate(self.steps):
            for outcome in ('unknown', 'failed'):
                with self.subTest(step=step, outcome=outcome):
                    prefix = [self.event(s) for s in self.steps[:i]]
                    stopped = rehearse([*prefix, self.event(step, outcome)])
                    self.assert_rehearsal_only(stopped)
                    self.assertEqual('stopped_in_simulation', stopped['state'])
                    self.assertEqual(self.steps[:i], stopped['completed_in_simulation'])
                    self.assertEqual(step, stopped['stopped_at'])
                    self.assertIsNone(stopped['next_step'])
                    self.assertEqual(self.plan['fault_policy'][outcome], stopped['handling'])
                    if i+1 < len(self.steps):
                        with self.assertRaisesRegex(ReleaseError, 'simulation_continues_after_stop'):
                            rehearse([*prefix, self.event(step, outcome), self.event(self.steps[i+1])])

    def test_skipped_duplicate_stale_and_authority_claiming_records_are_refused(self):
        first = self.event(self.steps[0])
        invalid_sequences = (
            [self.event('enable_public')],
            [first, first],
            [first | {'plan_sha256': '0'*64}],
            [first | {'approval': 'anything'}],
            [first | {'illustrative_outcome': 'installed'}],
        )
        for sequence in invalid_sequences:
            with self.subTest(sequence=sequence):
                with self.assertRaises(ReleaseError):
                    rehearse(sequence)

    def test_synthetic_success_is_not_production_readiness_or_permission(self):
        report = rehearse([self.event(s) for s in self.steps])
        self.assert_rehearsal_only(report)
        self.assertEqual(self.steps, report['completed_in_simulation'])
        self.assertEqual('sequence_completed_in_simulation', report['state'])
        self.assertIsNone(report['next_step'])

    def test_cli_only_outputs_a_preview_and_rejects_action_arguments(self):
        cmd = [sys.executable, '-B', str(HERE/'rollout_rehearsal.py')]
        ok = subprocess.run(cmd, capture_output=True, text=True, check=True, timeout=5)
        self.assert_rehearsal_only(json.loads(ok.stdout)['rehearsal'])
        invalid = subprocess.run([*cmd, 'apply'], capture_output=True, text=True, timeout=5)
        self.assertNotEqual(0, invalid.returncode)
        self.assertEqual('', invalid.stdout)


class RolloutPrerequisiteGitTest(unittest.TestCase):
    def test_vendor_and_exact_additive_migration_inputs_match_reviewed_git_bytes(self):
        repo = HERE.parents[1]
        git(repo, 'merge-base', '--is-ancestor', GIT_SOURCE, 'refs/remotes/origin/develop')
        for path, digest in PREREQUISITE_INPUTS:
            with self.subTest(path=path):
                self.assertEqual(digest, sha(integration_blob(repo, GIT_SOURCE, path, MAX_BLOB)))
