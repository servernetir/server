import json
import unittest
from pathlib import Path

from bundle import PROFILE_NAMES, profile
from snapppay_certification_scope import (DEPENDENCIES, PINS, SNAPPPAY_RELEASE, SNAPPPAY_RELEASES,
                                          SNAPPPAY_ROLLOUT, overlays_ok, profile_for, rows_for)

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
        self.assertEqual(SNAPPPAY_RELEASES, (SNAPPPAY_RELEASE,))
        self.assertTrue(SNAPPPAY_ROLLOUT.endswith('/v1'))


if __name__ == '__main__':
    unittest.main()
