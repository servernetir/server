import copy
import unittest
from pathlib import Path
from bundle import parse, profile, validate_metadata, validate_scope
from transaction import ReleaseError, validate_transaction_scope

ROOT = Path(__file__).resolve().parents[1] / 'releases/growth-consent-20261215'
RELEASE = 'growth-consent-20261215'


class GrowthConsentScopeTest(unittest.TestCase):
    def test_three_reviewed_replacements(self):
        rows, overlays = validate_metadata((ROOT/'manifest.json').read_bytes(),
            (ROOT/'reconciliation-overlays.json').read_bytes(), profile(RELEASE))
        self.assertEqual(len(rows), 3)
        self.assertEqual(overlays, {})
        self.assertEqual(len(validate_transaction_scope(rows, release=RELEASE)), 3)
        self.assertEqual(rows[0]['destination'], 'public_html/assets/js/growth-context.js')

    def test_new_path_and_hash_are_not_authorized(self):
        rows = parse((ROOT/'manifest.json').read_bytes())['files']
        for field in ('source', 'destination', 'before', 'after', 'operation'):
            changed = copy.deepcopy(rows)
            changed[0][field] = 'unreviewed'
            with self.assertRaises(ReleaseError):
                validate_scope(changed, profile(RELEASE))
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(changed, release=RELEASE)


if __name__ == '__main__':
    unittest.main()
