"""Offline contract checks for the exact Python hosting release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from python_hosting_catalog_scope import RELEASE
from transaction import validate_transaction_scope


class PythonHostingCatalogScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual(list(edits), ['website/config/hosting.php'])
        self.assertEqual(len(edits['website/config/hosting.php']['edits']), 2)

    def test_exact_sixteen_source_rows(self):
        self.assertEqual(len(self.rows), 16)
        self.assertEqual(sum(row['operation'] == 'add' for row in self.rows), 8)
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[0]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_python_hosting_catalog_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_python_hosting_catalog_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata((root / 'manifest.json').read_bytes(), canonical({'unexpected': {}}), self.enrolled)
