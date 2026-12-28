"""Check every registered growth round without opening the application."""
import json
import unittest
from pathlib import Path

import bundle
import search_growth_scope as growth
import transaction


class SearchGrowthScopeTest(unittest.TestCase):
    def test_rounds_are_exact(self):
        self.assertTrue(growth.ROUNDS)
        stored = json.loads((Path(bundle.HERE) / growth.PROFILES).read_bytes())
        self.assertEqual(set(stored), set(growth.ROUNDS))
        for release in growth.ROUNDS:
            with self.subTest(release=release):
                folder = Path(bundle.HERE).parent / 'releases' / release
                profile = bundle.profile(release)
                manifest = (folder / 'manifest.json').read_bytes()
                overlays = (folder / 'reconciliation-overlays.json').read_bytes()
                rows = json.loads(manifest)['files']
                bundle.validate_metadata(manifest, overlays, profile)
                transaction.validate_transaction_scope(rows, release=release)
                for changed in (rows[1:], rows + rows[:1], [dict(rows[0], after='0' * 64), *rows[1:]]):
                    with self.assertRaises(bundle.ReleaseError):
                        bundle.validate_scope(changed, profile)
                    with self.assertRaises(transaction.ReleaseError):
                        transaction.validate_transaction_scope(changed, release=release)
                with self.assertRaises(bundle.ReleaseError):
                    bundle.validate_scope(rows, dict(profile, manifest_commit='0' * 40))
                with self.assertRaises(bundle.ReleaseError):
                    bundle.validate_metadata(manifest, b'{"extra":true}\n', profile)

    def test_overlay_edits_must_be_single_and_exact(self):
        edit = {'old': 'a', 'new': 'b', 'count': 1}
        entry = {'source_sha256': '0', 'proposed_sha256': '1', 'edits': [edit]}
        self.assertTrue(growth.valid_overlays({}))
        self.assertTrue(growth.valid_overlays({'x': entry}))
        for bad in (dict(entry, edits=[]), dict(entry, edits=[dict(edit, count=2)]),
                    dict(entry, edits=[dict(edit, new='a')]), {'edits': [edit]}):
            self.assertFalse(growth.valid_overlays({'x': bad}))


if __name__ == '__main__':
    unittest.main()
