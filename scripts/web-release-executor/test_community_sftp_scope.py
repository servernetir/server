import copy
import hashlib
import importlib.util
import unittest
from pathlib import Path

from assemble import MAX_BLOB, integration_blob
from bundle import ReleaseError, canonical, profile, validate_metadata
from community_backend_scope import SFTP_RELEASE
from transaction import validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]
DIR = ROOT / 'scripts/releases' / SFTP_RELEASE
ENROLLMENT_COMMIT = 'efae8949eb3f2d46f0e233b0baf0b1122040712e'


class CommunitySftpScopeTest(unittest.TestCase):
    def test_exact_single_source_and_reverse_guard(self):
        data = (DIR / 'manifest.json').read_bytes()
        rows, _ = validate_metadata(data, canonical({}), profile(SFTP_RELEASE))
        self.assertEqual(len(validate_transaction_scope(rows, release=SFTP_RELEASE)), 1)
        changed = copy.deepcopy(rows)
        changed[0]['destination'] = 'servernet_app/config/community.php'
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(changed, release=SFTP_RELEASE)
        entry = profile(SFTP_RELEASE)['git_blobs'][0]
        code = integration_blob(ROOT, profile(SFTP_RELEASE)['git_source_commit'], entry['source'], MAX_BLOB)
        self.assertEqual(hashlib.sha256(code).hexdigest(), entry['sha256'])
        self.assertNotIn(b'if (! $ssh->put(', code)

    def test_trusted_registration_only_expands_the_fixed_profile(self):
        spec = importlib.util.spec_from_file_location('sftp_enroll', DIR / 'enroll_profile.py')
        helper = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(helper)
        helper.validate_scope(helper.BEFORE, helper.BEFORE | helper.AFTER)
        for name, digest in helper.AFTER.items():
            code = integration_blob(ROOT, ENROLLMENT_COMMIT,
                                    'scripts/web-release-executor/' + name, MAX_BLOB)
            self.assertEqual(hashlib.sha256(code).hexdigest(), digest)
