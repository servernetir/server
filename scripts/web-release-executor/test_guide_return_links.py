"""Narrow release scope in both operator catalogues."""
from pathlib import Path
import unittest

import bundle
import transaction
import guide_return_links_scope as scope


class GuideReturnLinks(unittest.TestCase):
    def test_pins_and_fails_closed(self):
        enrolled = bundle.profile(scope.RELEASE)
        folder = Path(__file__).resolve().parents[1] / 'releases' / scope.RELEASE
        raw = (folder / 'manifest.json').read_bytes()
        overlay = (folder / 'reconciliation-overlays.json').read_bytes()
        rows, _ = bundle.validate_metadata(raw, overlay, enrolled)
        self.assertEqual(len(rows), 4)
        self.assertEqual({row['source'] for row in rows}, {
            'website/resources/views/partials/related-calculator.blade.php',
            'website/config/blog.php',
            'website/resources/views/pages/blog-post.blade.php',
            'website/resources/views/pages/ai/compare.blade.php',
        })
        transaction.validate_transaction_scope(rows, release=scope.RELEASE)
        with self.assertRaises(transaction.ReleaseError):
            bundle.validate_metadata(raw, b'{"a":1}\n', enrolled)
        for key in ('destination', 'before', 'after', 'source'):
            modified = [dict(item) for item in rows]
            modified[0][key] = 'a' * 64
            with self.assertRaises(transaction.ReleaseError):
                transaction.validate_transaction_scope(modified, release=scope.RELEASE)
