"""Offline contract checks for the exact Blog language release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import REGULAR_SOURCE_RELEASES, ReleaseError, canonical, profile, validate_metadata, validate_scope
from blog_seven_languages_scope import RELEASE
from transaction import validate_transaction_scope


class BlogSevenLanguagesScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual(edits, {})

    def test_release_uses_the_reviewed_regular_source_directory(self):
        self.assertIn(RELEASE, REGULAR_SOURCE_RELEASES)

    def test_exact_blog_publication_and_reviewed_copy_files(self):
        self.assertEqual([(r['operation'], r['destination']) for r in self.rows], [
            ('add', 'servernet_app/app/Services/BlogLanguageCoverage.php'),
            ('add', 'servernet_app/app/Services/ReviewedBlogCopy.php'),
            ('add', 'servernet_app/app/Console/Commands/ReviewedBlogTranslations.php'),
            ('replace', 'servernet_app/app/Console/Commands/PublishDue.php'),
            ('replace', 'servernet_app/app/Services/Growth/DailyBlogPublisher.php'),
            ('replace', 'servernet_app/app/Http/Controllers/Admin/PostController.php'),
            ('replace', 'servernet_app/app/Console/Commands/ApplyGrowthArticle.php'),
            ('replace', 'servernet_app/app/Console/Commands/SeedBlogDb.php'),
        ])
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_activation_is_pinned_to_the_reviewed_manifest(self):
        import hashlib
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        php = (root / 'activate.php').read_bytes()
        entry = (root / 'activate.py').read_bytes()
        for path in [root / 'activate.py', root / 'enroll_profile.py']:
            compile(path.read_bytes(), str(path), 'exec')
        self.assertIn(hashlib.sha256(php).hexdigest().encode(), entry)
        self.assertIn(hashlib.sha256((root / 'manifest.json').read_bytes()).hexdigest().encode(), php)
        self.assertNotIn(b'opcache_reset', php)
        self.assertNotIn(b'--apply', php)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[-1]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_blog_seven_languages_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_blog_seven_languages_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata((root / 'manifest.json').read_bytes(), canonical({'unexpected': {}}), self.enrolled)


if __name__ == '__main__':
    unittest.main()
