"""Verify the immutable application scope and preserve all other profiles."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, reproduce, validate_metadata, validate_scope
from incident_reliability_scope import RELEASE
from transaction import validate_transaction_scope


class IncidentReliabilityScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, self.edits = validate_metadata(self.manifest, overlays, self.enrolled)

    def test_exact_application_scope(self):
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(len(self.rows), 7)
        self.assertEqual([r['operation'] for r in self.rows].count('replace'), 6)
        self.assertEqual(list(self.edits), ['website/app/Services/Cloud/AezaClient.php'])
        self.assertTrue(all(r['destination'].startswith(('servernet_app/app/', 'servernet_app/resources/views/admin/')) for r in self.rows))

    def test_only_one_terminal_verification_overlay(self):
        entry = next(iter(self.edits.values()))
        edit, = entry['edits']
        self.assertTrue(edit['new'].endswith(edit['old']))
        self.assertEqual(edit['new'].count('serverStatus($ref)'), 1)
        self.assertIn('identity_verified', edit['new'])
        self.assertNotIn('->req(', edit['new'])
        with self.assertRaises(ReleaseError):
            reproduce(b'drift', entry)

    def test_reject_both_scope_and_destination_changes(self):
        for field, value in [('before', '0'*64), ('after', '1'*64), ('destination', 'servernet_app/app/Other.php')]:
            rows = deepcopy(self.rows)
            rows[0][field] = value
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({}), self.enrolled)
