"""Contract tests for the fixed VPS plan picker release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from vps_picker_scope import RELEASE
from transaction import validate_transaction_scope


class VpsPickerScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(edits, {})

    def test_exact_file(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/lang/ar/vps-picker.php',
            'servernet_app/lang/az/vps-picker.php',
            'servernet_app/lang/en/vps-picker.php',
            'servernet_app/lang/fa/vps-picker.php',
            'servernet_app/lang/fr/vps-picker.php',
            'servernet_app/lang/ru/vps-picker.php',
            'servernet_app/lang/tr/vps-picker.php',
            'public_html/assets/css/hourly-explorer.css',
            'public_html/assets/css/vps-catalog.css',
            'public_html/assets/js/hourly-explorer.js',
            'public_html/assets/js/vps-catalog.js',
            'servernet_app/resources/views/partials/hourly-calculator.blade.php',
            'servernet_app/resources/views/partials/vps-plan-table.blade.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual([r['operation'] for r in self.rows], ['add'] * 7 + ['replace'] * 6)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_vps_picker_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_vps_picker_transaction_scope'):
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
