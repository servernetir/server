"""No production credentials: signatures and roots here belong to disposable fixtures."""

import shutil
import subprocess
import tempfile
import unittest
from pathlib import Path

from assemble import assemble
from bundle import HERE, canonical, load_bundle, profile, sha, validate_metadata
from release_operator import approval_for, key_bytes, verify_approval
from transaction import ReleaseError


class BundleTest(unittest.TestCase):
    def test_pinned_git_objects_produce_exactly_the_enrolled_capsule(self):
        with tempfile.TemporaryDirectory() as temporary:
            enrolled = profile()
            capsule = Path(temporary).resolve()/'capsule'
            self.assertEqual(assemble(HERE.parents[1], capsule, enrolled), 14)
            manifest, rows, overlays, source = load_bundle(capsule, enrolled)
            self.assertEqual(sha(manifest), enrolled['manifest_sha256'])
            self.assertEqual([sha(data) for data in source], [row['sha256'] for row in enrolled['git_blobs']])
            self.assertEqual(sum(row['operation'] == 'add' for row in rows), 8)
            self.assertEqual(sum(row['operation'] == 'overlay' for row in rows), len(overlays))
            self.assertEqual(rows[-1]['destination'], 'servernet_app/routes/web.php')
            (capsule/'sources/00').write_bytes(b'changed untrusted source')
            with self.assertRaisesRegex(ReleaseError, 'git_blob_digest_mismatch'):
                load_bundle(capsule, enrolled)

    def test_digest_binding_refuses_modified_manifest_and_overlay(self):
        enrolled = profile()
        root = HERE.parents[1]/'scripts'
        manifest = (root/'releases'/enrolled['release']/'manifest.json').read_bytes()
        overlay = (root/enrolled['release']/'reconciliation-overlays.json').read_bytes()
        with self.assertRaisesRegex(ReleaseError, 'manifest_digest_mismatch'):
            validate_metadata(manifest+b' ', overlay, enrolled)
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(manifest, overlay+b' ', enrolled)


@unittest.skipUnless(shutil.which('openssl'), 'OpenSSL required for signed approval fixtures')
class ApprovalTest(unittest.TestCase):
    def setUp(self):
        temporary = tempfile.TemporaryDirectory()
        self.addCleanup(temporary.cleanup)
        self.path = Path(temporary.name).resolve()
        self.key = self.path/'fixture-key.pem'
        self.pub = self.path/'.config/servernet/release/owner-ed25519.pub.pem'
        self.pub.parent.mkdir(parents=True, mode=0o700)
        self.now = 1800000000
        self.openssl('genpkey', '-algorithm', 'ED25519', '-out', str(self.key))
        self.openssl('pkey', '-in', str(self.key), '-pubout', '-out', str(self.pub))
        self.public_bytes = key_bytes(self.path)
        self.plan = {
            'environment': 'production:servernet.cloud', 'attempt': 'test-attempt-a', 'release': 'test-fixture',
            'manifest_commit': 'a'*40, 'git_source_commit': 'b'*40, 'manifest_sha256': 'c'*64,
            'signer_sha256': sha(self.public_bytes), 'files': [{'after': 'd'*64}],
        }

    def openssl(self, *args):
        subprocess.run(['/usr/bin/openssl', *args], check=True, capture_output=True, timeout=6)

    def sign(self, raw):
        message, signature = self.path/'message.json', self.path/'fixture.sig'
        message.write_bytes(raw)
        self.openssl('pkeyutl', '-sign', '-inkey', str(self.key), '-rawin', '-in', str(message), '-out', str(signature))
        return signature.read_bytes()

    def test_signature_binds_action_attempt_plan_and_signer(self):
        approval = canonical(approval_for(self.plan, 'apply', 600, self.now))
        signature = self.sign(approval)
        verify_approval(self.plan, approval, signature, self.public_bytes, self.path, 'apply', self.now+1)
        with self.assertRaisesRegex(ReleaseError, 'approval_identity_mismatch'):
            verify_approval(self.plan, approval, signature, self.public_bytes, self.path, 'rollback', self.now+1)
        with self.assertRaisesRegex(ReleaseError, 'approval_identity_mismatch'):
            verify_approval(self.plan | {'attempt': 'different'}, approval, signature, self.public_bytes, self.path, 'apply', self.now+1)
        with self.assertRaisesRegex(ReleaseError, 'approval_identity_mismatch'):
            verify_approval(self.plan | {'files': []}, approval, signature, self.public_bytes, self.path, 'apply', self.now+1)
        with self.assertRaisesRegex(ReleaseError, 'approval_signer_mismatch'):
            verify_approval(self.plan, approval, signature, self.public_bytes+b' ', self.path, 'apply', self.now+1)

    def test_expired_future_excessive_and_tampered_windows_fail(self):
        approval = canonical(approval_for(self.plan, 'apply', 600, self.now))
        signature = self.sign(approval)
        for clock in (self.now-1, self.now+600):
            with self.assertRaisesRegex(ReleaseError, 'approval_outside_window'):
                verify_approval(self.plan, approval, signature, self.public_bytes, self.path, 'apply', clock)
        with self.assertRaisesRegex(ReleaseError, 'invalid_approval_window'):
            approval_for(self.plan, 'apply', 3660, self.now)
        with self.assertRaisesRegex(ReleaseError, 'invalid_owner_signature'):
            verify_approval(self.plan, approval, bytes([signature[0]^1])+signature[1:], self.public_bytes, self.path, 'apply', self.now+1)

    def test_signed_rollback_window_does_not_grant_installation(self):
        approval = canonical(approval_for(self.plan, 'rollback', 60, self.now))
        signature = self.sign(approval)
        verify_approval(self.plan, approval, signature, self.public_bytes, self.path, 'rollback', self.now+1)
        with self.assertRaisesRegex(ReleaseError, 'approval_identity_mismatch'):
            verify_approval(self.plan, approval, signature, self.public_bytes, self.path, 'apply', self.now+1)
