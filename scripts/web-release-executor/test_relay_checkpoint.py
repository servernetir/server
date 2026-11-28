"""Offline tests for the exact relay scope. All filesystem effects are fixtures."""

import copy
import subprocess
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

from assemble import assemble, git
from bundle import (HERE, RELEASE, RELAY_RELEASE, canonical, checked_candidates,
                    load_bundle, parse, profile, sha, validate_metadata)
from release_operator import approval_for, prepare, state_for, verify_approval
from transaction import ReleaseError


class RelayCheckpointScopeTest(unittest.TestCase):
    MIGRATION = ('website/database/migrations/'
                 '2026_11_28_200000_create_cloud_internal_checkpoints_table.php')

    def setUp(self):
        self.enrolled = profile(RELAY_RELEASE)
        self.root = HERE.parents[1]
        self.raw = (self.root/'scripts/releases'/RELAY_RELEASE/'manifest.json').read_bytes()
        self.empty_overlays = canonical({})
        self.rows, _ = validate_metadata(self.raw, self.empty_overlays, self.enrolled)

    def test_enrolled_manifest_is_four_exact_adds_and_preserves_pilot_default(self):
        self.assertEqual(profile()['release'], RELEASE)
        self.assertEqual(len(profile()['git_blobs']), 14)
        self.assertEqual([row['source'] for row in self.rows], [
            'website/app/Services/Cloud/HetznerInternalCheckpointClient.php',
            'website/app/Services/Cloud/InternalColdCheckpoint.php',
            'website/config/internal_checkpoint.php',
            'website/app/Console/Commands/InternalColdCheckpointCommand.php',
        ])
        self.assertTrue(all(row['operation'] == 'add' and row['before'] is None for row in self.rows))
        self.assertIs(parse(self.raw)['deployment_authorized'], False)
        with self.assertRaisesRegex(ReleaseError, 'unknown_release'):
            profile('../relay-checkpoint-profile.json')

    def test_other_profile_and_tampering_fail_before_candidate_reads(self):
        with self.assertRaisesRegex(ReleaseError, 'manifest_digest_mismatch'):
            validate_metadata(self.raw, self.empty_overlays, profile())
        with self.assertRaisesRegex(ReleaseError, 'manifest_digest_mismatch'):
            validate_metadata(self.raw+b' ', self.empty_overlays, self.enrolled)

    def test_scope_cannot_be_rebound_to_schema_paths_replace_or_overlay(self):
        cases = (
            ({'source': self.MIGRATION, 'destination': 'servernet_app/'+self.MIGRATION.removeprefix('website/')}, {}),
            ({'operation': 'replace', 'before': 'a'*64}, {}),
            ({}, {'untrusted-overlay': {}}),
        )
        for changes, overlays in cases:
            with self.subTest(changes=changes, overlays=overlays):
                m = parse(self.raw)
                m['files'][0].update(changes)
                raw, overlay_raw = canonical(m), canonical(overlays)
                # Even consistent fixture pins must not widen the explicit policy.
                enrolled = copy.deepcopy(self.enrolled)
                enrolled['git_blobs'][0].update({k: v for k, v in changes.items() if k in ('source', 'destination')})
                enrolled.update(manifest_sha256=sha(raw), overlay_sha256=sha(overlay_raw))
                with self.assertRaisesRegex(ReleaseError, 'unexpected_relay_scope|relay_overlays_not_allowed'):
                    validate_metadata(raw, overlay_raw, enrolled)

    def test_existing_destination_is_a_conflict(self):
        with tempfile.TemporaryDirectory() as td:
            home = Path(td).resolve()
            dest = home/self.rows[0]['destination']
            dest.parent.mkdir(parents=True)
            dest.write_bytes(b'an unrelated file')
            with self.assertRaisesRegex(ReleaseError, 'live_drift:'):
                checked_candidates(home, self.rows, {}, [b'fixture']*4)
            self.assertEqual(dest.read_bytes(), b'an unrelated file')

    def test_prepare_is_relay_namespaced_and_writes_no_application_files(self):
        with tempfile.TemporaryDirectory() as td:
            home = Path(td).resolve()
            capsule = home/'capsule'
            artifact = home/'deploy-backups/web-release-executor'
            for p in (capsule, artifact.parent, artifact):
                p.mkdir(mode=0o700)
            # Keep real bundle checks above. Stub only host-specific gates and
            # lint, signer lookup, and verified bytes for this namespace test.
            with patch('release_operator.load_bundle', return_value=(self.raw, self.rows, {}, [])), \
                    patch('release_operator.checked_candidates', return_value=[b'fixture']*4), \
                    patch('release_operator.check_caches'), patch('release_operator.shared_locks') as locks, \
                    patch('release_operator.lint'), patch('release_operator.key_bytes', return_value=b'fixture-public'):
                result = prepare(home, capsule, self.enrolled, 300)
            locks.assert_called_once_with(home)
            self.assertEqual(result['files'], 4)
            self.assertEqual(result['runtime_source_writes'], 0)
            self.assertFalse((home/'servernet_app').exists())
            attempt = result['attempt']
            state = state_for(home, attempt, RELAY_RELEASE)
            approval = parse((state/'approval.apply.json').read_bytes())
            self.assertEqual(approval['release'], RELAY_RELEASE)
            self.assertEqual(approval['attempt'], attempt)
            self.assertFalse(approval['activation_included'])
            with self.assertRaisesRegex(ReleaseError, 'invalid_attempt_id'):
                state_for(home, attempt, RELEASE)

    def test_pilot_approval_cannot_authorize_relay(self):
        relay_plan = {'environment': 'production:servernet.cloud', 'release': RELAY_RELEASE,
                      'attempt': RELAY_RELEASE+'-'+'c'*24, 'manifest_commit': self.enrolled['manifest_commit'],
                      'git_source_commit': self.enrolled['git_source_commit'],
                      'manifest_sha256': self.enrolled['manifest_sha256'], 'signer_sha256': sha(b'fixture')}
        pilot_plan = relay_plan | {'release': RELEASE}
        approval = canonical(approval_for(pilot_plan, 'apply', 300, now=1800000000))
        with tempfile.TemporaryDirectory() as td:
            with self.assertRaisesRegex(ReleaseError, 'approval_identity_mismatch'):
                verify_approval(relay_plan, approval, b'x'*64, b'fixture', Path(td), 'apply', now=1800000001)

    def test_git_capsule_preserves_develop_ancestry_gate_and_exact_blobs(self):
        if not (self.root/'.git').exists():
            self.skipTest('full Git checkout needed for pinned object integration')
        with tempfile.TemporaryDirectory() as td:
            scratch = Path(td).resolve()
            fixture = scratch/'fixture-repo'
            # Alter a ref only in the disposable fixture. PR CI can now test
            # both sides of the ancestry gate without altering origin/develop
            # in the actual checkout or relaxing it in the assembler.
            subprocess.run(['git', 'clone', '--quiet', '--shared', '--no-checkout', '--',
                            str(self.root), str(fixture)], check=True, timeout=30)
            capsule = scratch/'capsule'
            git(fixture, 'update-ref', 'refs/remotes/origin/develop', self.enrolled['git_source_commit'])
            with self.assertRaises(subprocess.CalledProcessError):
                assemble(fixture, capsule, self.enrolled)
            self.assertFalse(capsule.exists())
            git(fixture, 'update-ref', 'refs/remotes/origin/develop', self.enrolled['manifest_commit'])
            self.assertEqual(assemble(fixture, capsule, self.enrolled), 4)
            _, rows, overlays, blobs = load_bundle(capsule, self.enrolled)
            self.assertEqual(rows, self.rows)
            self.assertEqual(overlays, {})
            self.assertEqual([sha(b) for b in blobs], [r['after'] for r in self.rows])

