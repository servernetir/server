import copy
import importlib.util
import json
import unittest
from pathlib import Path

from bundle import ReleaseError, profile, validate_metadata
from community_backend_scope import ROUTE_FIX_RELEASE
from transaction import validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]
DIR = ROOT / 'scripts/releases' / ROUTE_FIX_RELEASE


class CommunityRouteFixScopeTest(unittest.TestCase):
    def test_single_overlay_drops_only_the_birthday_middleware(self):
        manifest = (DIR / 'manifest.json').read_bytes()
        overlays = (DIR / 'reconciliation-overlays.json').read_bytes()
        rows, _ = validate_metadata(manifest, overlays, profile(ROUTE_FIX_RELEASE))
        self.assertEqual(len(validate_transaction_scope(rows, release=ROUTE_FIX_RELEASE)), 1)
        changed = copy.deepcopy(rows)
        changed[0]['destination'] = 'servernet_app/routes/api.php'
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(changed, release=ROUTE_FIX_RELEASE)
        edit = json.loads(overlays)['website/routes/web.php']['edits'][0]
        self.assertIn('PrepareBirthdayReward', edit['old'])
        self.assertNotIn('PrepareBirthdayReward', edit['new'])
        self.assertEqual(edit['old'].replace('\\App\\Http\\Middleware\\PrepareBirthdayReward::class, ', ''), edit['new'])

    def test_enrollment_only_adds_the_fixed_profile(self):
        spec = importlib.util.spec_from_file_location('route_fix_enroll', DIR / 'enroll_profile.py')
        helper = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(helper)
        helper.validate_scope(helper.BEFORE | {'bundle.py': '1' * 64}, helper.BEFORE | {'bundle.py': '1' * 64} | helper.AFTER)
        import hashlib
        for name, digest in helper.AFTER.items():
            self.assertEqual(hashlib.sha256((Path(__file__).parent / name).read_bytes()).hexdigest(), digest)


if __name__ == '__main__':
    unittest.main()
