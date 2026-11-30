"""Exercise assembly and fail-closed scope checks for the reviewed USDT packet."""

import tempfile
import unittest
from pathlib import Path

from assemble import assemble
from bundle import load_bundle, profile
from crypto_hosting_core_scope import CRYPTO_HOSTING_CORE_RELEASE, expected_rows
from transaction import ReleaseError, validate_transaction_scope


class CryptoHostingCoreScopeTest(unittest.TestCase):
    def test_reviewed_packet_assembles_and_round_trips(self):
        enrolled = profile(CRYPTO_HOSTING_CORE_RELEASE)
        with tempfile.TemporaryDirectory() as temp:
            capsule = Path(temp) / 'capsule'
            self.assertEqual(assemble(Path(__file__).resolve().parents[2], capsule, enrolled), 11)
            _, rows, overlays, blobs = load_bundle(capsule, enrolled)
            self.assertEqual(rows, expected_rows())
            self.assertEqual(len(overlays), 4)
            self.assertEqual(len(blobs), 11)
            self.assertEqual(len(validate_transaction_scope(rows, release=CRYPTO_HOSTING_CORE_RELEASE)), 11)

    def test_transaction_rejects_reordered_or_changed_destinations(self):
        rows = expected_rows()
        with self.assertRaisesRegex(ReleaseError, 'invalid_crypto_hosting_core_transaction_scope'):
            validate_transaction_scope(list(reversed(rows)), release=CRYPTO_HOSTING_CORE_RELEASE)
        rows[-1]['destination'] = 'servernet_app/app/Http/Middleware/ConsoleHost.php'
        with self.assertRaisesRegex(ReleaseError, 'invalid_crypto_hosting_core_transaction_scope'):
            validate_transaction_scope(rows, release=CRYPTO_HOSTING_CORE_RELEASE)
