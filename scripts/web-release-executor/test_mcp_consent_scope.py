"""Grant setup is a two-file UI change with no edits to security policy."""
from pathlib import Path
import unittest

from bundle import ReleaseError, profile, validate_metadata, validate_scope
from mcp_consent_scope import RELEASE
from transaction import validate_transaction_scope


class McpConsentTest(unittest.TestCase):
    def test_exact_consent_files(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        config = profile(RELEASE)
        rows, overlays = validate_metadata((root / 'manifest.json').read_bytes(),
                                          (root / 'reconciliation-overlays.json').read_bytes(), config)
        self.assertEqual(overlays, {})
        self.assertEqual({row['source'] for row in rows}, {
            'website/resources/views/mcp-admin/provider.blade.php',
            'website/app/Http/Controllers/Mcp/ProviderLinkController.php',
        })
        validate_transaction_scope(rows, release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_scope(rows[:-1], config)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(rows[:-1], release=RELEASE)
