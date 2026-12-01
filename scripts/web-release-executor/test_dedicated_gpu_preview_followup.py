"""Verify the independently enrolled six-file public-only follow-up."""

import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

from assemble import git, integration_blob
from bundle import MAX_BLOB, MAX_JSON, canonical, checked_candidates, profile, reproduce, sha, validate_metadata
from dedicated_gpu_preview_followup_scope import (
    GPU_PREVIEW_FOLLOWUP_RELEASE, GPU_PREVIEW_FOLLOWUP_ROLLOUT, DEPENDENCIES,
    PRIOR_CONTROLLER_COMMIT, PRIOR_VIEW_COMMIT, PRICE_SOURCE_COMMIT, expected_rows, expected_profile,
)
from gpu_followup_scope import GPU_DISCLOSURE_FINAL_RELEASE
from release_operator import approval_for, identity, check_gpu_preview_dependencies, prepare
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

HERE = Path(__file__).resolve().parent
REPO = HERE.parents[1]
FOLDER = REPO/'scripts/releases'/GPU_PREVIEW_FOLLOWUP_RELEASE
PREVIOUS_GPU = '84b3a43361a36dc80f1e9fe76cb1d614619be3c3'


class DedicatedGpuPreviewFollowupTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(GPU_PREVIEW_FOLLOWUP_RELEASE)
        self.manifest = (FOLDER/'manifest.json').read_bytes()
        self.raw = (FOLDER/'reconciliation-overlays.json').read_bytes()
        self.rows, self.overlays = validate_metadata(self.manifest, self.raw, self.enrolled)
        faq_folder = FOLDER.parent/GPU_DISCLOSURE_FINAL_RELEASE
        _, self.faq_overlays = validate_metadata((faq_folder/'manifest.json').read_bytes(),
                                                (faq_folder/'reconciliation-overlays.json').read_bytes(),
                                                profile(GPU_DISCLOSURE_FINAL_RELEASE))

    def blobs(self):
        prior, final = [], []
        for row, pin in zip(self.rows, self.enrolled['git_blobs'], strict=True):
            source = row['source']
            rev = PRIOR_CONTROLLER_COMMIT if source.endswith('/InternationalMarketController.php') else (
                PRIOR_VIEW_COMMIT if source.endswith('/pages/international-market.blade.php') else PREVIOUS_GPU)
            before = integration_blob(REPO, rev, source, MAX_BLOB)
            if source.endswith('/pages/international-market.blade.php'):
                before = reproduce(before, self.faq_overlays[source])
            blob = integration_blob(REPO, self.enrolled['git_source_commit'], source, MAX_BLOB)
            self.assertEqual(sha(before), row['before'], source)
            self.assertEqual(sha(blob), pin['sha256'], source)
            prior.append(before)
            final.append(blob)
        return prior, final

    def test_exact_scope_configuration_and_hashes_are_not_payload_defined(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual([r['operation'] for r in self.rows], ['replace']*4 + ['overlay']*2)
        self.assertEqual([len(x['edits']) for x in self.overlays.values()], [2, 1])
        self.assertFalse(json.loads(self.manifest)['deployment_authorized'])
        self.assertTrue(all('robot_gpu_launch.php' not in row['destination']
                            and '/routes/' not in row['destination']
                            and '/Payment' not in row['destination']
                            and '/RobotGpuOrders' not in row['destination']
                            and '/RobotGpuExpiry' not in row['destination'] for row in self.rows))
        for mutation in (
                lambda m: m.update(deployment_authorized=True),
                lambda m: m['files'][0].update(destination='servernet_app/config/robot_gpu_launch.php'),
                lambda m: m['files'][-1].update(after='1'*64),
                lambda m: m['files'].reverse(),
                lambda m: m['files'].append(copy.deepcopy(m['files'][0]))):
            candidate = json.loads(self.manifest)
            mutation(candidate)
            raw = canonical(candidate)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, self.raw, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_gpu_preview_followup_profile'):
                validate_metadata(raw, self.raw, self.enrolled | {'manifest_sha256': sha(raw)})
        with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_preview_followup_transaction_scope'):
            validate_transaction_scope(self.rows[:-1], release=GPU_PREVIEW_FOLLOWUP_RELEASE)

    def test_pinned_git_data_and_contextual_reconstruction(self):
        git(REPO, 'merge-base', '--is-ancestor', self.enrolled['manifest_commit'], 'HEAD')
        git(REPO, 'merge-base', '--is-ancestor', self.enrolled['git_source_commit'], 'refs/remotes/origin/develop')
        folder = 'scripts/releases/'+GPU_PREVIEW_FOLLOWUP_RELEASE
        self.assertEqual(integration_blob(REPO, self.enrolled['manifest_commit'], folder+'/manifest.json',
                                          MAX_JSON), self.manifest)
        self.assertEqual(integration_blob(REPO, self.enrolled['manifest_commit'],
                                          folder+'/reconciliation-overlays.json', MAX_JSON), self.raw)
        preimages, sources = self.blobs()
        for row, before, source in zip(self.rows, preimages, sources, strict=True):
            if row['operation'] == 'replace':
                self.assertEqual(sha(source), row['after'])
                continue
            entry = self.overlays[row['source']]
            candidate = reproduce(before, entry)
            self.assertEqual(sha(candidate), row['after'])
            if row['source'].endswith('/InternationalMarketController.php'):
                self.assertIn(b"abort_unless(InternationalMarket::isPublished($marketLocale)", candidate)
                self.assertNotIn(b'currentSharedHomeLocale()', candidate)
                block = source[source.index(b"        if ($marketPage === 'gpu') {"):
                               source.index(b"        return view('pages.international-market', $market);")]
                self.assertIn(block, candidate)
                self.assertIn(b'->cards(false)', candidate)
            else:
                original = integration_blob(REPO, PRICE_SOURCE_COMMIT, row['source'], MAX_BLOB)
                faq_entry = self.faq_overlays[row['source']]
                self.assertEqual(source, reproduce(original, faq_entry | {
                    'source_sha256': sha(original), 'proposed_sha256': sha(source)}))
                self.assertIn(b'id="gpu-storage-disclosure"', before)
                self.assertIn(b'id="gpu-storage-disclosure"', candidate)
                historical = integration_blob(REPO, PRIOR_VIEW_COMMIT, row['source'], MAX_BLOB)
                price_edit = entry['edits'][0]
                price_only = historical.replace(price_edit['old'].encode(), price_edit['new'].encode(), 1)
                self.assertEqual(candidate, reproduce(price_only, faq_entry | {
                    'source_sha256': sha(price_only), 'proposed_sha256': sha(candidate)}))
            unaffected = b'\n/* separate fixture */\n'
            self.assertEqual(candidate+unaffected, reproduce(before+unaffected, entry | {
                'source_sha256': sha(before+unaffected), 'proposed_sha256': sha(candidate+unaffected)}))

    def test_closed_source_and_public_dependencies_are_rechecked_before_writes(self):
        home = Path('/unused')
        with patch('release_operator.read_relative') as read, patch('release_operator.sha') as digest:
            read.side_effect = [(p.encode(), 0o644) for p, _ in DEPENDENCIES]
            digest.side_effect = [h for _, h in DEPENDENCIES]
            check_gpu_preview_dependencies(home, GPU_PREVIEW_FOLLOWUP_RELEASE)
            self.assertEqual([call.args for call in read.call_args_list],
                             [(home, p) for p, _ in DEPENDENCIES])
        with patch('release_operator.read_relative', return_value=(b'changed', 0o644)):
            with self.assertRaisesRegex(ReleaseError, 'gpu_preview_closed_dependency_drift'):
                check_gpu_preview_dependencies(home, GPU_PREVIEW_FOLLOWUP_RELEASE)
        with TemporaryDirectory() as temp:
            root = Path(temp)
            capsule = root/'capsule'
            capsule.mkdir(mode=0o700)
            with (patch('release_operator.load_bundle', return_value=(self.manifest, self.rows, self.overlays, [])),
                  patch('release_operator.shared_locks'), patch('release_operator.check_caches'),
                  patch('release_operator.check_gpu_preview_dependencies',
                        side_effect=ReleaseError('closed_gate_changed')), patch('release_operator.target_dir') as target):
                with self.assertRaisesRegex(ReleaseError, 'closed_gate_changed'):
                    prepare(root, capsule, self.enrolled, 120)
                target.assert_not_called()

    def test_signed_and_delegated_windows_bind_closed_preview_contract(self):
        state = Path(GPU_PREVIEW_FOLLOWUP_RELEASE+'-'+'1'*24)
        plan = identity(self.enrolled, state, self.manifest, b'fixture-key', self.rows)
        self.assertEqual(plan['rollout_contract'], GPU_PREVIEW_FOLLOWUP_ROLLOUT)
        approval = approval_for(plan, 'apply', 120, 2000000000)
        self.assertTrue(approval['dedicated_gpu_preview_paid_contract_closed_confirmed_by_owner'])
        self.assertFalse(approval['activation_included'])
        auth = {'mode': 'owner_delegated', 'policy_id': 'a'*32, 'policy_sha256': 'b'*64}
        delegated = identity(self.enrolled, state, self.manifest, None, self.rows, auth)
        window = approval_for(delegated, 'apply', 120, 2000000000)
        self.assertEqual(window['rollout_contract'], GPU_PREVIEW_FOLLOWUP_ROLLOUT)
        self.assertNotIn('dedicated_gpu_preview_paid_contract_closed_confirmed_by_owner', window)
        self.assertEqual(window['authorization'], auth)

    def test_all_exact_six_paths_install_and_rollback_on_disposable_git_preimages(self):
        before, sources = self.blobs()
        with TemporaryDirectory() as temp:
            home = Path(temp).resolve()
            state = home/'deploy-backups/web-release-executor/fixture'
            state.mkdir(parents=True, mode=0o700)
            (home/'deploy-backups').chmod(0o700)
            state.parent.chmod(0o700)
            for row, data in zip(self.rows, before, strict=True):
                dest = home/row['destination']
                dest.parent.mkdir(parents=True, exist_ok=True)
                dest.write_bytes(data)
                dest.chmod(0o640)
            for rel in SHARED:
                lock = home/rel
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)
            candidates = checked_candidates(home, self.rows, self.overlays, sources)
            with shared_locks(home):
                result = install(home, state, self.rows, candidates, release=GPU_PREVIEW_FOLLOWUP_RELEASE)
            self.assertEqual(result['status'], 'installed_pending_activation_and_http')
            self.assertEqual(result['files'], 6)
            for row in self.rows:
                self.assertEqual(sha((home/row['destination']).read_bytes()), row['after'])
            with shared_locks(home):
                result = rollback(home, state, self.rows, release=GPU_PREVIEW_FOLLOWUP_RELEASE)
            self.assertEqual(result['status'], 'rolled_back_pending_activation_and_http')
            for row, data in zip(self.rows, before, strict=True):
                self.assertEqual((home/row['destination']).read_bytes(), data)


if __name__ == '__main__':
    unittest.main()
