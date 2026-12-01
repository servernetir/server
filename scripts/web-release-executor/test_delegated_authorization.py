"""Real disposable source transactions under revocable standing authorization."""

import copy
import json
import os
from pathlib import Path
import subprocess
import tempfile
import time
import unittest
from unittest.mock import patch

from assemble import assemble
from bundle import HERE, canonical, profile, sha
from delegated_authorization import POLICY, authorization, configure, read_policy
from gpu_storage_faq_scope import GPU_STORAGE_FAQ_BASE_COMMIT, GPU_STORAGE_FAQ_RELEASE
from release_operator import apply_or_restore, prepare
from transaction import JOURNAL, ReleaseError, SHARED, shared_locks

REPO = HERE.parents[1]


class DelegatedAuthorizationTest(unittest.TestCase):
    def setUp(self):
        temporary = tempfile.TemporaryDirectory(prefix='servernet-delegated-release-')
        self.addCleanup(temporary.cleanup)
        self.root = Path(temporary.name).resolve()
        self.home = self.root/'site'; self.home.mkdir(mode=0o700)
        self.enrolled = profile(GPU_STORAGE_FAQ_RELEASE)
        self.capsule = self.root/'capsule'
        assemble(REPO, self.capsule, self.enrolled)
        manifest = json.loads((self.capsule/'manifest.json').read_bytes())
        self.rows = manifest['files']; self.originals = []
        for row in self.rows:
            data = subprocess.check_output(['git', 'show', GPU_STORAGE_FAQ_BASE_COMMIT+':'+row['source']], cwd=REPO)
            self.originals.append(data)
            dest = self.home/row['destination']; dest.parent.mkdir(parents=True, exist_ok=True)
            dest.write_bytes(data); dest.chmod(0o640)
        (self.home/'servernet_app/bootstrap/cache').mkdir(parents=True)
        (self.home/'deploy-backups/web-release-executor').mkdir(parents=True, mode=0o700)
        (self.home/'deploy-backups').chmod(0o700)
        for relative in SHARED:
            path = self.home/relative; path.parent.mkdir(parents=True, exist_ok=True); path.touch(mode=0o600)
        # Only PHP lint is substituted in this Python-only fixture. Bundle,
        # profile, preimages, locks, authorization, journal and writes are real.
        self.lint = patch('release_operator.lint').start()
        self.addCleanup(patch.stopall)

    def setting(self, enabled):
        with shared_locks(self.home):
            return configure(self.home, enabled)

    def prepared(self):
        result = prepare(self.home, self.capsule, self.enrolled, 120)
        self.state = self.home/'deploy-backups/web-release-executor'/result['attempt']
        return result

    def unchanged(self):
        for row, original in zip(self.rows, self.originals):
            self.assertEqual((self.home/row['destination']).read_bytes(), original)

    def test_absent_policy_retains_signed_mode_and_requires_the_owner_key(self):
        self.assertIsNone(authorization(self.home, GPU_STORAGE_FAQ_RELEASE))
        with self.assertRaises(ReleaseError):
            self.prepared()
        self.unchanged()

    def test_prepare_apply_and_rollback_need_no_owner_private_key_or_signature(self):
        policy = self.setting(True)
        result = self.prepared()
        self.assertEqual(result['status'], 'prepared_automatically_authorized')
        self.assertFalse(result['requires_owner_signature'])
        self.assertFalse((self.home/'.config/servernet/release/owner-ed25519.pub.pem').exists())
        self.assertFalse((self.state/'approval.apply.sig').exists())
        plan = json.loads((self.state/'plan.json').read_bytes())
        self.assertEqual(plan['authorization']['policy_id'], policy['policy_id'])
        window=json.loads((self.state/'approval.apply.json').read_bytes())
        self.assertFalse(any(k.endswith('_confirmed_by_owner') for k in window))
        self.assertEqual(window['rollout_contract'], plan['rollout_contract'])
        self.assertEqual(window['runtime_review_responsibility'], 'authorized_delegated_operator')
        result = apply_or_restore(self.home, self.state, self.enrolled, 'apply')
        self.assertEqual(result['status'], 'installed_pending_activation_and_http')
        self.assertFalse(result['activation_verified'])
        self.assertFalse(result['production_http_verified'])
        for row in self.rows:
            self.assertEqual(sha((self.home/row['destination']).read_bytes()), row['after'])
        self.assertEqual(len(list(self.state.glob('delegated-apply-*.json'))), 1)
        self.assertEqual(apply_or_restore(self.home, self.state, self.enrolled, 'rollback')['status'],
                         'rolled_back_pending_activation_and_http')
        self.unchanged()
        for row in self.rows:
            self.assertEqual((self.home/row['destination']).stat().st_mode & 0o777, 0o640)

    def test_enabling_twice_is_idempotent_and_does_not_invalidate_pending_work(self):
        original = self.setting(True); self.prepared()
        self.assertEqual(self.setting(True), original)
        self.assertEqual(apply_or_restore(self.home, self.state, self.enrolled, 'apply')['authorization_mode'], 'owner_delegated')

    def test_revocation_blocks_a_prepared_attempt_without_runtime_writes(self):
        self.setting(True); self.prepared(); self.setting(False)
        with self.assertRaisesRegex(ReleaseError, 'delegation_not_active'):
            apply_or_restore(self.home, self.state, self.enrolled, 'apply')
        self.assertFalse((self.state/JOURNAL).exists()); self.unchanged()

    def test_reenabling_does_not_revive_attempts_issued_under_a_revoked_policy(self):
        self.setting(True); self.prepared(); self.setting(False); self.setting(True)
        with self.assertRaisesRegex(ReleaseError, 'delegation_changed_prepare_again'):
            apply_or_restore(self.home, self.state, self.enrolled, 'apply')
        self.unchanged()

    def test_rollback_also_respects_revocation(self):
        self.setting(True); self.prepared()
        apply_or_restore(self.home, self.state, self.enrolled, 'apply'); self.setting(False)
        with self.assertRaisesRegex(ReleaseError, 'delegation_not_active'):
            apply_or_restore(self.home, self.state, self.enrolled, 'rollback')
        for row in self.rows:
            self.assertEqual(sha((self.home/row['destination']).read_bytes()), row['after'])

    def test_expired_attempt_requires_fresh_preflight_without_manual_signing(self):
        self.setting(True); self.prepared()
        with patch('release_operator.time.time', return_value=time.time()+121):
            with self.assertRaisesRegex(ReleaseError, 'approval_outside_window'):
                apply_or_restore(self.home, self.state, self.enrolled, 'apply')
        self.unchanged()
        self.prepared()
        self.assertEqual(apply_or_restore(self.home, self.state, self.enrolled, 'apply')['files'], 3)

    def test_tampered_plan_or_window_cannot_authorize_itself(self):
        self.setting(True); self.prepared()
        p=self.state/'approval.apply.json'; approval=json.loads(p.read_bytes())
        approval['plan_sha256']='a'*64; p.write_bytes(canonical(approval))
        with self.assertRaisesRegex(ReleaseError, 'approval_identity_mismatch'):
            apply_or_restore(self.home, self.state, self.enrolled, 'apply')
        self.unchanged()
        self.prepared(); p=self.state/'plan.json'; plan=json.loads(p.read_bytes())
        plan['files'][0]['after']='b'*64; p.write_bytes(canonical(plan))
        with self.assertRaisesRegex(ReleaseError, 'plan_identity_mismatch'):
            apply_or_restore(self.home, self.state, self.enrolled, 'apply')
        self.unchanged()

    def test_a_repeated_apply_never_replays_source_publication(self):
        self.setting(True); self.prepared()
        apply_or_restore(self.home, self.state, self.enrolled, 'apply')
        with self.assertRaisesRegex(ReleaseError, 'release_execution_already_recorded'):
            apply_or_restore(self.home, self.state, self.enrolled, 'apply')
        for row in self.rows:
            self.assertEqual(sha((self.home/row['destination']).read_bytes()), row['after'])

    def test_live_drift_and_newer_rollback_data_are_preserved(self):
        self.setting(True); self.prepared()
        dest=self.home/self.rows[1]['destination']; dest.write_bytes(b'other session work')
        with self.assertRaises(ReleaseError):
            apply_or_restore(self.home, self.state, self.enrolled, 'apply')
        self.assertEqual(dest.read_bytes(), b'other session work')
        self.assertEqual((self.home/self.rows[0]['destination']).read_bytes(), self.originals[0])

    def test_legacy_signed_attempt_is_not_silently_converted(self):
        self.setting(True); self.prepared()
        p=self.state/'plan.json'; plan=json.loads(p.read_bytes()); del plan['authorization']
        p.write_bytes(canonical(plan))
        with self.assertRaises(ReleaseError):
            apply_or_restore(self.home, self.state, self.enrolled, 'apply')
        self.unchanged()

    def test_registry_does_not_accept_scope_environment_or_action_expansion(self):
        self.setting(True); p=self.home/POLICY; original=read_policy(self.home)
        for change in ({'environment':'other'}, {'actions':['apply','migrate']},
                       {'release_catalog':'all_paths'}, {'extra':True}, {'enabled':1}):
            with self.subTest(change=change):
                p.write_bytes(canonical(original | change))
                with self.assertRaisesRegex(ReleaseError, 'invalid_delegation_policy'):
                    authorization(self.home, GPU_STORAGE_FAQ_RELEASE)
        p.write_bytes(canonical(original))
        with self.assertRaisesRegex(ReleaseError, 'release_not_enrolled'):
            authorization(self.home, 'untrusted-release')

    def test_unsafe_registry_permissions_or_symlinks_fail_closed(self):
        self.setting(True); p=self.home/POLICY; p.chmod(0o644)
        with self.assertRaisesRegex(ReleaseError, 'unsafe_delegation_mode'):
            read_policy(self.home)
        p.chmod(0o600); moved=p.with_name('real.json'); p.rename(moved); p.symlink_to(moved)
        with self.assertRaises(ReleaseError):
            read_policy(self.home)

    def test_missing_policy_parent_symlinks_do_not_fall_back_to_signed_mode(self):
        (self.home/'.config').symlink_to(self.root/'does-not-exist', target_is_directory=True)
        with self.assertRaisesRegex(ReleaseError, 'unsafe_delegation_directory'):
            read_policy(self.home)
