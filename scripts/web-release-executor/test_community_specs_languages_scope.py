"""Offline contract checks for the exact Community plan specification release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import REGULAR_SOURCE_RELEASES, ReleaseError, canonical, profile, validate_metadata, validate_scope
from community_specs_languages_scope import RELEASE
from transaction import validate_transaction_scope


class CommunitySpecsLanguagesScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual(edits, {})

    def test_release_uses_the_reviewed_regular_source_directory(self):
        self.assertIn(RELEASE, REGULAR_SOURCE_RELEASES)

    def test_exact_seven_language_page_files_and_template(self):
        self.assertEqual([(r['operation'], r['destination']) for r in self.rows], [
            *(('replace', f'servernet_app/lang/{locale}/community_page.php') for locale in ('fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar')),
            ('add', 'servernet_app/resources/views/pages/community-plan.blade.php'),
            ('replace', 'servernet_app/resources/views/pages/community.blade.php'),
        ])
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[0]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_community_specs_languages_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_community_specs_languages_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata((root / 'manifest.json').read_bytes(), canonical({'unexpected': {}}), self.enrolled)


if __name__ == '__main__':
    unittest.main()
