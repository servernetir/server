"""Contract tests for the pinned, source-only finance release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from finance_center_scope import RELEASE
from transaction import validate_transaction_scope


class FinanceCenterScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(edits, {})

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/app/Services/Finance/FinanceControlCenter.php',
            'servernet_app/lang/fa/finance_center.php',
            'servernet_app/lang/en/finance_center.php',
            'servernet_app/lang/tr/finance_center.php',
            'servernet_app/lang/fr/finance_center.php',
            'servernet_app/lang/ar/finance_center.php',
            'servernet_app/lang/ru/finance_center.php',
            'servernet_app/lang/az/finance_center.php',
            'public_html/assets/css/finance-center.css',
            'public_html/assets/js/finance-center.js',
            'servernet_app/resources/views/admin/partials/finance-navigation.blade.php',
            'servernet_app/resources/views/admin/partials/finance-exchange.blade.php',
            'servernet_app/resources/views/admin/partials/finance-compare.blade.php',
            'servernet_app/resources/views/admin/partials/finance-center.blade.php',
            'servernet_app/resources/views/admin/transactions.blade.php',
            'servernet_app/resources/views/admin/bank-transfers.blade.php',
            'servernet_app/resources/views/admin/wallet-refunds.blade.php',
            'servernet_app/resources/views/admin/accounting.blade.php',
            'servernet_app/resources/views/admin/bank-reconciliation.blade.php',
            'servernet_app/resources/views/admin/snapppay.blade.php',
            'servernet_app/resources/views/admin/reports.blade.php',
            'servernet_app/app/Http/Controllers/Admin/FinanceController.php',
            'servernet_app/resources/views/admin/finance.blade.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 9)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_finance_center_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_finance_center_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_no_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)
