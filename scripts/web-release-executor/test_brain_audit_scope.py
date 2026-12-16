import json
import unittest
from pathlib import Path

from bundle import (BRAIN_AUDIT_RELEASE, BRAIN_AUDIT_PATHS, ReleaseError, canonical, profile,
                    reproduce, sha, validate_metadata)
from release_operator import BRAIN_AUDIT_INERT_ROLLOUT, approval_for, identity


ROOT = Path(__file__).resolve().parents[2]
FOLDER = ROOT/'scripts/releases'/BRAIN_AUDIT_RELEASE


class BrainAuditScopeTests(unittest.TestCase):
    def setUp(self):
        self.pins = profile(BRAIN_AUDIT_RELEASE)
        self.manifest = (FOLDER/'manifest.json').read_bytes()
        self.overlays = (FOLDER/'reconciliation-overlays.json').read_bytes()

    def test_exact_scope_and_reversible_append(self):
        rows, overlays = validate_metadata(self.manifest, self.overlays, self.pins)
        self.assertEqual([(r['source'], r['destination'], r['operation']) for r in rows], list(BRAIN_AUDIT_PATHS))
        # Use the exact route that existed at the pinned Brain release, independent of later OAuth work.
        route = (Path(__file__).parent/'fixtures/brain-audit-mcp-admin.php.txt').read_bytes()
        self.assertEqual(sha(route), self.pins['git_blobs'][-1]['sha256'])
        candidate = reproduce(route, overlays[rows[-1]['source']])
        self.assertTrue(candidate.startswith(route))
        self.assertEqual(candidate.count(b'/api/servernet-brain/v1/audit'), 1)
        self.assertEqual(sha(candidate), rows[-1]['after'])

    def test_does_not_admit_additional_destinations(self):
        mod = json.loads(self.manifest)
        mod['files'][0]['destination'] = 'servernet_app/.env'
        data = canonical(mod)
        with self.assertRaisesRegex(ReleaseError, 'unexpected_brain_audit_scope'):
            validate_metadata(data, self.overlays, self.pins | {'manifest_sha256': sha(data)})

    def test_overlay_cannot_replace_existing_middleware(self):
        mod = json.loads(self.overlays)
        mod[BRAIN_AUDIT_PATHS[-1][0]]['edits'][0]['new'] = 'unauthorized replacement'
        data = canonical(mod)
        with self.assertRaisesRegex(ReleaseError, 'unexpected_brain_audit_overlay'):
            validate_metadata(self.manifest, data, self.pins | {'overlay_sha256': sha(data)})

    def test_drift_stops_before_patch(self):
        rows, overlays = validate_metadata(self.manifest, self.overlays, self.pins)
        with self.assertRaisesRegex(ReleaseError, 'overlay_preimage_mismatch'):
            reproduce(b'<?php /* unrelated live revision */', overlays[rows[-1]['source']])

    def test_owner_approval_has_inert_install_contract(self):
        rows, _ = validate_metadata(self.manifest, self.overlays, self.pins)
        plan = identity(self.pins, Path(BRAIN_AUDIT_RELEASE+'-'+'0'*24), self.manifest, b'test-only', rows)
        self.assertEqual(plan['rollout_contract'], BRAIN_AUDIT_INERT_ROLLOUT)
        approved = approval_for(plan, 'apply', 600, 2000000000)
        self.assertFalse(approved['activation_included'])
        self.assertTrue(approved['brain_audit_credentials_unconfigured_and_worker_disabled_confirmed_by_owner'])
        self.assertIn('plan_sha256', approved)
        with self.assertRaisesRegex(ReleaseError, 'invalid_brain_audit_rollout'):
            approval_for(plan | {'rollout_contract': 'unrelated release'}, 'apply', 600, 2000000000)


if __name__ == '__main__':
    unittest.main()
