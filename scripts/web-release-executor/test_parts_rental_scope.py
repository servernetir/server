"""Contract tests for the fixed parts rental release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from parts_rental_scope import RELEASE
from transaction import validate_transaction_scope


class PartsRentalScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(list(edits), [self.rows[-2]['source'], self.rows[-1]['source']])
        self.assertEqual([len(info['edits']) for info in edits.values()], [2, 1])

    def test_exact_files(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/lang/ar/parts-rental.php',
            'servernet_app/lang/az/parts-rental.php',
            'servernet_app/lang/en/parts-rental.php',
            'servernet_app/lang/fa/parts-rental.php',
            'servernet_app/lang/fr/parts-rental.php',
            'servernet_app/lang/ru/parts-rental.php',
            'servernet_app/lang/tr/parts-rental.php',
            'servernet_app/resources/views/partials/parts-rental.blade.php',
            'servernet_app/resources/views/pages/part-detail.blade.php',
            'servernet_app/resources/views/pages/parts-category.blade.php',
            'servernet_app/resources/views/pages/parts-index.blade.php',
            'servernet_app/resources/views/partials/hardware-assets.blade.php',
            'servernet_app/app/Http/Controllers/PartsShopController.php',
            'servernet_app/resources/views/pages/parts-compare.blade.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual([r['operation'] for r in self.rows], ['add'] * 8 + ['replace'] * 4 + ['overlay'] * 2)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_parts_rental_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_parts_rental_transaction_scope'):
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

    def test_registration_adds_only_the_reviewed_sections(self):
        import importlib.util
        spec = importlib.util.spec_from_file_location('rental_enrollment', self.root / 'enroll_installed.py')
        registration = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(registration)
        self.assertEqual(set(registration.ANCHORS), registration.CHANGED)
        for name, markers in registration.ANCHORS.items():
            reviewed = (Path(__file__).parent / name).read_bytes()
            for marker in markers:
                source = marker.encode()
                added = source.replace(b'sales_guide', b'parts_rental')
                self.assertEqual(reviewed.count(source + added), 1)
            with self.assertRaisesRegex(RuntimeError, 'unexpected_base'):
                registration.reviewed_additions(name, b'outdated', reviewed)
        with self.assertRaisesRegex(RuntimeError, 'unexpected_enrollment_scope'):
            registration.validate_scope({}, {})
        self.assertEqual(set(registration.AFTER), registration.CHANGED | registration.NEW)
