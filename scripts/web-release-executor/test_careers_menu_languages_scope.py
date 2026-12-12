"""Offline contract checks for the exact Careers menu release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from careers_menu_languages_scope import RELEASE
from transaction import validate_transaction_scope


class CareersMenuLanguagesScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual(edits, {})

    def test_exact_careers_sequence(self):
        self.assertEqual([(r['operation'], r['destination']) for r in self.rows], [
            ('replace', 'servernet_app/config/careers.php'),
            ('replace', 'servernet_app/resources/views/pages/careers.blade.php'),
            ('replace', 'servernet_app/app/Support/PublicMenuPages.php'),
        ])
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[1]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_careers_menu_languages_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_careers_menu_languages_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata((root / 'manifest.json').read_bytes(), canonical({'unexpected': {}}), self.enrolled)
