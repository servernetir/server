"""Contract tests for the pinned renewal cost controls release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from renewal_cost_scope import RELEASE
from transaction import validate_transaction_scope


class RenewalCostScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(list(edits), ['website/app/Services/Billing/ProductInvoiceIssuer.php', 'website/app/Http/Controllers/OrderSummaryController.php'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/app/Services/Provisioning/HetznerStorageCosts.php',
            'servernet_app/app/Services/Provisioning/BackupCostGuard.php',
            'servernet_app/app/Services/Cloud/HourlyHold.php',
            'servernet_app/app/Services/Domain/DomainRenewalInvoicer.php',
            'servernet_app/app/Services/Billing/ProductInvoiceIssuer.php',
            'servernet_app/app/Services/Billing/RenewalTerms.php',
            'servernet_app/app/Services/Provisioning/StorageOrderReadiness.php',
            'servernet_app/app/Services/Provisioning/HetznerStorageProvisioner.php',
            'servernet_app/app/Http/Controllers/OrderSummaryController.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 6)

    def test_reject_drift_reorder_extra_file_or_sensitive_destination(self):
        for kind in ('hash', 'order', 'extra', 'route'):
            rows = deepcopy(self.rows)
            if kind == 'hash':
                rows[-1]['before'] = '0' * 64
            elif kind == 'order':
                rows.reverse()
            elif kind == 'extra':
                rows.append(dict(rows[0]))
            else:
                rows[0]['destination'] = 'servernet_app/routes/web.php'
            with self.assertRaisesRegex(ReleaseError, 'invalid_renewal_cost_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_renewal_cost_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_unpinned_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)
