"""Contract tests for the fixed Birthday live release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from birthday_live_scope import RELEASE
from transaction import validate_transaction_scope


class BirthdayLiveScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(set(edits), set(['website/app/Http/Controllers/Account/CloudStoreController.php', 'website/app/Http/Controllers/Account/PaymentController.php', 'website/app/Models/Invoice.php', 'website/resources/views/account/invoice.blade.php', 'website/resources/views/admin/settings/accounts.blade.php', 'website/resources/views/panel/layout.blade.php', 'website/routes/web.php', 'website/routes/console.php']))
        for entry in edits.values():
            self.assertTrue(entry['edits'])
            for edit in entry['edits']:
                self.assertEqual(edit['count'], 1)
                self.assertNotEqual(edit['old'], edit['new'])

    def test_enrollment_matches_reviewed_operator_with_hosting(self):
        import hashlib
        import runpy
        pins = runpy.run_path(str(self.root / 'enroll_installed.py'))
        for name, digest in pins['AFTER'].items():
            data = (Path(__file__).parent / name).read_bytes()
            if name in pins['CHANGED']:
                self.assertIn(b'hosting_quotes', data)
                self.assertIn(b'birthday_live', data)
            else:
                self.assertEqual(hashlib.sha256(data).hexdigest(), digest)

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], ['servernet_app/app/Models/BirthdayRedemption.php', 'servernet_app/app/Models/BirthdayProductCost.php', 'servernet_app/app/Models/BirthdayReward.php', 'servernet_app/app/Services/Birthday/BirthdayHourly.php', 'servernet_app/app/Services/Birthday/BirthdayMessages.php', 'servernet_app/app/Services/Birthday/BirthdayInvoices.php', 'servernet_app/app/Services/Birthday/BirthdayCatalog.php', 'servernet_app/app/Services/Birthday/BirthdayProgram.php', 'servernet_app/app/Services/Birthday/BirthdayCosts.php', 'servernet_app/app/Services/Birthday/BirthdayCalculator.php', 'servernet_app/app/Http/Controllers/Admin/BirthdayRewardsController.php', 'servernet_app/app/Http/Middleware/PrepareBirthdayReward.php', 'servernet_app/app/Console/Commands/BirthdayGift.php', 'servernet_app/app/Console/Commands/BirthdayRewards.php', 'servernet_app/config/birthday_rewards.php', 'servernet_app/database/migrations/2026_10_29_010000_create_birthday_rewards.php', 'servernet_app/database/migrations/2026_11_04_000100_add_birthday_reward_to_ai_usage.php', 'public_html/assets/js/birthday-clock.js', 'public_html/assets/css/birthday-rewards.css', 'servernet_app/resources/views/account/partials/birthday-product-price.blade.php', 'servernet_app/resources/views/account/partials/birthday-discount.blade.php', 'servernet_app/resources/views/account/partials/birthday-price-token.blade.php', 'servernet_app/resources/views/account/partials/birthday-notice.blade.php', 'servernet_app/resources/views/admin/settings/birthday-rewards.blade.php', 'servernet_app/app/Services/Sms/SignedRelaySender.php', 'servernet_app/app/Services/Notify/NotifyEvent.php', 'servernet_app/app/Services/Marketing/CampaignRunner.php', 'servernet_app/app/Services/Marketing/DiscountEngine.php', 'servernet_app/app/Services/Marketing/InvoiceContext.php', 'servernet_app/app/Services/Billing/ProductInvoiceIssuer.php', 'servernet_app/app/Models/AiUsage.php', 'servernet_app/app/Services/Ai/AiPricing.php', 'servernet_app/app/Services/Ai/AiCaller.php', 'servernet_app/app/Services/IdentityApi/Pricing.php', 'servernet_app/app/Console/Commands/CloudMeterHourly.php', 'servernet_app/app/Http/Controllers/Account/CloudStoreController.php', 'servernet_app/app/Http/Controllers/Account/PaymentController.php', 'servernet_app/app/Models/Invoice.php', 'servernet_app/resources/views/account/invoice.blade.php', 'servernet_app/resources/views/account/store.blade.php', 'servernet_app/resources/views/account/partials/campaign-discount.blade.php', 'servernet_app/resources/views/account/partials/crypto-pane.blade.php', 'servernet_app/resources/views/admin/settings/accounts.blade.php', 'servernet_app/resources/views/panel/layout.blade.php', 'servernet_app/routes/web.php', 'servernet_app/routes/console.php'])
        validate_transaction_scope(self.rows, release=RELEASE)
        with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
            validate_transaction_scope(self.rows)
        with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
            validate_transaction_scope(self.rows + self.rows[:1], release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 15)
        self.assertEqual(sum(r['operation'] == 'overlay' for r in self.rows), 8)

    def test_reject_drift_source_extra_file_or_sensitive_destination(self):
        for kind in ('hash', 'source', 'extra', 'route'):
            rows = deepcopy(self.rows)
            if kind == 'hash':
                rows[-1]['before'] = '0' * 64
            elif kind == 'source':
                rows[0]['source'] = 'website/public/other.css'
            elif kind == 'extra':
                rows.append(dict(rows[0]))
            else:
                rows[0]['destination'] = 'servernet_app/routes/other.php'
            with self.assertRaisesRegex(ReleaseError, 'invalid_birthday_live_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope' if kind == 'extra' else 'invalid_birthday_live_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_other_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)

    def test_refuse_remapping_and_reordering(self):
        for rows in (self.rows + self.rows, self.rows[:-1]):
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
