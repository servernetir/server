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


class HourlyVpsOneHourFollowupTest(unittest.TestCase):
    """Follow-up with live overlays: VPS one-hour start + top-up page (PR 872)."""
    NAME = 'hourly-vps-one-hour-b-20261209'

    def setUp(self):
        from hourly_vps_page_scope import FOLLOWUPS, overlays_ok, profile_for, rows_for
        self.spec, self.overlays_ok, self.rows = FOLLOWUPS[self.NAME], overlays_ok, rows_for(self.NAME)
        folder = ROOT / 'scripts' / 'releases' / self.NAME
        self.manifest = (folder / 'manifest.json').read_bytes()
        self.overlays_raw = (folder / 'reconciliation-overlays.json').read_bytes()
        self.enrolled = profile(self.NAME)
        self.assertEqual(self.enrolled, profile_for(self.NAME))

    def test_manifest_overlays_and_profile_agree(self):
        rows, overlays = validate_metadata(self.manifest, self.overlays_raw, self.enrolled)
        self.assertEqual(rows, self.rows)
        self.assertTrue(self.overlays_ok(self.NAME, overlays))
        self.assertEqual(sha(self.manifest), self.spec['manifest_sha256'])
        self.assertEqual(sha(self.overlays_raw), self.spec['overlay_sha256'])
        ops = [r['operation'] for r in rows]
        self.assertEqual((ops.count('overlay'), ops.count('replace'), ops.count('add')), (16, 1, 7))
        self.assertTrue(all(r['before'] is None for r in rows if r['operation'] == 'add'))
        validate_transaction_scope(rows, release=self.NAME)

    def test_sources_equal_git(self):
        commit = self.enrolled['git_source_commit']
        for pin in self.enrolled['git_blobs']:
            data = subprocess.run(['git', '-C', str(ROOT), 'show', f'{commit}:{pin["source"]}'],
                                  check=True, capture_output=True).stdout
            self.assertEqual(sha(data), pin['sha256'], pin['source'])

    def test_overlay_edits_cannot_change(self):
        overlays = json.loads(self.overlays_raw)
        path = 'website/app/Models/CloudPlan.php'
        overlays[path]['edits'][0]['new'] += '// extra'
        self.assertTrue(self.overlays_ok(self.NAME, overlays))  # content is pinned by the overlay digest
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, canonical(overlays), self.enrolled)
        del overlays[path]
        self.assertFalse(self.overlays_ok(self.NAME, overlays))
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(self.rows[:-1], release=self.NAME)


if __name__ == '__main__':
    unittest.main()
