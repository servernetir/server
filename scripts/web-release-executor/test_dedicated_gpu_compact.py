"""Verify exact public presentation scope and preserve purchase/price semantics."""

import copy
import json
from pathlib import Path
import re
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

from assemble import git, integration_blob
from bundle import MAX_BLOB, MAX_JSON, canonical, checked_candidates, profile, sha, validate_metadata
from dedicated_gpu_compact_scope import (
    GPU_COMPACT_RELEASE, GPU_COMPACT_ROLLOUT, SOURCE_BASE, DEPENDENCIES, expected_profile, expected_rows,
)
from release_operator import approval_for, identity, check_gpu_preview_dependencies, prepare
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
FOLDER = REPO/'scripts/releases'/GPU_COMPACT_RELEASE
NEW_KEYS = {b'upgrade_question', b'upgrade_teaser', b'show_servers', b'hide_servers',
            b'hourly_option', b'hourly_option_desc', b'physical_option', b'physical_option_desc'}


class DedicatedGpuCompactTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(GPU_COMPACT_RELEASE)
        self.manifest = (FOLDER/'manifest.json').read_bytes()
        self.raw = (FOLDER/'reconciliation-overlays.json').read_bytes()
        self.rows, self.overlays = validate_metadata(self.manifest, self.raw, self.enrolled)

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

    def test_exact_presentation_scope_rejects_rebinding_or_activation(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual(self.overlays, {})
        self.assertEqual([r['operation'] for r in self.rows], ['replace']*8)
        self.assertEqual([r['source'] for r in self.rows],
                         ['website/resources/views/partials/dedicated-gpu.blade.php'] +
                         [f'website/lang/{locale}/dedicated_gpu.php' for locale in ('fa','en','tr','az','ru','fr','ar')])
        for mutate in (
                lambda m: m.update(deployment_authorized=True),
                lambda m: m['files'][0].update(destination='servernet_app/config/robot_gpu_launch.php'),
                lambda m: m['files'][0].update(after='1'*64),
                lambda m: m['files'].reverse(),
                lambda m: m['files'].pop()):
            obj = json.loads(self.manifest)
            mutate(obj)
            raw = canonical(obj)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, self.raw, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_gpu_compact_profile'):
                validate_metadata(raw, self.raw, self.enrolled | {'manifest_sha256': sha(raw)})
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, canonical({'unexpected': []}), self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_compact_transaction_scope'):
            validate_transaction_scope(self.rows[:-1], release=GPU_COMPACT_RELEASE)

    def test_pinned_git_inputs_and_unchanged_catalogue_card_and_terms(self):
        git(REPO, 'merge-base', '--is-ancestor', self.enrolled['manifest_commit'], 'HEAD')
        git(REPO, 'merge-base', '--is-ancestor', self.enrolled['git_source_commit'], 'refs/remotes/origin/develop')
        path = 'scripts/releases/'+GPU_COMPACT_RELEASE
        self.assertEqual(integration_blob(REPO, self.enrolled['manifest_commit'], path+'/manifest.json',
                                          MAX_JSON), self.manifest)
        self.assertEqual(integration_blob(REPO, self.enrolled['manifest_commit'], path+'/reconciliation-overlays.json',
                                          MAX_JSON), self.raw)
        old, new = self.blobs()
        def cards(blob):
            start = blob.index(b'@foreach($dedicatedCards as $card)')
            end = blob.rindex(b'@endforeach')+len(b'@endforeach')
            return blob[start:end]
        self.assertEqual(cards(old[0]), cards(new[0]))
        self.assertIn(b'<details class="gpu-dedicated-disclosure" data-dedicated-gpu-disclosure>', new[0])
        self.assertIn(b'data-dedicated-gpu-comparison', new[0])
        self.assertIn(b"event.defaultPrevented", new[0])
        for before, after in zip(old[1:], new[1:], strict=True):
            def entries(blob):
                return dict(re.findall(rb"(?m)^    '([^']+)' => (.*),$", blob))
            a, b = entries(before), entries(after)
            self.assertEqual(set(b)-set(a), NEW_KEYS)
            self.assertEqual({key for key in a if a[key] != b[key]}, {b'nav'})
            self.assertTrue(all(b[key] for key in NEW_KEYS))

    def test_closed_dependencies_fail_before_preparing_candidate(self):
        home = Path('/unused')
        with patch('release_operator.read_relative') as read, patch('release_operator.sha') as digest:
            read.side_effect = [(p.encode(), 0o644) for p, _ in DEPENDENCIES]
            digest.side_effect = [h for _, h in DEPENDENCIES]
            check_gpu_preview_dependencies(home, GPU_COMPACT_RELEASE)
            self.assertEqual([call.args for call in read.call_args_list], [(home,p) for p,_ in DEPENDENCIES])
        with patch('release_operator.read_relative', return_value=(b'changed', 0o644)):
            with self.assertRaisesRegex(ReleaseError, 'gpu_compact_closed_dependency_drift'):
                check_gpu_preview_dependencies(home, GPU_COMPACT_RELEASE)
        with TemporaryDirectory() as temp:
            root = Path(temp)
            capsule = root/'capsule'
            capsule.mkdir(mode=0o700)
            with (patch('release_operator.load_bundle', return_value=(self.manifest,self.rows,self.overlays,[])),
                  patch('release_operator.shared_locks'), patch('release_operator.check_caches'),
                  patch('release_operator.check_gpu_preview_dependencies', side_effect=ReleaseError('closed_drift')),
                  patch('release_operator.target_dir') as target):
                with self.assertRaisesRegex(ReleaseError, 'closed_drift'):
                    prepare(root,capsule,self.enrolled,120)
                target.assert_not_called()

    def test_signed_and_delegated_plans_remain_presentation_only(self):
        state = Path(GPU_COMPACT_RELEASE+'-'+'1'*24)
        plan = identity(self.enrolled,state,self.manifest,b'fixture-key',self.rows)
        self.assertEqual(plan['rollout_contract'],GPU_COMPACT_ROLLOUT)
        approval = approval_for(plan,'apply',120,2000000000)
        self.assertTrue(approval['dedicated_gpu_compact_presentation_only_paid_contract_closed_confirmed_by_owner'])
        self.assertFalse(approval['activation_included'])
        auth = {'mode':'owner_delegated','policy_id':'a'*32,'policy_sha256':'b'*64}
        delegated = identity(self.enrolled,state,self.manifest,None,self.rows,auth)
        window = approval_for(delegated,'apply',120,2000000000)
        self.assertEqual(window['rollout_contract'],GPU_COMPACT_ROLLOUT)
        self.assertNotIn('dedicated_gpu_compact_presentation_only_paid_contract_closed_confirmed_by_owner',window)
        self.assertEqual(window['authorization'],auth)

    def test_all_eight_paths_install_and_rollback_on_disposable_exact_preimages(self):
        old, new = self.blobs()
        with TemporaryDirectory() as temp:
            home = Path(temp).resolve()
            state = home/'deploy-backups/web-release-executor/fixture'
            state.mkdir(parents=True,mode=0o700)
            (home/'deploy-backups').chmod(0o700)
            state.parent.chmod(0o700)
            for row,data in zip(self.rows,old,strict=True):
                dest = home/row['destination']
                dest.parent.mkdir(parents=True,exist_ok=True)
                dest.write_bytes(data)
                dest.chmod(0o640)
            for rel in SHARED:
                lock = home/rel
                lock.parent.mkdir(parents=True,exist_ok=True)
                lock.touch(mode=0o600)
            candidates = checked_candidates(home,self.rows,self.overlays,new)
            with shared_locks(home):
                result = install(home,state,self.rows,candidates,release=GPU_COMPACT_RELEASE)
            self.assertEqual(result['status'],'installed_pending_activation_and_http')
            self.assertEqual(result['files'],8)
            for row,after in zip(self.rows,new,strict=True):
                self.assertEqual((home/row['destination']).read_bytes(),after)
            with shared_locks(home):
                result = rollback(home,state,self.rows,release=GPU_COMPACT_RELEASE)
            self.assertEqual(result['status'],'rolled_back_pending_activation_and_http')
            for row,before in zip(self.rows,old,strict=True):
                self.assertEqual((home/row['destination']).read_bytes(),before)


if __name__ == '__main__':
    unittest.main()
