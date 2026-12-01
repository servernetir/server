"""Pinned public-host reconciliation, including real-byte install and rollback."""
import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

from assemble import git, integration_blob
from bundle import MAX_BLOB, MAX_JSON, canonical, profile, sha, validate_metadata
from release_operator import identity, approval_for
from seo_mail_scope import (SEO_MAIL_RELEASE, SEO_MAIL_ROLLOUT, SOURCE_COMMIT,
                            MANIFEST_COMMIT, expected_profile, expected_rows)
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
FOLDER = REPO / 'scripts/releases' / SEO_MAIL_RELEASE
MANIFEST = (FOLDER / 'manifest.json').read_bytes()
OVERLAYS = (FOLDER / 'reconciliation-overlays.json').read_bytes()
BEFORE_COMMIT = 'a09b1f5e40893c9dc0dd8411440a8b6e0f921437'


class SeoMailScopeTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(SEO_MAIL_RELEASE)
        self.rows, _ = validate_metadata(MANIFEST, OVERLAYS, self.enrolled)

    def test_exact_profile_and_only_one_runtime_path(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual(len(self.rows), 1)
        self.assertFalse(json.loads(MANIFEST)['deployment_authorized'])
        for ref, key in [(BEFORE_COMMIT, 'before'), (SOURCE_COMMIT, 'after')]:
            data = integration_blob(REPO, ref, self.rows[0]['source'], MAX_BLOB)
            self.assertEqual(sha(data), self.rows[0][key])

    def test_immutable_metadata_cannot_self_enroll(self):
        for change in ({'before': '1' * 64}, {'after': '2' * 64},
                       {'destination': 'servernet_app/.env'}, {'operation': 'add'}):
            manifest = json.loads(MANIFEST)
            manifest['files'][0].update(change)
            raw = canonical(manifest)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, OVERLAYS, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_seo_mail_profile'):
                validate_metadata(raw, OVERLAYS, self.enrolled | {'manifest_sha256': sha(raw)})
            with self.assertRaisesRegex(ReleaseError, 'invalid_seo_mail_transaction_scope'):
                validate_transaction_scope(manifest['files'], release=SEO_MAIL_RELEASE)
        with self.assertRaisesRegex(ReleaseError, 'seo_mail_overlays_not_allowed'):
            validate_metadata(MANIFEST, canonical({'x': {}}), self.enrolled)
        for rows in ([], self.rows * 2, self.rows + [{'destination': 'public_html/index.php'}]):
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=SEO_MAIL_RELEASE)

    def test_rollout_bound_to_exact_plan_and_rollback(self):
        plan = identity(self.enrolled, Path(SEO_MAIL_RELEASE + '-' + '1' * 24),
                        MANIFEST, b'synthetic-signer', self.rows)
        self.assertEqual(plan['rollout_contract'], SEO_MAIL_ROLLOUT)
        self.assertFalse(plan['activation_included'])
        receipt = approval_for(plan, 'apply', 600, 2000000000)
        self.assertTrue(receipt['public_mail_only_preserve_private_routes_confirmed_by_owner'])
        self.assertEqual(receipt['plan_sha256'], sha(canonical(plan)))
        self.assertFalse(receipt['activation_included'])
        self.assertNotIn('public_mail_only_preserve_private_routes_confirmed_by_owner',
                         approval_for(plan, 'rollback', 600, 2000000000))
        with self.assertRaisesRegex(ReleaseError, 'invalid_seo_mail_rollout'):
            approval_for(plan | {'rollout_contract': 'changed'}, 'apply', 600, 2000000000)

    def test_real_bytes_install_guarded_rollback_and_private_modes(self):
        row = self.rows[0]
        old = integration_blob(REPO, BEFORE_COMMIT, row['source'], MAX_BLOB)
        new = integration_blob(REPO, SOURCE_COMMIT, row['source'], MAX_BLOB)
        with TemporaryDirectory() as temp:
            home = Path(temp).resolve()
            root = home / 'deploy-backups/web-release-executor'
            root.mkdir(parents=True, mode=0o700)
            (home / 'deploy-backups').chmod(0o700)
            state = root / 'fixture'
            state.mkdir(mode=0o700)
            target = home / row['destination']
            target.parent.mkdir(parents=True)
            target.write_bytes(old)
            target.chmod(0o640)
            for name in SHARED:
                lock = home / name
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)
            with shared_locks(home):
                result = install(home, state, self.rows, [new], release=SEO_MAIL_RELEASE)
            self.assertEqual(result['status'], 'installed_pending_activation_and_http')
            self.assertEqual(target.read_bytes(), new)
            self.assertEqual(target.stat().st_mode & 0o777, 0o640)
            with shared_locks(home):
                result = rollback(home, state, self.rows, release=SEO_MAIL_RELEASE)
            self.assertEqual(result['status'], 'rolled_back_pending_activation_and_http')
            self.assertEqual(target.read_bytes(), old)
            self.assertEqual(target.stat().st_mode & 0o777, 0o640)
            second = root / 'second'
            second.mkdir(mode=0o700)
            with shared_locks(home):
                install(home, second, self.rows, [new], release=SEO_MAIL_RELEASE)
            target.write_bytes(b'newer concurrent edit')
            with shared_locks(home), self.assertRaises(ReleaseError):
                rollback(home, second, self.rows, release=SEO_MAIL_RELEASE)
            self.assertEqual(target.read_bytes(), b'newer concurrent edit')

    def test_pinned_git_metadata(self):
        git(REPO, 'merge-base', '--is-ancestor', SOURCE_COMMIT, 'HEAD')
        git(REPO, 'merge-base', '--is-ancestor', MANIFEST_COMMIT, 'HEAD')
        self.assertEqual(integration_blob(REPO, MANIFEST_COMMIT,
                         f'scripts/releases/{SEO_MAIL_RELEASE}/manifest.json', MAX_JSON), MANIFEST)
