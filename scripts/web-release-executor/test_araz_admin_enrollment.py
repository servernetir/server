"""Reject attempts to widen the single reviewed owner-dashboard navigation release."""
import copy
import json
from pathlib import Path
import os
import shutil
import subprocess
import sys
from tempfile import TemporaryDirectory
import unittest

from araz_admin_scope import (
    ARAZ_ADMIN_RELEASE as RELEASE, ARAZ_ADMIN_ROLLOUT, expected_profile,
    expected_rows, expected_overlays,
)
from bundle import canonical, profile, sha, validate_metadata
from release_operator import identity, approval_for
from transaction import ReleaseError, validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]
FOLDER = ROOT / 'scripts/releases' / RELEASE


class ArazAdminEnrollmentTest(unittest.TestCase):
    def setUp(self):
        self.profile = profile(RELEASE)
        self.manifest = (FOLDER/'manifest.json').read_bytes()
        self.overlays = (FOLDER/'reconciliation-overlays.json').read_bytes()

    def test_exact_metadata_and_one_owner_link_overlay(self):
        rows, overlays = validate_metadata(self.manifest, self.overlays, self.profile)
        self.assertEqual(self.profile, expected_profile())
        self.assertEqual(rows, expected_rows())
        self.assertEqual(overlays, expected_overlays())
        self.assertFalse(json.loads(self.manifest)['deployment_authorized'])
        self.assertEqual(len(validate_transaction_scope(rows, release=RELEASE)), 8)

    def test_destination_operations_and_hashes_cannot_be_changed(self):
        row, *rest = expected_rows()
        for change in ({'destination':'servernet_app/routes/web.php'},
                       {'before':'0'*64}, {'after':'1'*64}, {'operation':'replace'}):
            rows = [row | change, *rest]
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
            with self.assertRaises(ReleaseError):
                validate_metadata(canonical(json.loads(self.manifest) | {'files':rows}), self.overlays, self.profile)
        for rows in ([], [row, row]):
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)

    def test_repinning_cannot_introduce_an_extra_change_or_url(self):
        overlays = copy.deepcopy(expected_overlays())
        entry = next(iter(overlays.values()))
        entry['edits'][0]['new'] = entry['edits'][0]['new'].replace('araz.servernet.cloud', 'other.invalid')
        raw = canonical(overlays)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, raw, self.profile)
        with self.assertRaisesRegex(ReleaseError, 'unexpected_araz_admin_profile'):
            validate_metadata(self.manifest, raw, self.profile | {'overlay_sha256':sha(raw)})

    def test_signed_and_delegated_plans_keep_the_rollout_contract(self):
        plan = identity(self.profile, Path(RELEASE+'-'+'1'*24), self.manifest,
                        b'fixture-key', expected_rows())
        self.assertEqual(plan['rollout_contract'], ARAZ_ADMIN_ROLLOUT)
        self.assertFalse(plan['activation_included'])
        approval = approval_for(plan, 'apply', 600, 2000000000)
        self.assertTrue(approval['owner_only_dashboard_link_preserve_live_layout_confirmed_by_owner'])
        with self.assertRaisesRegex(ReleaseError, 'invalid_araz_admin_rollout'):
            approval_for(plan | {'rollout_contract':'changed'}, 'apply', 600, 2000000000)

    def test_installer_imports_never_add_bytecode_to_the_catalog(self):
        with TemporaryDirectory() as tmp:
            operator = Path(tmp)/'operator'
            shutil.copytree(Path(__file__).parent, operator,
                            ignore=shutil.ignore_patterns('__pycache__', 'test_*'))
            env = dict(os.environ)
            env.pop('PYTHONDONTWRITEBYTECODE', None)
            code = ("import sys,runpy; assert not sys.dont_write_bytecode; "
                    f"runpy.run_path({str(FOLDER/'install_operator.py')!r},run_name='fixture'); "
                    f"sys.path.insert(0,{str(operator)!r}); import transaction")
            result = subprocess.run([sys.executable, '-c', code], env=env,
                                    capture_output=True, text=True, timeout=15)
            self.assertEqual(result.returncode, 0, result.stderr)
            self.assertEqual(list(operator.rglob('__pycache__')), [])


if __name__ == '__main__':
    unittest.main()
