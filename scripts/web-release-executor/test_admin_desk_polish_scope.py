"""Contract tests for the pinned admin workspace."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from admin_desk_polish_scope import RELEASE
from transaction import validate_transaction_scope


class AdminDeskPolishScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(edits, {})

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/app/Services/Marketing/EmailMarketingOverview.php',
            'servernet_app/app/Services/Marketing/EmailMarketingPreferences.php',
            'servernet_app/app/Services/Marketing/EmailMarketingCampaigns.php',
            'servernet_app/app/Services/CloudPhone/ReceptionCallRecovery.php',
            'servernet_app/app/Http/Controllers/Admin/CallHistoryController.php',
            'servernet_app/resources/views/admin/partials/call-history.blade.php',
            'servernet_app/resources/views/admin/partials/workspace-nav.blade.php',
            'servernet_app/resources/views/admin/partials/workspace-style.blade.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 7)
        self.assertEqual(sum(r['operation'] == 'overlay' for r in self.rows), 0)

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
                rows[0]['destination'] = 'servernet_app/routes/web.php'
            with self.assertRaisesRegex(ReleaseError, 'invalid_admin_desk_polish_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_admin_desk_polish_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_other_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)
