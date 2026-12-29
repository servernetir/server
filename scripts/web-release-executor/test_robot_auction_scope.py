"""Contract tests for the fixed dedicated catalogue release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from robot_auction_scope import RELEASE
from transaction import validate_transaction_scope


class RobotAuctionScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(set(edits), set(['website/app/Models/CloudPlan.php', 'website/app/Models/Service.php', 'website/app/Services/Billing/UndeliveredRefund.php', 'website/app/Services/Cloud/CloudProvisioner.php', 'website/public/assets/css/server-menu.css', 'website/app/Http/Controllers/CatalogController.php', 'website/app/Http/Controllers/CloudCatalogController.php', 'website/app/Http/Controllers/SiteController.php', 'website/app/Services/ServerMenu.php', 'website/resources/views/pages/hosting.blade.php', 'website/routes/console.php', 'website/routes/web.php']))
        for entry in edits.values():
            self.assertTrue(entry['edits'])
            for edit in entry['edits']:
                self.assertEqual(edit['count'], 1)
                self.assertNotEqual(edit['old'], edit['new'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], ['servernet_app/app/Services/Cloud/RobotCpuTransport.php', 'servernet_app/app/Services/Cloud/RobotCpuOrders.php', 'servernet_app/app/Services/Cloud/RobotFulfillment.php', 'servernet_app/app/Http/Controllers/RobotAuctionController.php', 'servernet_app/app/Services/Cloud/RobotAuction.php', 'servernet_app/app/Support/RobotAuctionCopy.php', 'servernet_app/lang/ar/server-menu.php', 'servernet_app/lang/az/server-menu.php', 'servernet_app/lang/en/server-menu.php', 'servernet_app/lang/fa/server-menu.php', 'servernet_app/lang/fr/server-menu.php', 'servernet_app/lang/ru/server-menu.php', 'servernet_app/lang/tr/server-menu.php', 'servernet_app/app/Http/Middleware/PageCache.php', 'servernet_app/app/Models/CloudPlan.php', 'servernet_app/app/Models/Service.php', 'servernet_app/app/Services/Billing/UndeliveredRefund.php', 'servernet_app/app/Services/Cloud/CloudProvisioner.php', 'servernet_app/app/Services/Cloud/HetznerRobotClient.php', 'servernet_app/app/Services/Cloud/RobotGpuCatalog.php', 'public_html/assets/css/server-menu.css', 'servernet_app/app/Http/Controllers/CatalogController.php', 'servernet_app/app/Http/Controllers/CloudCatalogController.php', 'servernet_app/app/Http/Controllers/SiteController.php', 'servernet_app/app/Services/ServerMenu.php', 'servernet_app/resources/views/dedicated-auction.blade.php', 'servernet_app/resources/views/pages/hosting.blade.php', 'servernet_app/resources/views/partials/robot-auction-teaser.blade.php', 'servernet_app/resources/views/partials/server-menu.blade.php', 'servernet_app/resources/views/robot-confirm.blade.php', 'servernet_app/routes/console.php', 'servernet_app/routes/web.php'])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 11)
        self.assertEqual(sum(r['operation'] == 'overlay' for r in self.rows), 12)

    def test_reject_drift_source_extra_file_or_sensitive_destination(self):
        for kind in ('hash', 'source', 'extra', 'route'):
            rows = deepcopy(self.rows)
            if kind == 'hash':
                rows[-1]['before'] = '0' * 64
            elif kind == 'source':
                rows[0]['source'] = 'website/public/other.css'
            elif kind == 'extra':
                rows.append(dict(rows[0]))
            else:
                rows[0]['destination'] = 'servernet_app/routes/other.php'
            with self.assertRaisesRegex(ReleaseError, 'invalid_robot_auction_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope' if kind == 'extra' else 'invalid_robot_auction_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_other_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)

    def test_refuse_remapping_and_reordering(self):
        for rows in (self.rows[::-1], self.rows[:-1]):
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
