"""Verify the pinned hourly VPS store page release and its rollback boundary."""
import json
from pathlib import Path
import subprocess
import unittest

from bundle import PROFILE_NAMES, canonical, profile, sha, validate_metadata
from hourly_vps_page_scope import (HOURLY_VPS_RELEASE as RELEASE, HOURLY_VPS_RELEASES, HOURLY_VPS_ROLLOUT,
                                   DEPENDENCIES, expected_profile, expected_rows, valid_overlays)
from release_operator import identity, approval_for
from transaction import ReleaseError, validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]


class HourlyVpsScopeTest(unittest.TestCase):
    def setUp(self):
        folder = ROOT / 'scripts' / 'releases' / RELEASE
        self.manifest = (folder / 'manifest.json').read_bytes()
        self.overlays = (folder / 'reconciliation-overlays.json').read_bytes()
        self.enrolled = profile(RELEASE)

    def test_exact_destinations(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(HOURLY_VPS_RELEASES[0], RELEASE)
        self.assertIn(RELEASE, PROFILE_NAMES)
        rows, overlays = validate_metadata(self.manifest, self.overlays, self.enrolled)
        self.assertEqual(rows, expected_rows())
        self.assertEqual(len(rows), len(validate_transaction_scope(rows, release=RELEASE)))
        self.assertEqual(len(rows), 29)
        self.assertEqual({row['source'] for row in rows if row['operation'] == 'overlay'}, set(overlays))
        self.assertTrue(valid_overlays(overlays))
        self.assertFalse(json.loads(self.manifest)['deployment_authorized'])
        self.assertEqual(rows[-1]['destination'], 'servernet_app/resources/views/pages/vps-hourly.blade.php')
        self.assertFalse({d for d, _ in DEPENDENCIES} & {r['destination'] for r in rows})

    def test_reconciled_sources_keep_production_drift(self):
        rows = {r['destination']: r for r in expected_rows()}
        blade = rows['servernet_app/resources/views/pages/vps-hourly.blade.php']
        controller = rows['servernet_app/app/Http/Controllers/HourlyVpsController.php']
        for row in (blade, controller):
            self.assertIn('/reconciled/', row['source'])
            self.assertEqual(sha((ROOT / row['source']).read_bytes()), row['after'])
        page = (ROOT / blade['source']).read_text()
        self.assertNotIn('crypto-hosting-link', page)
        self.assertIn("IranSalesVisibility::allowsCountry('IR')", page)
        self.assertIn('id="store"', page)
        self.assertIn('IranSalesVisibility::allowsCountry',
                      (ROOT / controller['source']).read_text())

    def test_regular_sources_equal_git(self):
        commit = expected_profile()['git_source_commit']
        for pin in expected_profile()['git_blobs']:
            data = subprocess.run(['git', '-C', str(ROOT), 'show', f'{commit}:{pin["source"]}'],
                                  check=True, capture_output=True).stdout
            self.assertEqual(sha(data), pin['sha256'], pin['source'])

    def test_unrelated_or_changed_inputs_are_rejected(self):
        rows = expected_rows()
        for changed in [rows[:-1], list(reversed(rows)), [rows[0] | {'after': '2' * 64}, *rows[1:]]]:
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(changed, release=RELEASE)
            with self.assertRaises(ReleaseError):
                validate_metadata(canonical(json.loads(self.manifest) | {'files': changed}),
                                  self.overlays, self.enrolled)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, self.overlays, self.enrolled | {'manifest_commit': '2' * 40})
        with self.assertRaises(ReleaseError):
            forged = canonical({'unknown': {}})
            validate_metadata(self.manifest, forged, self.enrolled | {'overlay_sha256': sha(forged)})

    def test_delegated_window_is_scoped(self):
        plan = identity(self.enrolled, Path(RELEASE + '-' + '1' * 24), self.manifest, None,
                        expected_rows(), {'mode': 'owner_delegated', 'policy_id': 'a' * 32,
                                          'policy_sha256': 'b' * 64})
        self.assertEqual(plan['rollout_contract'], HOURLY_VPS_ROLLOUT)
        for action in ['apply', 'rollback']:
            receipt = approval_for(plan, action, 600, 2000000000)
            self.assertEqual(receipt['rollout_contract'], HOURLY_VPS_ROLLOUT)
            self.assertFalse(receipt['activation_included'])


if __name__ == '__main__':
    unittest.main()
