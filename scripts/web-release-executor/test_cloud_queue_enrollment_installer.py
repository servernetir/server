"""The enrollment installer is fixed to reviewed immutable operator bytes."""
import copy
import hashlib
import importlib.util
import json
from pathlib import Path
import unittest

from assemble import integration_blob
from bundle import MAX_BLOB
from cloud_queue_regional_scope import CLOUD_QUEUE_RELEASE

OPERATOR_BASE = '311d9575b9d3c2b41bd882ca3e25e89d22941604'
OPERATOR_AFTER = 'fd74863e4bbd980ee8dfda1ecbfd87dc0b08bec2'
# The offline compiler has a separate, byte-pinned update. Both historical
# snapshots and the precise successor must keep matching their own digests.
COMPILER_BEFORE = '64e27c6ad4b4d32ff4238fba73e810c79a1c514192ce2ce12d2a3dc2c678e9f2'
COMPILER_AFTER = '34e7c250814f2bc532b6a09f7a1be0d8be655c998bce8caf652216bda78299ab'
SHARED_EXECUTOR_FILES = {'bundle.py', 'transaction.py', 'release_operator.py'}


HERE = Path(__file__).resolve().parent
REPO = HERE.parents[1]
FOLDER = REPO / 'scripts/releases' / CLOUD_QUEUE_RELEASE
SPEC = importlib.util.spec_from_file_location('cloud_queue_installer', FOLDER / 'install_operator.py')
INSTALLER = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(INSTALLER)


class CloudQueueEnrollmentInstallerTest(unittest.TestCase):
    def setUp(self):
        self.before = json.loads((FOLDER / 'operator-before.json').read_text())
        self.after = json.loads((FOLDER / 'operator-after.json').read_text())

    def test_exact_pins_preserve_all_existing_authorization_and_profiles(self):
        INSTALLER.validate_scope(self.before, self.after)
        for name, pin in self.before.items():
            data = integration_blob(REPO, OPERATOR_BASE, 'scripts/web-release-executor/' + name, MAX_BLOB)
            self.assertEqual(hashlib.sha256(data).hexdigest(), pin, name)
        for name, pin in self.after.items():
            # The cloud-queue enrollment remains immutable, while later exact
            # enrollments may add profiles to the three shared executor files.
            historical = integration_blob(REPO, OPERATOR_AFTER,
                                          'scripts/web-release-executor/' + name, MAX_BLOB)
            self.assertEqual(hashlib.sha256(historical).hexdigest(), pin, name)
            if name not in SHARED_EXECUTOR_FILES:
                current_pin = pin
                if name == 'lint-blade.php':
                    self.assertEqual(pin, COMPILER_BEFORE)
                    self.assertEqual(self.before[name], COMPILER_BEFORE)
                    current_pin = COMPILER_AFTER
                self.assertEqual(hashlib.sha256((HERE / name).read_bytes()).hexdigest(), current_pin, name)
        self.assertEqual(self.before['delegated_authorization.py'], self.after['delegated_authorization.py'])
        self.assertEqual(sum(name.endswith('-profile.json') for name in self.before), 41)

    def test_rejects_widened_or_unreviewed_operator_change(self):
        for change in (
            lambda after: after.update({'delegated_authorization.py': '0'*64}),
            lambda after: after.update({'pilot-profile.json': '1'*64}),
            lambda after: after.update({'unexpected.py': '2'*64}),
            lambda after: after.pop('transaction.py'),
            lambda after: after.update({'bundle.py': self.before['bundle.py']}),
        ):
            after = copy.deepcopy(self.after)
            change(after)
            with self.assertRaises(RuntimeError):
                INSTALLER.validate_scope(self.before, after)
