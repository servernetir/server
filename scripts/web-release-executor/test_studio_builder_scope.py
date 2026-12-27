"""Check exact release metadata without opening the customer application."""
import json
import unittest
from pathlib import Path

import studio_builder_scope as builder
import bundle
import transaction


class StudioBuilderScopeTest(unittest.TestCase):
    def test_exact_metadata_and_transaction(self):
        folder = Path(__file__).resolve().parents[1] / 'releases' / builder.RELEASE
        profile = bundle.profile(builder.RELEASE)
        manifest = (folder / 'manifest.json').read_bytes()
        overlays = (folder / 'reconciliation-overlays.json').read_bytes()
        rows = json.loads(manifest)['files']
        self.assertEqual(len(rows), 12)
        self.assertEqual(bundle.sha(overlays), builder.OVERLAY_DIGEST)
        bundle.validate_metadata(manifest, overlays, profile)
        bundle.validate_scope(rows, profile)
        transaction.validate_transaction_scope(rows, release=builder.RELEASE)
        for changed in (rows[:1], rows[::-1], rows + rows[:1],
                        [dict(r, destination='public_html/assets/img/other.webp') if r['destination'] == builder.ART else r for r in rows],
                        [dict(rows[0], after='0' * 64), *rows[1:]]):
            with self.assertRaises(bundle.ReleaseError):
                bundle.validate_scope(changed, profile)
            with self.assertRaises(transaction.ReleaseError):
                transaction.validate_transaction_scope(changed, release=builder.RELEASE)
        with self.assertRaises(bundle.ReleaseError):
            bundle.validate_scope(rows, dict(profile, manifest_commit='0' * 40))
        with self.assertRaises(bundle.ReleaseError):
            bundle.validate_metadata(manifest, b'{"extra":true}\n', profile)
