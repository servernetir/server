"""Contract tests for the fixed sales guide release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from sales_guide_scope import RELEASE
from transaction import validate_transaction_scope


class SalesGuideScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(list(edits), ['website/resources/views/layouts/site.blade.php'])
        self.assertEqual(len(edits[self.rows[-1]['source']]['edits']), 2)

    def test_exact_file(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/app/Support/SalesGuide.php',
            'servernet_app/lang/ar/sales-guide.php',
            'servernet_app/lang/az/sales-guide.php',
            'servernet_app/lang/en/sales-guide.php',
            'servernet_app/lang/fa/sales-guide.php',
            'servernet_app/lang/fr/sales-guide.php',
            'servernet_app/lang/ru/sales-guide.php',
            'servernet_app/lang/tr/sales-guide.php',
            'public_html/assets/css/sales-guide.css',
            'public_html/assets/js/sales-guide.js',
            'servernet_app/resources/views/partials/sales-guide.blade.php',
            'servernet_app/resources/views/pages/storage-catalog.blade.php',
            'servernet_app/resources/views/layouts/site.blade.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual([r['operation'] for r in self.rows], ['add'] * 11 + ['replace','overlay'])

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_sales_guide_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_sales_guide_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_other_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)

    def test_refuse_empty_and_duplicate(self):
        for rows in ([], self.rows + self.rows):
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
