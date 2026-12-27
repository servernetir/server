"""Narrow release scope in both operator catalogues."""
import hashlib
from pathlib import Path
import unittest

from assemble import integration_blob
import bundle
import transaction
import ai_locales_scope as scope


class AiLocales(unittest.TestCase):
    def test_pins_and_fails_closed(self):
        enrolled = bundle.profile(scope.RELEASE)
        folder = Path(__file__).resolve().parents[1] / 'releases' / scope.RELEASE
        raw = (folder / 'manifest.json').read_bytes()
        overlay = (folder / 'reconciliation-overlays.json').read_bytes()
        rows, _ = bundle.validate_metadata(raw, overlay, enrolled)
        self.assertEqual(len(rows), 5)
        self.assertEqual({row['source'] for row in rows}, {
            'website/app/Http/Controllers/Ai/StudioDownloadsController.php',
            'website/app/helpers.php',
            'website/routes/international-market.php',
            'website/app/Http/Middleware/ConsoleHost.php',
            'website/resources/views/studio/download.blade.php',
        })
        for row in rows:
            self.assertEqual(row['operation'], 'replace')
            self.assertEqual(row['destination'], row['source'].replace('website/', 'servernet_app/', 1))
            self.assertNotEqual(row['before'], row['after'])
        with self.assertRaises(transaction.ReleaseError):
            transaction.validate_transaction_scope(rows[:-1], release=scope.RELEASE)
        for row in rows:
            current = integration_blob(Path(__file__).resolve().parents[2], enrolled['git_source_commit'],
                                       row['source'], bundle.MAX_BLOB)
            self.assertEqual(hashlib.sha256(current).hexdigest(), row['after'])
        transaction.validate_transaction_scope(rows, release=scope.RELEASE)
        with self.assertRaises(transaction.ReleaseError):
            bundle.validate_metadata(raw, b'{"a":1}\n', enrolled)
        for key in ('destination', 'before', 'after', 'source'):
            modified = [dict(item) for item in rows]
            modified[0][key] = 'a' * 64
            with self.assertRaises(transaction.ReleaseError):
                transaction.validate_transaction_scope(modified, release=scope.RELEASE)
