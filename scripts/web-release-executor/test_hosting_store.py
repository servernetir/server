"""Narrow release scope in both operator catalogues."""
from pathlib import Path
import unittest

import bundle
import transaction
import hosting_store_scope as scope


class HostingStore(unittest.TestCase):
    def test_pins_and_fails_closed(self):
        enrolled = bundle.profile(scope.RELEASE)
        folder = Path(__file__).resolve().parents[1] / 'releases' / scope.RELEASE
        raw = (folder / 'manifest.json').read_bytes()
        overlay = (folder / 'reconciliation-overlays.json').read_bytes()
        rows, _ = bundle.validate_metadata(raw, overlay, enrolled)
        self.assertEqual(len(rows), 18)
        self.assertEqual({row['source'] for row in rows}, {
            'website/app/Support/HostingCheckout.php',
            'website/lang/ar/hosting-store.php',
            'website/lang/az/hosting-store.php',
            'website/lang/en/hosting-store.php',
            'website/lang/fa/hosting-store.php',
            'website/lang/fr/hosting-store.php',
            'website/lang/ru/hosting-store.php',
            'website/lang/tr/hosting-store.php',
            'website/resources/views/partials/hosting-controls.blade.php',
            'website/resources/views/partials/hosting-deck.blade.php',
            'website/resources/views/partials/hosting-layout.blade.php',
            'website/app/Support/OrderHandoff.php',
            'website/app/Models/Product.php',
            'website/app/Http/Controllers/Account/StoreController.php',
            'website/resources/views/pages/order-summary.blade.php',
            'website/app/Http/Controllers/OrderSummaryController.php',
            'website/resources/views/pages/hosting.blade.php',
            'website/app/Support/HostingQuote.php',
        })
        self.assertEqual([row['operation'] for row in rows].count('overlay'), 5)
        self.assertFalse(bundle.parse(raw)['deployment_authorized'])
        transaction.validate_transaction_scope(rows, release=scope.RELEASE)
        with self.assertRaises(transaction.ReleaseError):
            bundle.validate_metadata(raw, b'{"a":1}\n', enrolled)
        for key in ('destination', 'before', 'after', 'source'):
            modified = [dict(item) for item in rows]
            modified[0][key] = 'a' * 64
            with self.assertRaises(transaction.ReleaseError):
                transaction.validate_transaction_scope(modified, release=scope.RELEASE)
