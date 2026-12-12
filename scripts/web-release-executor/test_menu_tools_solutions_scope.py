"""Offline contract checks for the exact tools and solutions release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from menu_tools_solutions_scope import RELEASE
from transaction import validate_transaction_scope


class MenuToolsSolutionsScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual(edits, {})

    def test_exact_public_pages(self):
        self.assertEqual(len(self.rows), 16)
        self.assertEqual(self.rows[3]['operation'], 'replace')
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[3]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_menu_tools_solutions_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_menu_tools_solutions_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_guide_cannot_be_installed_separately_or_at_another_path(self):
        guide = next(row for row in self.rows if row['source'].endswith('/tools-seo.php'))
        with self.assertRaises(ReleaseError):
            validate_transaction_scope([guide], release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(self.rows)
        rows = deepcopy(self.rows)
        rows[6]['destination'] = 'servernet_app/resources/content/other.php'
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata((root / 'manifest.json').read_bytes(), canonical({'unexpected': {}}), self.enrolled)
