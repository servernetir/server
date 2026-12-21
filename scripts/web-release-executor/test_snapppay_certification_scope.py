import json
import unittest
from pathlib import Path

from bundle import PROFILE_NAMES, profile
from snapppay_certification_scope import (DEPENDENCIES, PINS, SNAPPPAY_RELEASE, SNAPPPAY_RELEASES,
                                          SNAPPPAY_ROLLOUT, dependencies_for, overlays_ok, profile_for, rows_for)

HERE = Path(__file__).resolve().parent


class SnappPayCertificationScopeTest(unittest.TestCase):
    def test_profile_is_enrolled_and_matches_scope(self):
        self.assertIn(SNAPPPAY_RELEASE, PROFILE_NAMES)
        self.assertEqual(profile(SNAPPPAY_RELEASE), profile_for(SNAPPPAY_RELEASE))

    def test_only_three_pinned_replaces(self):
        rows = rows_for(SNAPPPAY_RELEASE)
        self.assertEqual(len(rows), 3)
        self.assertTrue(all(r['operation'] == 'replace' and r['before'] != r['after'] for r in rows))
        self.assertTrue(all(r['destination'].startswith('servernet_app/') for r in rows))

    def test_manifest_matches_rows(self):
        manifest = json.loads((HERE.parent / 'releases' / SNAPPPAY_RELEASE / 'manifest.json').read_text())
        self.assertEqual(manifest['files'], rows_for(SNAPPPAY_RELEASE))
        self.assertFalse(manifest['deployment_authorized'])

    def test_no_overlays_and_dependencies_do_not_overlap(self):
        self.assertTrue(overlays_ok(SNAPPPAY_RELEASE, {}))
        self.assertFalse(overlays_ok(SNAPPPAY_RELEASE, {'x': 1}))
        self.assertFalse({d for d, _ in DEPENDENCIES} & {p[1] for p in PINS})
        self.assertEqual(SNAPPPAY_RELEASES[0], SNAPPPAY_RELEASE)
        self.assertTrue(SNAPPPAY_ROLLOUT.endswith('/v1'))

    def test_iran_proxy_followup_chains_from_the_first_release(self):
        release = 'snapppay-iran-proxy-20261208'
        self.assertIn(release, SNAPPPAY_RELEASES)
        self.assertEqual(profile(release), profile_for(release))
        first = {r['destination']: r['after'] for r in rows_for(SNAPPPAY_RELEASE)}
        rows = rows_for(release)
        self.assertEqual(len(rows), 2)
        self.assertTrue(all(first[r['destination']] == r['before'] for r in rows))
        manifest = json.loads((HERE.parent / 'releases' / release / 'manifest.json').read_text())
        self.assertEqual(manifest['files'], rows)

    def test_logo_followup_is_an_asset_add_and_one_exact_template_edit(self):
        release = 'snapppay-logo-20261209'
        self.assertEqual(profile(release), profile_for(release))
        rows = rows_for(release)
        self.assertEqual([r['operation'] for r in rows], ['add', 'overlay'])
        overlays = json.loads((HERE.parent / 'releases' / release / 'reconciliation-overlays.json').read_text())
        self.assertTrue(overlays_ok(release, overlays))
        self.assertFalse(overlays_ok(release, {}))
        manifest = json.loads((HERE.parent / 'releases' / release / 'manifest.json').read_text())
        self.assertEqual(manifest['files'], rows)

    def test_inline_logo_followup_is_one_exact_template_edit(self):
        release = 'snapppay-logo-inline-20261209'
        self.assertEqual(profile(release), profile_for(release))
        rows = rows_for(release)
        self.assertEqual([r['operation'] for r in rows], ['overlay'])
        self.assertFalse(any(r['destination'].endswith('.svg') for r in rows))
        overlays = json.loads((HERE.parent / 'releases' / release / 'reconciliation-overlays.json').read_text())
        self.assertTrue(overlays_ok(release, overlays))

    def test_coupon_vat_changes_only_cart_and_admin_with_pinned_preimages(self):
        release = 'snapppay-coupon-vat-20261221'
        self.assertEqual(profile(release), profile_for(release))
        rows = rows_for(release)
        self.assertEqual([r['operation'] for r in rows], ['replace', 'replace'])
        previous = {r['destination']: r['after'] for name in
                    (SNAPPPAY_RELEASE, 'snapppay-status-backoff-20261209') for r in rows_for(name)}
        self.assertEqual([Path(r['source']).name for r in rows], ['SnappPayCart.php', 'SnappPayAdmin.php'])
        self.assertTrue(all(previous[r['destination']] == r['before'] for r in rows))
        manifest = json.loads((HERE.parent / 'releases' / release / 'manifest.json').read_text())
        self.assertEqual(manifest['files'], rows)
        self.assertFalse(manifest['deployment_authorized'])
        self.assertTrue(overlays_ok(release, {}))
        self.assertFalse(overlays_ok(release, {'extra': 'edit'}))
        self.assertEqual(dependencies_for(SNAPPPAY_RELEASE), DEPENDENCIES)
        for path, digest in DEPENDENCIES:
            self.assertEqual(dict(dependencies_for(release))[path], previous.get(path, digest))
        self.assertEqual(len(dependencies_for(release)), len(DEPENDENCIES) + 2)

    def test_status_backoff_followup_is_four_exact_replaces(self):
        release = 'snapppay-status-backoff-20261209'
        self.assertEqual(profile(release), profile_for(release))
        rows = rows_for(release)
        self.assertEqual([r['operation'] for r in rows], ['replace'] * 4)
        manifest = json.loads((HERE.parent / 'releases' / release / 'manifest.json').read_text())
        self.assertEqual(manifest['files'], rows)
        overlays = json.loads((HERE.parent / 'releases' / release / 'reconciliation-overlays.json').read_text())
        self.assertTrue(overlays_ok(release, overlays))


if __name__ == '__main__':
    unittest.main()
