"""Verify the immutable application scope and preserve all other profiles."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, reproduce, validate_metadata, validate_scope
from fleet_editorial_scope import RELEASE
from transaction import validate_transaction_scope


class FleetEditorialScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, self.edits = validate_metadata(self.manifest, overlays, self.enrolled)

    def test_exact_application_scope(self):
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(len(self.rows), 3)
        self.assertEqual({row['source']:row['operation'] for row in self.rows}, {
            'website/app/Services/EditorialPublication.php': 'replace',
            'website/app/Http/Controllers/Admin/FleetController.php': 'overlay',
            'website/resources/views/admin/fleet.blade.php': 'overlay',
        })

    def test_only_owned_role_guards(self):
        self.assertEqual(len(self.edits), 2)
        for entry in self.edits.values():
            with self.assertRaises(ReleaseError):
                reproduce(b'drift', entry)
            change, = entry['edits']
            self.assertIn('OWNED_ROLES', change['new'])
            self.assertIn('LEAKING_STATES', change['new'])
            self.assertNotIn('deleteServer', change['new'])
            self.assertNotIn('->save(', change['new'])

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
