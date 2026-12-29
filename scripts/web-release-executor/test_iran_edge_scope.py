"""Contract tests for the fixed Persian cloud object storage and CDN release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from iran_edge_scope import RELEASE
from transaction import validate_transaction_scope


class IranEdgeScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(set(edits), set(['website/routes/web.php', 'website/routes/console.php', 'website/resources/views/panel/layout.blade.php', 'website/resources/views/partials/server-menu.blade.php', 'website/resources/views/pages/storage-catalog.blade.php']))
        for entry in edits.values():
            self.assertTrue(entry['edits'])
            for edit in entry['edits']:
                self.assertEqual(edit['count'], 1)
                self.assertNotEqual(edit['old'], edit['new'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], ['servernet_app/routes/web.php', 'servernet_app/routes/console.php', 'servernet_app/resources/views/panel/layout.blade.php', 'servernet_app/resources/views/partials/server-menu.blade.php', 'servernet_app/resources/views/pages/storage-catalog.blade.php', 'servernet_app/app/Console/Commands/ReconcileIranEdge.php', 'servernet_app/app/Http/Controllers/Account/IranEdgeController.php', 'servernet_app/app/Models/IranEdgeOrder.php', 'servernet_app/app/Services/Cloud/IranCdnApi.php', 'servernet_app/app/Services/Cloud/IranEdgeAlias.php', 'servernet_app/app/Services/Cloud/IranEdgeGateway.php', 'servernet_app/app/Services/Cloud/IranEdgeSales.php', 'servernet_app/app/Services/Cloud/IranObjectsApi.php', 'servernet_app/config/iran_edge.php', 'servernet_app/resources/views/account/iran-edge-show.blade.php', 'servernet_app/resources/views/account/iran-edge.blade.php', 'servernet_app/resources/views/pages/iran-edge.blade.php', 'servernet_app/resources/views/partials/iran-edge-links.blade.php', 'servernet_app/resources/views/partials/iran-edge-status.blade.php', 'servernet_app/resources/views/partials/iran-edge-style.blade.php', 'servernet_app/routes/iran-edge.php'])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'add' for r in self.rows), 16)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 0)
        self.assertEqual(sum(r['operation'] == 'overlay' for r in self.rows), 5)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_iran_edge_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_iran_edge_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_other_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)

    def test_refuse_remapping_and_reordering(self):
        cases = [self.rows + self.rows, self.rows[:-1]]
        if len(self.rows) > 1:
            cases.append(self.rows[::-1])
        for rows in cases:
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
