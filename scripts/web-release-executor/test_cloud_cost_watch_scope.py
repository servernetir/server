"""Verify the immutable application scope and preserve all other profiles."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from cloud_cost_watch_scope import RELEASE
from transaction import validate_transaction_scope


class CloudCostWatchScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, self.edits = validate_metadata(self.manifest, overlays, self.enrolled)

    def test_exact_application_scope(self):
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(len(self.rows), 4)
        self.assertEqual({row['source']: row['operation'] for row in self.rows}, {
            'website/resources/views/admin/partials/cloud-cost-watch.blade.php': 'add',
            'website/app/Services/Cloud/CloudSuspensionAudit.php': 'replace',
            'website/app/Services/Finance/CloudCostWatch.php': 'add',
            'website/resources/views/admin/finance.blade.php': 'replace',
        })
        self.assertEqual(sorted(self.edits), [])
        for row in self.rows:
            self.assertEqual(row['destination'], 'servernet_app/' + row['source'][8:])

    def test_reject_both_scope_and_destination_changes(self):
        for field, value in [('before', '0'*64), ('after', '1'*64), ('destination', 'servernet_app/app/Other.php')]:
            rows = deepcopy(self.rows)
            rows[0][field] = value
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unreviewed': {}}), self.enrolled)
