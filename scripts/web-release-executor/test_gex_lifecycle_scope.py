"""Contract tests for the fixed dedicated GPU lifecycle release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from gex_lifecycle_scope import RELEASE
from transaction import validate_transaction_scope


class GexLifecycleScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(set(edits), set(['website/app/Models/CloudInstance.php', 'website/app/Services/Cloud/CloudProvisioner.php', 'website/app/Services/Payment/CryptoIssuer.php', 'website/app/Services/Payment/PaymentService.php', 'website/app/Http/Controllers/Account/PaymentController.php']))
        for entry in edits.values():
            self.assertTrue(entry['edits'])
            for edit in entry['edits']:
                self.assertEqual(edit['count'], 1)
                self.assertNotEqual(edit['old'], edit['new'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], ['servernet_app/app/Services/Cloud/RobotGpuAccess.php', 'servernet_app/app/Services/Billing/RobotGpuExpiry.php', 'servernet_app/app/Services/Cloud/RobotGpuOrders.php', 'servernet_app/app/Services/Cloud/HetznerRobotClient.php', 'servernet_app/app/Models/CloudInstance.php', 'servernet_app/app/Models/Invoice.php', 'servernet_app/app/Services/Billing/BankReceiptReviewer.php', 'servernet_app/app/Services/Billing/CloudRenewalPrice.php', 'servernet_app/app/Services/Billing/ComplimentaryServices.php', 'servernet_app/app/Services/Billing/UndeliveredRefund.php', 'servernet_app/app/Services/Cloud/CloudDeliveryWatch.php', 'servernet_app/app/Services/Cloud/CloudProvisioner.php', 'servernet_app/app/Services/Payment/CryptoIssuer.php', 'servernet_app/app/Services/Payment/CryptoReconciler.php', 'servernet_app/app/Services/Payment/PaymentService.php', 'servernet_app/app/Models/Service.php', 'servernet_app/app/Console/Commands/RunServiceLifecycle.php', 'servernet_app/app/Http/Controllers/Account/PaymentController.php'])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 10)
        self.assertEqual(sum(r['operation'] == 'overlay' for r in self.rows), 5)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_gex_lifecycle_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_gex_lifecycle_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_other_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)

    def test_refuse_remapping_and_reordering(self):
        for rows in (self.rows[::-1], self.rows[:-1]):
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
