"""Offline contract checks for the exact platform docs release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import REGULAR_SOURCE_RELEASES, ReleaseError, canonical, profile, validate_metadata, validate_scope
from platform_docs_scope import RELEASE
from transaction import validate_transaction_scope


class PlatformDocsScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual({p: len(v['edits']) for p, v in edits.items()}, {'website/app/Support/PublicMenuPages.php': 4, 'website/resources/views/account/partials/api-reference.blade.php': 5, 'website/app/Http/Controllers/SiteController.php': 1})

    def test_release_uses_the_reviewed_regular_source_directory(self):
        self.assertIn(RELEASE, REGULAR_SOURCE_RELEASES)

    def test_exact_public_destinations(self):
        self.assertEqual([(r['operation'], r['destination']) for r in self.rows], [
            ('replace', 'servernet_app/lang/fa/customer-api.php'),
            ('replace', 'servernet_app/lang/en/customer-api.php'),
            ('replace', 'servernet_app/lang/tr/customer-api.php'),
            ('replace', 'servernet_app/lang/ru/customer-api.php'),
            ('replace', 'servernet_app/lang/az/customer-api.php'),
            ('replace', 'servernet_app/lang/fr/customer-api.php'),
            ('replace', 'servernet_app/lang/ar/customer-api.php'),
            ('replace', 'servernet_app/app/Http/Controllers/CustomerApiDocsController.php'),
            ('overlay', 'servernet_app/app/Support/PublicMenuPages.php'),
            ('overlay', 'servernet_app/resources/views/account/partials/api-reference.blade.php'),
            ('replace', 'servernet_app/routes/international-market.php'),
            ('overlay', 'servernet_app/app/Http/Controllers/SiteController.php'),
        ])
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[-1]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_platform_docs_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_platform_docs_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata((root / 'manifest.json').read_bytes(), canonical({'unexpected': {}}), self.enrolled)


if __name__ == '__main__':
    unittest.main()
