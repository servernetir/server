"""Checks for the fixed MCP release, including a live-only route reconciliation."""
import copy
from pathlib import Path
import unittest

from bundle import ReleaseError, profile, validate_metadata, validate_scope
from mcp_integrations_scope import RELEASE
from transaction import validate_transaction_scope


class McpIntegrationsReleaseTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.config = profile(RELEASE)
        self.rows, self.overlays = validate_metadata(
            (root / 'manifest.json').read_bytes(),
            (root / 'reconciliation-overlays.json').read_bytes(),
            self.config)

    def test_only_reviewed_runtime_files(self):
        self.assertEqual(len(self.rows), 23)
        self.assertEqual(list(self.overlays), ['website/routes/mcp-admin.php'])
        for row in self.rows:
            self.assertTrue(row['destination'].startswith('servernet_app/'))
            self.assertTrue(row['destination'].endswith('.php'))
            self.assertNotIn('storage/', row['destination'])
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_other_file_or_digest_or_reordering_rejected(self):
        for rows in [self.rows[:-1], list(reversed(self.rows)), copy.deepcopy(self.rows)]:
            if rows == self.rows:
                rows[0]['after'] = '0' * 64
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.config)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
