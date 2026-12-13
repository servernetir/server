"""Offline contract checks for the exact community introduction release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from community_intro_languages_scope import RELEASE
from transaction import validate_transaction_scope


class CommunityIntroLanguagesScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual(edits, {})

    def test_exact_community_asset_and_template_sequence(self):
        self.assertEqual([(r['operation'], r['destination']) for r in self.rows], [
            *(('add', f'servernet_app/lang/{locale}/community_intro.php') for locale in ('fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar')),
            ('replace', 'public_html/assets/js/community-gallery.js'),
            ('replace', 'servernet_app/resources/views/pages/community.blade.php'),
        ])
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[-1]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_community_intro_languages_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_community_intro_languages_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata((root / 'manifest.json').read_bytes(), canonical({'unexpected': {}}), self.enrolled)


if __name__ == '__main__':
    unittest.main()
