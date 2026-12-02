"""Verify exact three-file enrollment using only disposable source transactions."""

import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

from assemble import assemble, git, integration_blob
from bundle import (
    MAX_BLOB, MAX_JSON, canonical, load_bundle, profile, sha, validate_metadata, validate_scope,
)
from cloud_queue_regional_scope import (
    CLOUD_QUEUE_RELEASE, CLOUD_QUEUE_ROLLOUT, SOURCE_BASE, expected_profile, expected_rows,
)
from delegated_authorization import MODE, configure
from release_operator import approval_for, apply_or_restore, identity, prepare
from transaction import JOURNAL, ReleaseError, SHARED, shared_locks, validate_transaction_scope


REPO = Path(__file__).resolve().parents[2]
FOLDER = REPO/'scripts/releases'/CLOUD_QUEUE_RELEASE


class CloudQueueRegionalReleaseTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(CLOUD_QUEUE_RELEASE)
        self.manifest = (FOLDER/'manifest.json').read_bytes()
        self.overlay = (FOLDER/'reconciliation-overlays.json').read_bytes()
        self.rows, self.overlays = validate_metadata(self.manifest, self.overlay, self.enrolled)

    def blobs(self):
        old, new = [], []
        for row, pin in zip(self.rows, self.enrolled['git_blobs'], strict=True):
            before = integration_blob(REPO, SOURCE_BASE, row['source'], MAX_BLOB)
            after = integration_blob(REPO, self.enrolled['git_source_commit'], row['source'], MAX_BLOB)
            self.assertEqual(sha(before), row['before'])
            self.assertEqual(sha(after), row['after'])
            self.assertEqual(sha(after), pin['sha256'])
            old.append(before)
            new.append(after)
        return old, new

    def test_exact_replacements_and_immutable_metadata_reject_tampering(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual(self.overlays, {})
        self.assertEqual([row['operation'] for row in self.rows], ['replace']*3)
        self.assertEqual([row['source'] for row in self.rows], [
            'website/app/Services/Cloud/ArvanClient.php',
            'website/app/Services/Cloud/CloudCatalogSync.php',
            'website/app/Console/Commands/RunProvisioning.php',
        ])
        for mutate in (
                lambda m: m.update(deployment_authorized=True),
                lambda m: m.update(git_source_commit='1'*40),
                lambda m: m['files'][0].update(destination='servernet_app/config/services.php'),
                lambda m: m['files'][0].update(source='website/app/Services/Cloud/CloudProvisioner.php'),
                lambda m: m['files'][0].update(before='1'*64),
                lambda m: m['files'][0].update(after='1'*64),
                lambda m: m['files'][0].update(operation='overlay'),
                lambda m: m['files'].reverse(),
                lambda m: m['files'].pop()):
            obj = json.loads(self.manifest)
            mutate(obj)
            raw = canonical(obj)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, self.overlay, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_cloud_queue_profile'):
                validate_metadata(raw, self.overlay, self.enrolled | {'manifest_sha256': sha(raw)})
        bad_overlay = canonical({'unexpected': []})
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, bad_overlay, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'unexpected_cloud_queue_profile'):
            validate_metadata(self.manifest, bad_overlay, self.enrolled | {'overlay_sha256': sha(bad_overlay)})
        for mutator in (lambda rows: rows.pop(),
                        lambda rows: rows.reverse(),
                        lambda rows: rows[0].update(after='1'*64)):
            rows = copy.deepcopy(self.rows)
            mutator(rows)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_cloud_queue_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_cloud_queue_transaction_scope'):
                validate_transaction_scope(rows, release=CLOUD_QUEUE_RELEASE)

    def test_pinned_commits_and_capsule_reproduce_only_reviewed_git_bytes(self):
        git(REPO, 'merge-base', '--is-ancestor', self.enrolled['manifest_commit'], 'HEAD')
        git(REPO, 'merge-base', '--is-ancestor', self.enrolled['git_source_commit'], 'refs/remotes/origin/develop')
        path = 'scripts/releases/'+CLOUD_QUEUE_RELEASE
        self.assertEqual(integration_blob(REPO, self.enrolled['manifest_commit'], path+'/manifest.json',
                                          MAX_JSON), self.manifest)
        self.assertEqual(integration_blob(REPO, self.enrolled['manifest_commit'],
                                          path+'/reconciliation-overlays.json', MAX_JSON), self.overlay)
        _, after = self.blobs()
        with TemporaryDirectory(prefix='cloud-queue-release-capsule-') as tmp:
            capsule = Path(tmp).resolve()/'capsule'
            self.assertEqual(assemble(REPO, capsule, self.enrolled), 3)
            self.assertEqual(load_bundle(capsule, self.enrolled),
                             (self.manifest, self.rows, self.overlays, after))

    def test_signed_and_delegated_plans_remain_exact_source_only(self):
        state = Path(CLOUD_QUEUE_RELEASE+'-'+'1'*24)
        plan = identity(self.enrolled, state, self.manifest, b'fixture-key', self.rows)
        self.assertEqual(plan['rollout_contract'], CLOUD_QUEUE_ROLLOUT)
        field = 'cloud_queue_regional_source_only_no_live_operations_confirmed_by_owner'
        signed = approval_for(plan, 'apply', 120, 2000000000)
        self.assertTrue(signed[field])
        self.assertFalse(signed['activation_included'])
        auth = {'mode': MODE, 'policy_id': 'a'*32, 'policy_sha256': 'b'*64}
        delegated = identity(self.enrolled, state, self.manifest, None, self.rows, auth)
        window = approval_for(delegated, 'apply', 120, 2000000000)
        self.assertEqual(window['rollout_contract'], CLOUD_QUEUE_ROLLOUT)
        self.assertEqual(window['authorization'], auth)
        self.assertNotIn(field, window)
        self.assertFalse(window['activation_included'])
        with self.assertRaisesRegex(ReleaseError, 'invalid_cloud_queue_rollout'):
            approval_for(delegated | {'rollout_contract': 'wrong'}, 'apply', 120, 2000000000)

    def test_real_disposable_prepare_apply_rollback_keeps_authorization_and_preimages(self):
        before, after = self.blobs()
        with TemporaryDirectory(prefix='cloud-queue-release-transaction-') as tmp:
            root = Path(tmp).resolve()
            home = root/'home'
            home.mkdir(mode=0o700)
            capsule = root/'capsule'
            assemble(REPO, capsule, self.enrolled)
            (home/'servernet_app/bootstrap/cache').mkdir(parents=True)
            (home/'deploy-backups/web-release-executor').mkdir(parents=True, mode=0o700)
            (home/'deploy-backups').chmod(0o700)
            for row, data in zip(self.rows, before, strict=True):
                dest = home/row['destination']
                dest.parent.mkdir(parents=True, exist_ok=True)
                dest.write_bytes(data)
                dest.chmod(0o640)
            for rel in SHARED:
                lock = home/rel
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)

            # Only PHP lint is substituted in this Python-only fixture.
            # Scope, bytes, preimages, locks, policy, journal and writes are real.
            with patch('release_operator.lint') as lint:
                with self.assertRaises(ReleaseError):
                    prepare(home, capsule, self.enrolled, 120)
                lint.assert_not_called()
                with shared_locks(home):
                    configure(home, True)
                staged = prepare(home, capsule, self.enrolled, 120)
                lint.assert_called_once()
            self.assertEqual(staged['status'], 'prepared_automatically_authorized')
            self.assertFalse(staged['requires_owner_signature'])
            self.assertEqual(staged['runtime_source_writes'], 0)
            state = home/'deploy-backups/web-release-executor'/staged['attempt']
            self.assertFalse((state/'approval.apply.sig').exists())
            for row, data in zip(self.rows, before, strict=True):
                self.assertEqual((home/row['destination']).read_bytes(), data)

            installed = apply_or_restore(home, state, self.enrolled, 'apply')
            self.assertEqual(installed['status'], 'installed_pending_activation_and_http')
            self.assertEqual(installed['files'], 3)
            self.assertFalse(installed['activation_verified'])
            self.assertFalse(installed['production_http_verified'])
            self.assertEqual(json.loads((state/JOURNAL).read_bytes())['phase'], 'installed')
            for row, data in zip(self.rows, after, strict=True):
                self.assertEqual((home/row['destination']).read_bytes(), data)
            with self.assertRaises(ReleaseError):
                apply_or_restore(home, state, self.enrolled, 'apply')
            rolled_back = apply_or_restore(home, state, self.enrolled, 'rollback')
            self.assertEqual(rolled_back['status'], 'rolled_back_pending_activation_and_http')
            for row, data in zip(self.rows, before, strict=True):
                self.assertEqual((home/row['destination']).read_bytes(), data)


if __name__ == '__main__':
    unittest.main()
