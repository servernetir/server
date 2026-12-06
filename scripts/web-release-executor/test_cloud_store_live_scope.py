"""Verify the independently pinned cloud-store live city release and its rollback boundary."""
import json
from pathlib import Path
import unittest

from bundle import canonical, profile, sha, validate_metadata
from cloud_store_live_scope import (CLOUD_STORE_LIVE_RELEASE as RELEASE, CLOUD_STORE_LIVE_ROLLOUT, DEPENDENCIES,
                                  expected_profile, expected_rows, valid_overlays)
from release_operator import identity, approval_for
from transaction import ReleaseError, validate_transaction_scope


class CloudStoreLiveScopeTest(unittest.TestCase):
    def setUp(self):
        folder = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.manifest = (folder / 'manifest.json').read_bytes()
        self.overlays = (folder / 'reconciliation-overlays.json').read_bytes()
        self.enrolled = profile(RELEASE)

    def test_exact_destinations_and_preserved_drift(self):
        self.assertEqual(self.enrolled, expected_profile())
        rows, overlays = validate_metadata(self.manifest, self.overlays, self.enrolled)
        self.assertEqual(rows, expected_rows())
        self.assertEqual(len(rows), len(validate_transaction_scope(rows, release=RELEASE)))
        self.assertEqual({row['source'] for row in rows if row['operation'] == 'overlay'}, set(overlays))
        self.assertTrue(valid_overlays(overlays))
        self.assertFalse(json.loads(self.manifest)['deployment_authorized'])
        self.assertEqual(len(rows), 5)
        self.assertEqual(rows[-1]["destination"], "servernet_app/resources/views/account/cloud-store.blade.php")
        self.assertFalse({d for d, _ in DEPENDENCIES} & {r["destination"] for r in rows})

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

    def test_delegated_window_is_scoped_to_source(self):
        plan = identity(self.enrolled, Path(RELEASE + '-' + '1' * 24), self.manifest, None,
                        expected_rows(), {'mode': 'owner_delegated', 'policy_id': 'a' * 32,
                                          'policy_sha256': 'b' * 64})
        self.assertEqual(plan['rollout_contract'], CLOUD_STORE_LIVE_ROLLOUT)
        for action in ['apply', 'rollback']:
            receipt = approval_for(plan, action, 600, 2000000000)
            self.assertEqual(receipt['schema'], 'servernet-web-delegated-approval/v1')
            self.assertEqual(receipt['rollout_contract'], CLOUD_STORE_LIVE_ROLLOUT)
            self.assertFalse(receipt['activation_included'])

    def test_overlays_wrap_the_page_once(self):
        overlays = json.loads(self.overlays)
        blade = overlays['website/resources/views/account/cloud-store.blade.php']['edits']
        self.assertIn('<div id="cvb-live"', blade[0]['new'])
        self.assertIn('cloud-store-live.js', blade[0]['new'])
        self.assertIn('</div>{{-- /#cvb-live --}}', blade[1]['new'])
        css = overlays['website/public/assets/css/panel.css']['edits'][0]
        self.assertTrue(css['new'].startswith(css['old']))


if __name__ == '__main__':
    unittest.main()
