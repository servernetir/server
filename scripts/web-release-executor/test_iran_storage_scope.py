"""Contract tests for the fixed Persian cloud workspace release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from iran_storage_scope import RELEASE
from transaction import validate_transaction_scope


class IranStorageScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(set(edits), set([]))
        for entry in edits.values():
            self.assertTrue(entry['edits'])
            for edit in entry['edits']:
                self.assertEqual(edit['count'], 1)
                self.assertNotEqual(edit['old'], edit['new'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], ['servernet_app/app/Console/Commands/ReconcileIranDisks.php', 'servernet_app/app/Http/Controllers/Account/IranCloudActivityController.php', 'servernet_app/app/Http/Controllers/Account/IranDiskController.php', 'servernet_app/app/Models/IranDiskOrder.php', 'servernet_app/app/Services/Cloud/ArvanReinstall.php', 'servernet_app/app/Services/Cloud/IranDiskApi.php', 'servernet_app/app/Services/Cloud/IranDiskSales.php', 'servernet_app/app/Services/Customer/CloudPublicLabel.php', 'servernet_app/app/Services/Customer/PersianCloudSales.php', 'servernet_app/config/iran_disk.php', 'servernet_app/resources/views/account/partials/iran-disk.blade.php', 'servernet_app/resources/views/account/partials/iran-workspace.blade.php', 'servernet_app/resources/views/partials/iran-vps-picker.blade.php'])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 0)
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
                rows[0]['destination'] = 'servernet_app/routes/other.php'
            with self.assertRaisesRegex(ReleaseError, 'invalid_iran_storage_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_iran_storage_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_other_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)

    def test_refuse_remapping_and_reordering(self):
        for rows in (self.rows + self.rows, self.rows[:-1]):
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
