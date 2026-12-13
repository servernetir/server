"""Contract tests for the pinned, domain, cloud and hosting motion release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from workspace_motion_scope import RELEASE
from transaction import validate_transaction_scope


class WorkspaceMotionScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(len(edits), 1)

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'public_html/assets/css/workspace-motion.css',
            'servernet_app/resources/views/account/cloud-server.blade.php',
            'servernet_app/resources/views/account/hosting.blade.php',
            'servernet_app/resources/views/account/domain-show.blade.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual([r['operation'] for r in self.rows], ['add','overlay','replace','replace'])
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 2)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_workspace_motion_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_workspace_motion_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_unpinned_overlays_rejected(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)
