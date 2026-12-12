import copy
from pathlib import Path
import unittest

from bundle import ReleaseError, profile, sha, validate_metadata
from seo_commercial_scope import COMMUNITY_PLAN_LINK_RELEASE, expected_rows
from transaction import validate_transaction_scope


class CommunityPlanLinkScopeTest(unittest.TestCase):
    def test_release_binds_only_the_two_view_replacements(self):
        release = COMMUNITY_PLAN_LINK_RELEASE
        folder = Path(__file__).resolve().parents[1] / 'releases' / release
        manifest = (folder / 'manifest.json').read_bytes()
        overlays = (folder / 'reconciliation-overlays.json').read_bytes()
        enrolled = profile(release)
        rows, edits = validate_metadata(manifest, overlays, enrolled)
        self.assertEqual(overlays, b'{}\n')
        self.assertEqual(edits, {})
        self.assertEqual(rows, expected_rows(release))
        self.assertEqual([row['destination'] for row in rows], [
            'servernet_app/resources/views/account/community-store.blade.php',
            'servernet_app/resources/views/pages/community.blade.php',
        ])
        self.assertEqual(len(validate_transaction_scope(rows, release=release)), 2)
        for key in ('destination', 'before', 'after', 'operation'):
            modified = copy.deepcopy(rows)
            modified[0][key] = 'unexpected'
            with self.subTest(key=key), self.assertRaises(ReleaseError):
                validate_transaction_scope(modified, release=release)
        self.assertEqual(sha(manifest), enrolled['manifest_sha256'])
