"""Contract tests for the fixed OTP fallback release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from otp_bale_scope import RELEASE
from transaction import validate_transaction_scope


class OtpBaleScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(set(edits), set(['website/app/Services/Otp/OtpService.php', 'website/app/Http/Controllers/Auth/RegisterController.php']))
        for entry in edits.values():
            self.assertTrue(entry['edits'])
            for edit in entry['edits']:
                self.assertEqual(edit['count'], 1)
                self.assertNotEqual(edit['old'], edit['new'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], ['servernet_app/lang/ar/auth_delivery.php', 'servernet_app/lang/az/auth_delivery.php', 'servernet_app/lang/en/auth_delivery.php', 'servernet_app/lang/fa/auth_delivery.php', 'servernet_app/lang/fr/auth_delivery.php', 'servernet_app/lang/ru/auth_delivery.php', 'servernet_app/lang/tr/auth_delivery.php', 'servernet_app/app/Services/Bale/BaleSafirSender.php', 'servernet_app/app/Services/Otp/OtpService.php', 'servernet_app/app/Services/Sms/N8nRelaySender.php', 'servernet_app/app/Http/Controllers/Auth/LoginController.php', 'servernet_app/app/Http/Controllers/Auth/RegisterController.php', 'servernet_app/resources/views/auth/login-code.blade.php', 'servernet_app/resources/views/auth/register/verify.blade.php'])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 5)
        self.assertEqual(sum(r['operation'] == 'overlay' for r in self.rows), 2)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_otp_bale_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_otp_bale_transaction_scope'):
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
