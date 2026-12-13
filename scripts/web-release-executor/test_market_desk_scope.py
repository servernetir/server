"""Contract tests for the pinned hosting market desk release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from market_desk_scope import RELEASE
from transaction import validate_transaction_scope


class MarketDeskScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(list(edits), ['website/app/Providers/AppServiceProvider.php'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/app/Services/HostingMarket/MarketReports.php',
            'servernet_app/app/Services/HostingMarket/MarketSources.php',
            'servernet_app/app/Http/Controllers/Admin/HostingMarketController.php',
            'servernet_app/lang/ar/market.php',
            'servernet_app/lang/az/market.php',
            'servernet_app/lang/ru/market.php',
            'servernet_app/lang/fr/market.php',
            'servernet_app/lang/en/market.php',
            'servernet_app/lang/fa/market.php',
            'servernet_app/lang/tr/market.php',
            'servernet_app/resources/views/admin/hosting-market.blade.php',
            'servernet_app/resources/views/admin/partials/market-desk.blade.php',
            'servernet_app/resources/views/admin/partials/market-filter.blade.php',
            'servernet_app/resources/views/admin/partials/market-style.blade.php',
            'servernet_app/routes/hosting-market.php',
            'servernet_app/app/Console/Commands/CollectHostingMarket.php',
            'servernet_app/app/Providers/AppServiceProvider.php',
            'servernet_app/resources/views/admin/products.blade.php',
            'servernet_app/resources/views/admin/servers.blade.php',
            'servernet_app/resources/views/admin/layout.blade.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 3)

    def test_reject_drift_reorder_extra_file_or_sensitive_destination(self):
        for kind in ('hash', 'order', 'extra', 'route'):
            rows = deepcopy(self.rows)
            if kind == 'hash':
                rows[-1]['before'] = '0' * 64
            elif kind == 'order':
                rows.reverse()
            elif kind == 'extra':
                rows.append(dict(rows[0]))
            else:
                rows[0]['destination'] = 'servernet_app/routes/web.php'
            with self.assertRaisesRegex(ReleaseError, 'invalid_market_desk_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_market_desk_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_unpinned_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)
