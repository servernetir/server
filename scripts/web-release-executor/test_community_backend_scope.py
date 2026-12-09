"""Exercise the closed, fixed backend release without a provider connection or financial operation."""
import copy
import hashlib
import importlib.util
import unittest
from pathlib import Path

from assemble import MAX_BLOB, integration_blob
from bundle import ReleaseError, canonical, profile, validate_metadata
from community_backend_scope import RELEASE
from transaction import validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]
PACKAGE = ROOT / 'scripts/releases' / RELEASE


class CommunityBackendScopeTest(unittest.TestCase):
    def test_exact_sources_and_public_route_dependency(self):
        enrolled = profile(RELEASE)
        manifest, overlays = [(PACKAGE / name).read_bytes() for name in ('manifest.json', 'reconciliation-overlays.json')]
        rows, _ = validate_metadata(manifest, overlays, enrolled)
        self.assertEqual(len(validate_transaction_scope(rows, release=RELEASE)), 18)
        self.assertEqual(rows[-1]['before'], '7f61eafd2f1bde48da555782fcecd834b6d7decf3697ed00b6bb341367c8b469')
        for entry in enrolled['git_blobs']:
            data = integration_blob(ROOT, enrolled['git_source_commit'], entry['source'], MAX_BLOB)
            self.assertEqual(hashlib.sha256(data).hexdigest(), entry['sha256'])
        for rejected in (rows[:-1], list(reversed(rows))):
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rejected, release=RELEASE)
        changed = copy.deepcopy(rows)
        changed[0]['destination'] = 'servernet_app/.env'
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(changed, release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_metadata(manifest, canonical({}), enrolled)

    def test_enrollment_preserves_public_operator_and_all_existing_profiles(self):
        spec = importlib.util.spec_from_file_location('community_backend_enrollment', PACKAGE / 'enroll_profile.py')
        enrollment = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(enrollment)
        before = dict(enrollment.BEFORE)
        before['retained-profile.json'] = '3' * 64
        after = before | enrollment.AFTER
        enrollment.validate_scope(before, after)
        for name, digest in enrollment.AFTER.items():
            self.assertEqual(hashlib.sha256(integration_blob(ROOT, '1a86584d8c895976c45dc449d824504c7524946a', 'scripts/web-release-executor/' + name, MAX_BLOB)).hexdigest(), digest)
        after['retained-profile.json'] = '4' * 64
        with self.assertRaises(RuntimeError):
            enrollment.validate_scope(before, after)
