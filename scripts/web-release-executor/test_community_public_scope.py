"""Public landing release cannot enable checkout or touch any tenant resources."""
import copy
import unittest
from pathlib import Path

from assemble import integration_blob, MAX_BLOB
from bundle import ReleaseError, canonical, profile, sha, validate_metadata
from seo_commercial_scope import COMMUNITY_PUBLIC_RELEASE
from transaction import validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]
FILES = ROOT / 'scripts/releases' / COMMUNITY_PUBLIC_RELEASE


class CommunityPublicScopeTest(unittest.TestCase):
    def setUp(self):
        self.profile = profile(COMMUNITY_PUBLIC_RELEASE)
        self.manifest = (FILES / 'manifest.json').read_bytes()
        self.overlay = (FILES / 'reconciliation-overlays.json').read_bytes()

    def test_exact_published_sources_and_reversible_public_overlays(self):
        rows, overlays = validate_metadata(self.manifest, self.overlay, self.profile)
        self.assertEqual(len(validate_transaction_scope(rows, release=COMMUNITY_PUBLIC_RELEASE)), 6)
        for pin in self.profile['git_blobs']:
            data = integration_blob(ROOT, self.profile['git_source_commit'], pin['source'], MAX_BLOB)
            self.assertEqual(sha(data), pin['sha256'])
            if pin['source'] in overlays:
                for edit in overlays[pin['source']]['edits']:
                    self.assertEqual(data.count(edit['new'].encode()), 1)
        route_edits = overlays['website/routes/web.php']['edits']
        self.assertEqual(len(route_edits), 1)
        self.assertIn("Route::get('/cloud/community'", route_edits[0]['new'])
        self.assertNotIn("Route::post(", route_edits[0]['new'])
        self.assertIn("config('community.sales_enabled', false)", route_edits[0]['new'])

    def test_manifest_cannot_escape_or_grant_commerce_authority(self):
        rows, _ = validate_metadata(self.manifest, self.overlay, self.profile)
        for path in ('servernet_app/routes/web.php', 'servernet_app/config/community.php',
                     'servernet_app/.env'):
            with self.subTest(path=path):
                changed = copy.deepcopy(rows)
                changed[0]['destination'] = path
                with self.assertRaises(ReleaseError):
                    validate_transaction_scope(changed, release=COMMUNITY_PUBLIC_RELEASE)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, canonical({}), self.profile)
