"""Offline contract checks for the exact header navigation release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from header_drawer_parity_scope import RELEASE
from transaction import validate_transaction_scope


class HeaderDrawerParityScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual(list(edits), ['website/resources/views/partials/header.blade.php'])
        self.assertEqual(len(edits[self.rows[-1]['source']]['edits']), 3)

    def test_exact_public_menu_page_sequence(self):
        self.assertEqual([(r['operation'], r['destination']) for r in self.rows], [
            *(('add', f'servernet_app/lang/{locale}/header_nav.php') for locale in ('fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar')),
            ('overlay', 'servernet_app/resources/views/partials/header.blade.php'),
        ])
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[-1]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_header_drawer_parity_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_header_drawer_parity_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata((root / 'manifest.json').read_bytes(), canonical({'unexpected': {}}), self.enrolled)


if __name__ == '__main__':
    unittest.main()
