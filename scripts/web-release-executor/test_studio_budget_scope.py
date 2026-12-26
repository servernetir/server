"""Check exact release metadata without opening the customer application."""
import json
import unittest
from pathlib import Path

import studio_budget_scope as resume
import bundle
import transaction


class StudioBudgetScopeTest(unittest.TestCase):
    def test_exact_metadata_and_transaction(self):
        folder = Path(__file__).resolve().parents[1] / 'releases' / resume.RELEASE
        profile = bundle.profile(resume.RELEASE)
        manifest = (folder / 'manifest.json').read_bytes()
        overlays = (folder / 'reconciliation-overlays.json').read_bytes()
        rows = json.loads(manifest)['files']
        self.assertEqual(len(rows), 1)
        self.assertEqual(overlays, b'{}\n')
        bundle.validate_metadata(manifest, overlays, profile)
        bundle.validate_scope(rows, profile)
        transaction.validate_transaction_scope(rows, release=resume.RELEASE)
        for changed in ([], [dict(rows[0], destination='servernet_app/index.php')], rows + rows[:1],
                        [dict(rows[0], after='0' * 64), *rows[1:]]):
            with self.assertRaises(bundle.ReleaseError):
                bundle.validate_scope(changed, profile)
            with self.assertRaises(transaction.ReleaseError):
                transaction.validate_transaction_scope(changed, release=resume.RELEASE)
        with self.assertRaises(bundle.ReleaseError):
            bundle.validate_scope(rows, dict(profile, manifest_commit='0' * 40))
        with self.assertRaises(bundle.ReleaseError):
            bundle.validate_metadata(manifest, b'{"extra":true}\n', profile)
