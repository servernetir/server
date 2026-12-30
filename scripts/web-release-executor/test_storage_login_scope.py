"""Contract tests for the fixed storage login release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from storage_login_scope import RELEASE
from transaction import validate_transaction_scope


class StorageLoginScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(edits, {})

    def test_exact_files(self):
        self.assertEqual([r['destination'] for r in self.rows], ['servernet_app/app/Http/Middleware/ConsoleHost.php'])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual([r['operation'] for r in self.rows], ['replace'])

    def test_reject_drift_source_extra_file_or_sensitive_destination(self):
        for kind in ('hash', 'source', 'extra', 'route'):
            rows = deepcopy(self.rows)
            if kind == 'hash':
                rows[-1]['before'] = '0' * 64
            elif kind == 'source':
                rows[0]['source'] = 'website/app/Http/Middleware/SetLocale.php'
            elif kind == 'extra':
                rows.append(dict(rows[0]))
            else:
                rows[0]['destination'] = 'servernet_app/routes/other.php'
            with self.assertRaisesRegex(ReleaseError, 'invalid_storage_login_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_storage_login_transaction_scope'):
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
        spec = importlib.util.spec_from_file_location('storage_login_enrollment', self.root / 'enroll_installed.py')
        registration = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(registration)
        self.assertEqual(set(registration.ANCHORS), registration.CHANGED)
        for name, markers in registration.ANCHORS.items():
            reviewed = (Path(__file__).parent / name).read_bytes()
            for marker in markers:
                source = marker.encode()
                added = source.replace(b'parts_rental', b'storage_login')
                self.assertEqual(reviewed.count(source + added), 1)
            with self.assertRaisesRegex(RuntimeError, 'unexpected_base'):
                registration.reviewed_additions(name, b'outdated', reviewed)
        with self.assertRaisesRegex(RuntimeError, 'unexpected_enrollment_scope'):
            registration.validate_scope({}, {})
        self.assertEqual(set(registration.AFTER), registration.CHANGED | registration.NEW)
