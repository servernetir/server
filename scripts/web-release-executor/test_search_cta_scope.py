import copy
import unittest
from pathlib import Path
from bundle import canonical, parse, profile, validate_metadata, validate_scope
from transaction import ReleaseError, validate_transaction_scope

ROOT = Path(__file__).resolve().parents[1] / 'releases/search-cta-20261215'
RELEASE = 'search-cta-20261215'


class SearchCtaScopeTest(unittest.TestCase):
    def test_exact_metadata_and_private_transaction(self):
        enrolled = profile(RELEASE)
        rows, overlays = validate_metadata((ROOT/'manifest.json').read_bytes(),
            (ROOT/'reconciliation-overlays.json').read_bytes(), enrolled)
        self.assertEqual(len(rows), 14)
        self.assertEqual(len(overlays), 6)
        self.assertEqual(len(validate_transaction_scope(rows, release=RELEASE)), 14)
        self.assertEqual(rows[0]['destination'], 'public_html/assets/js/growth-context.js')

    def test_modified_added_or_removed_rows_cannot_expand_scope(self):
        enrolled = profile(RELEASE)
        rows = parse((ROOT/'manifest.json').read_bytes())['files']
        for field in ('source', 'destination', 'before', 'after', 'operation'):
            changed = copy.deepcopy(rows)
            changed[-1][field] = 'unreviewed'
            with self.assertRaises(ReleaseError):
                validate_scope(changed, enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(changed, release=RELEASE)
        for changed in (rows[:-1], rows + [rows[-1]]):
            with self.assertRaises(ReleaseError):
                validate_scope(changed, enrolled)

    def test_overlay_bytes_cannot_be_substituted(self):
        enrolled = profile(RELEASE)
        changed = parse((ROOT/'reconciliation-overlays.json').read_bytes())
        next(iter(changed.values()))['edits'][0]['new'] += 'unreviewed'
        with self.assertRaises(ReleaseError):
            validate_metadata((ROOT/'manifest.json').read_bytes(), canonical(changed), enrolled)


if __name__ == '__main__':
    unittest.main()
