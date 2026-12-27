import copy
import unittest
from pathlib import Path
from bundle import ReleaseError, profile, validate_metadata
from transaction import validate_transaction_scope
import license_studio_scope as scope


class SelectorReleaseTest(unittest.TestCase):
    def test_exact_scope_required_for_artwork(self):
        directory = Path(__file__).resolve().parents[1] / 'releases' / scope.RELEASE
        cfg = profile(scope.RELEASE)
        manifest = (directory / 'manifest.json').read_bytes()
        rows, overlays = validate_metadata(manifest, b'{}\n', cfg)
        self.assertEqual(len(rows), 16)
        self.assertFalse(overlays)
        self.assertEqual({row['destination'] for row in rows if row['destination'].endswith('.webp')}, scope.ART)
        validate_transaction_scope(rows, release=scope.RELEASE)
        for replacement in ('public_html/assets/img/other.webp', 'servernet_app/routes/web.php'):
            changed = copy.deepcopy(rows)
            changed[10]['destination'] = replacement
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(changed, release=scope.RELEASE)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(rows[:-1], release=scope.RELEASE)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(rows[10:12])
