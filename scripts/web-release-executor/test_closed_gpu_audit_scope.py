from copy import deepcopy
from pathlib import Path
import unittest

from bundle import profile, validate_metadata
from closed_gpu_audit_scope import RELEASE, ROLLOUT, expected_profile, expected_rows
from release_operator import identity, approval_for
from transaction import ReleaseError, validate_transaction_scope


class ClosedGpuReleaseTest(unittest.TestCase):
    def setUp(self):
        release_dir = Path(__file__).resolve().parents[2] / 'scripts/releases' / RELEASE
        self.manifest = (release_dir / 'manifest.json').read_bytes()
        self.overlays = (release_dir / 'reconciliation-overlays.json').read_bytes()
        self.enrolled = profile(RELEASE)

    def test_exact_replacements_and_approval(self):
        rows, overlays = validate_metadata(self.manifest, self.overlays, self.enrolled)
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(rows, expected_rows())
        self.assertEqual(overlays, {})
        self.assertEqual(len(validate_transaction_scope(rows, release=RELEASE)), 2)
        plan = identity(self.enrolled, Path(RELEASE + '-' + '0' * 24), self.manifest, b'test', rows)
        self.assertEqual(plan['rollout_contract'], ROLLOUT)
        self.assertTrue(approval_for(plan, 'apply', 600, 2000000000)['closed_resource_audit_supplier_reads_only'])
        with self.assertRaises(ReleaseError):
            approval_for(plan | {'rollout_contract': 'changed'}, 'apply', 600, 2000000000)

    def test_reject_changed_preimage_scope_and_metadata(self):
        for field, value in [('before', '0' * 64), ('operation', 'add'), ('destination', 'servernet_app/app/Other.php')]:
            with self.subTest(field=field):
                rows = deepcopy(expected_rows())
                rows[0][field] = value
                with self.assertRaises(ReleaseError):
                    validate_transaction_scope(rows, release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(expected_rows()[1:], release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, self.overlays, self.enrolled | {'manifest_commit': '0' * 40})
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, b'{"unexpected":1}', self.enrolled)
