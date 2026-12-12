"""Offline contract checks for the exact Storage Box staff preview release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from storage_box_preview_scope import RELEASE
from transaction import validate_transaction_scope


class StorageBoxPreviewScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual(set(edits), {r["source"] for r in self.rows if r["operation"] == "overlay"})
        self.assertEqual(len(edits), 0)

    def test_exact_storage_preview_files(self):
        self.assertEqual(len(self.rows), 8)
        self.assertEqual({row['operation'] for row in self.rows}, {'replace'})
        self.assertEqual({row['destination'] for row in self.rows[:-1]},
                         {f'servernet_app/lang/{language}/storage-access.php' for language in 'fa en tr az ru fr ar'.split()})
        self.assertEqual(self.rows[-1]['destination'], 'servernet_app/resources/views/account/partials/row-other.blade.php')
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[0]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_storage_box_preview_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_storage_box_preview_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata((root / 'manifest.json').read_bytes(), canonical({'unexpected': {}}), self.enrolled)
