"""Verify the pinned cloud-store live follow-up releases."""
import json
from pathlib import Path
import unittest

from bundle import canonical, profile, validate_metadata, PROFILE_NAMES
from cloud_store_live_scope import (CLOUD_STORE_LIVE_RELEASE, CLOUD_STORE_LIVE_RELEASES, CLOUD_STORE_LIVE_ROLLOUT,
                                    FOLLOWUPS, profile_for, rows_for, expected_rows)
from release_operator import identity
from transaction import ReleaseError, validate_transaction_scope

FOLLOWUP = 'cloud-store-instant-city-20261208'


class CloudStoreLiveFollowupTest(unittest.TestCase):
    def setUp(self):
        folder = Path(__file__).resolve().parents[1] / 'releases' / FOLLOWUP
        self.manifest = (folder / 'manifest.json').read_bytes()
        self.overlays = (folder / 'reconciliation-overlays.json').read_bytes()
        self.enrolled = profile(FOLLOWUP)

    def test_registry_and_profiles(self):
        self.assertIn(FOLLOWUP, FOLLOWUPS)
        self.assertEqual(CLOUD_STORE_LIVE_RELEASES[0], CLOUD_STORE_LIVE_RELEASE)
        for release in CLOUD_STORE_LIVE_RELEASES:
            self.assertIn(release, PROFILE_NAMES)
            self.assertEqual(profile(release), profile_for(release))
        self.assertEqual(rows_for(CLOUD_STORE_LIVE_RELEASE), expected_rows())

    def test_exact_single_replace_of_the_installed_script(self):
        rows, overlays = validate_metadata(self.manifest, self.overlays, self.enrolled)
        self.assertEqual(rows, rows_for(FOLLOWUP))
        self.assertEqual(overlays, {})
        self.assertEqual(len(rows), 1)
        first = {r['destination']: r['after'] for r in expected_rows()}
        self.assertEqual(rows[0]['before'], first[rows[0]['destination']])
        self.assertFalse(json.loads(self.manifest)['deployment_authorized'])
        self.assertEqual(len(validate_transaction_scope(rows, release=FOLLOWUP)), 1)

    def test_changed_inputs_are_rejected(self):
        rows = rows_for(FOLLOWUP)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope([rows[0] | {'after': '2' * 64}], release=FOLLOWUP)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, canonical({'x': {}}), self.enrolled)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, self.overlays, self.enrolled | {'manifest_commit': '2' * 40})

    def test_rollout_contract(self):
        plan = identity(self.enrolled, Path(FOLLOWUP + '-' + '1' * 24), self.manifest, None,
                        rows_for(FOLLOWUP), {'mode': 'owner_delegated', 'policy_id': 'a' * 32,
                                             'policy_sha256': 'b' * 64})
        self.assertEqual(plan['rollout_contract'], CLOUD_STORE_LIVE_ROLLOUT)


if __name__ == '__main__':
    unittest.main()
