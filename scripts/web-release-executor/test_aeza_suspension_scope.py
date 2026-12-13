"""Contract tests for the pinned Aeza suspension release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from aeza_suspension_scope import RELEASE
from transaction import validate_transaction_scope


class AezaSuspensionScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(set(edits), {r['source'] for r in self.rows if r['operation'] == 'overlay'})

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/lang/fa/cloud-order.php',
            'servernet_app/lang/en/cloud-order.php',
            'servernet_app/lang/tr/cloud-order.php',
            'servernet_app/lang/az/cloud-order.php',
            'servernet_app/lang/ar/cloud-order.php',
            'servernet_app/lang/ru/cloud-order.php',
            'servernet_app/lang/fr/cloud-order.php',
            'servernet_app/resources/views/account/partials/cloud-order-issue.blade.php',
            'servernet_app/app/Services/Cloud/AezaLifecycleReview.php',
            'servernet_app/app/Services/Cloud/CloudOrderIssue.php',
            'servernet_app/app/Http/Controllers/Account/CloudServerController.php',
            'servernet_app/app/Services/Cloud/CloudProvisioner.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 10)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_aeza_suspension_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_aeza_suspension_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_unpinned_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)
