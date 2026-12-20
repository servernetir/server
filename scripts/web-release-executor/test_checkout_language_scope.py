"""Verify the immutable application scope and preserve all other profiles."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from checkout_language_scope import RELEASE
from transaction import validate_transaction_scope


class CheckoutLanguageScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, self.edits = validate_metadata(self.manifest, overlays, self.enrolled)

    def test_exact_application_scope(self):
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(len(self.rows), 26)
        self.assertEqual([r['source'] for r in self.rows], ['website/app/Http/Middleware/SetLocale.php', 'website/app/Providers/AppServiceProvider.php', 'website/app/Http/Controllers/Account/PaymentController.php', 'website/app/Http/Controllers/Account/StoreController.php', 'website/app/Http/Controllers/Account/CloudStoreController.php', 'website/app/Http/Controllers/Auth/RegisterController.php', 'website/app/Support/PanelText.php', 'website/app/Models/Service.php', 'website/app/Models/Product.php', 'website/app/Support/InternationalMarket.php', 'website/app/helpers.php', 'website/resources/views/pages/home.blade.php', 'website/resources/views/errors/404.blade.php', 'website/resources/views/errors/429.blade.php', 'website/resources/views/errors/500.blade.php', 'website/resources/views/errors/503.blade.php', 'website/resources/views/account/invoice-print.blade.php', 'website/app/Http/Controllers/Account/VerificationController.php', 'website/config/billing.php', 'website/lang/ar/customer-flow.php', 'website/lang/az/customer-flow.php', 'website/lang/en/customer-flow.php', 'website/lang/fa/customer-flow.php', 'website/lang/fr/customer-flow.php', 'website/lang/ru/customer-flow.php', 'website/lang/tr/customer-flow.php'])
        self.assertEqual(sorted(self.edits), ['website/app/Http/Controllers/Account/CloudStoreController.php', 'website/app/Http/Controllers/Account/PaymentController.php', 'website/app/Http/Controllers/Account/StoreController.php', 'website/app/Http/Controllers/Account/VerificationController.php', 'website/app/Http/Controllers/Auth/RegisterController.php', 'website/app/Http/Middleware/SetLocale.php', 'website/app/Models/Product.php', 'website/app/Models/Service.php', 'website/app/Support/InternationalMarket.php', 'website/app/Support/PanelText.php', 'website/config/billing.php', 'website/resources/views/account/invoice-print.blade.php', 'website/resources/views/pages/home.blade.php'])
        for row in self.rows:
            self.assertEqual(row['destination'], 'servernet_app/' + row['source'][8:])

    def test_reject_both_scope_and_destination_changes(self):
        for field, value in [('before', '0'*64), ('after', '1'*64), ('destination', 'servernet_app/app/Other.php')]:
            rows = deepcopy(self.rows)
            rows[0][field] = value
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unreviewed': {}}), self.enrolled)
