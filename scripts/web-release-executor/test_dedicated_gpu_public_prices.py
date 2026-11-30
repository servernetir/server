"""Fixed public-price source packet tests. No live API or runtime is touched."""

import copy
import json
import re
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

from assemble import git, integration_blob
from bundle import (MAX_BLOB, MAX_JSON, canonical, profile, reproduce, sha,
                    validate_metadata)
from dedicated_gpu_public_prices_scope import (
    GPU_PUBLIC_PRICES_RELEASE, GPU_PUBLIC_PRICES_PATHS, GPU_PUBLIC_PRICES_BASE_COMMIT,
    GPU_PUBLIC_PRICES_PRIOR_MODEL_COMMIT, GPU_PUBLIC_PRICES_PRIOR_MODEL_PATCH_SHA256,
    expected_profile, expected_rows,
)
from release_operator import (
    GPU_PUBLIC_PRICES_ROLLOUT, approval_for, identity, prepare,
)
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

HERE = Path(__file__).resolve().parent
REPO = HERE.parents[1]
FOLDER = REPO / 'scripts/releases' / GPU_PUBLIC_PRICES_RELEASE
ATTESTATION = 'dedicated_gpu_public_prices_only_paid_contract_closed_confirmed_by_owner'


class DedicatedGpuPublicPricesTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(GPU_PUBLIC_PRICES_RELEASE)
        self.manifest = (FOLDER/'manifest.json').read_bytes()
        self.overlay_bytes = (FOLDER/'reconciliation-overlays.json').read_bytes()
        self.rows, self.overlays = validate_metadata(self.manifest, self.overlay_bytes, self.enrolled)

    def test_exact_prices_only_scope_and_order(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual(len(self.rows), 21)
        self.assertEqual([(row['source'], row['destination'], row['operation']) for row in self.rows],
                         list(GPU_PUBLIC_PRICES_PATHS))
        self.assertEqual([row['operation'] for row in self.rows].count('add'), 13)
        self.assertEqual([row['operation'] for row in self.rows].count('replace'), 4)
        self.assertEqual([len(entry['edits']) for entry in self.overlays.values()], [8, 1, 2, 1])
        self.assertEqual(self.rows[0]['source'], 'website/config/robot_gpu_launch.php')
        self.assertEqual(self.rows[-1]['destination'], 'servernet_app/routes/console.php')
        self.assertFalse(json.loads(self.manifest)['deployment_authorized'])
        for row in self.rows:
            self.assertTrue(row['destination'].startswith('servernet_app/'))
            self.assertFalse(any(word in row['source'] for word in
                                 ('PaymentController', 'CloudStoreController', 'Provisioner',
                                  'migrations/', 'composer.', 'routes/web.php', '.env')))

    def test_digest_and_exact_scope_cannot_be_rebased_by_payload(self):
        for mutate in (
                lambda m: m.update(deployment_authorized=True),
                lambda m: m['files'][0].update(destination='servernet_app/.env'),
                lambda m: m['files'][0].update(after='1' * 64),
                lambda m: m['files'][-1].update(before='2' * 64),
                lambda m: m['files'].reverse(),
                lambda m: m['files'].append(copy.deepcopy(m['files'][0])),
        ):
            attempted = json.loads(self.manifest)
            mutate(attempted)
            raw = canonical(attempted)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, self.overlay_bytes, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_gpu_public_prices_profile'):
                validate_metadata(raw, self.overlay_bytes,
                                  self.enrolled | {'manifest_sha256': sha(raw)})
        altered = copy.deepcopy(self.overlays)
        next(iter(altered.values()))['edits'][0]['new'] += ' '
        raw = canonical(altered)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, raw, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'unexpected_gpu_public_prices_profile'):
            validate_metadata(self.manifest, raw, self.enrolled | {'overlay_sha256': sha(raw)})

    def test_prepare_install_and_rollback_share_the_exact_scope(self):
        projected = [{k: row[k] for k in ('destination', 'before', 'after')} for row in self.rows]
        self.assertEqual(validate_transaction_scope(self.rows, release=GPU_PUBLIC_PRICES_RELEASE), projected)
        for changed in (self.rows[:-1], self.rows[::-1],
                        [self.rows[0] | {'after': '3' * 64}, *self.rows[1:]],
                        [*self.rows[:-1], self.rows[-1] | {'destination': 'servernet_app/routes/web.php'}]):
            with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_public_prices_transaction_scope'):
                validate_transaction_scope(changed, release=GPU_PUBLIC_PRICES_RELEASE)
        with TemporaryDirectory() as temp:
            home = Path(temp)
            capsule = home / 'capsule'
            capsule.mkdir(mode=0o700)
            with (patch('release_operator.load_bundle',
                        return_value=(self.manifest, self.rows[:-1], self.overlays, [])),
                  patch('release_operator.shared_locks') as locks):
                with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_public_prices_transaction_scope'):
                    prepare(home, capsule, self.enrolled, 120)
                locks.assert_not_called()

    def test_owner_attestation_is_bound_to_the_prices_only_plan(self):
        attempt = Path(GPU_PUBLIC_PRICES_RELEASE + '-' + '1' * 24)
        plan = identity(self.enrolled, attempt, self.manifest, b'fixture-signer', self.rows)
        self.assertEqual(plan['rollout_contract'], GPU_PUBLIC_PRICES_ROLLOUT)
        approval = approval_for(plan, 'apply', 600, 2000000000)
        self.assertIs(approval[ATTESTATION], True)
        self.assertEqual(approval['plan_sha256'], sha(canonical(plan)))
        self.assertIs(approval['activation_included'], False)
        self.assertNotIn(ATTESTATION, approval_for(plan, 'rollback', 600, 2000000000))
        with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_public_prices_rollout'):
            approval_for(plan | {'rollout_contract': 'paid-checkout'}, 'apply', 600, 2000000000)
        other = identity(self.enrolled, Path(GPU_PUBLIC_PRICES_RELEASE + '-' + '2' * 24),
                         self.manifest, b'fixture-signer', self.rows)
        self.assertNotEqual(approval_for(other, 'apply', 600, 2000000000), approval)

    def test_all_21_paths_install_and_rollback_on_disposable_fixture(self):
        with TemporaryDirectory(prefix='gpu-prices-offline-test-') as temp:
            home = Path(temp).resolve()
            root = home/'deploy-backups/web-release-executor'
            root.mkdir(parents=True, mode=0o700)
            (home/'deploy-backups').chmod(0o700)
            state = root/'fixture'
            state.mkdir(mode=0o700)
            rows = copy.deepcopy(self.rows)
            originals, candidates = [], []
            for n, row in enumerate(rows):
                dest = home/row['destination']
                dest.parent.mkdir(parents=True, exist_ok=True)
                before = None if row['operation'] == 'add' else f'fixture-before-{n}'.encode()
                after = f'fixture-after-{n}'.encode()
                if before is not None:
                    dest.write_bytes(before)
                    dest.chmod(0o640)
                row.update(before=sha(before) if before is not None else None, after=sha(after))
                originals.append(before)
                candidates.append(after)
            protected = home/'servernet_app/config/independent.php'
            protected.write_bytes(b'independent fixture')
            for relative in SHARED:
                lock = home/relative
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)
            # Substitute only synthetic pins inside this disposable test.
            with patch('transaction.gpu_public_prices_rows', return_value=rows):
                with shared_locks(home):
                    result = install(home, state, rows, candidates, release=GPU_PUBLIC_PRICES_RELEASE)
                self.assertEqual(result['status'], 'installed_pending_activation_and_http')
                self.assertEqual(result['files'], 21)
                for row, candidate in zip(rows, candidates, strict=True):
                    self.assertEqual((home/row['destination']).read_bytes(), candidate)
                with shared_locks(home):
                    restored = rollback(home, state, rows, release=GPU_PUBLIC_PRICES_RELEASE)
                self.assertEqual(restored['status'], 'rolled_back_pending_activation_and_http')
                for row, prior in zip(rows, originals, strict=True):
                    dest = home/row['destination']
                    if prior is None:
                        self.assertFalse(dest.exists())
                    else:
                        self.assertEqual(dest.read_bytes(), prior)
                        self.assertEqual(dest.stat().st_mode & 0o777, 0o640)
                self.assertEqual(protected.read_bytes(), b'independent fixture')

    def historical_model(self, base):
        # The earlier, already-reviewed n8n overlay is precisely the live
        # preimage. Reconstitute it in memory, not from a production snapshot.
        path = 'website/app/Models/CloudPlan.php'
        adjusted_base = integration_blob(REPO, GPU_PUBLIC_PRICES_PRIOR_MODEL_COMMIT, path, MAX_BLOB)
        self.assertEqual(adjusted_base, base)
        prior = integration_blob(REPO, GPU_PUBLIC_PRICES_PRIOR_MODEL_COMMIT,
                                 'scripts/n8n-catalog-seo-release/production-overlay.patch', MAX_BLOB)
        self.assertEqual(sha(prior), GPU_PUBLIC_PRICES_PRIOR_MODEL_PATCH_SHA256)
        sections = re.split(rb'(?m)(?=^@@ )', prior)
        self.assertEqual(sections[0], b'--- a/website/app/Models/CloudPlan.php\n'
                                     b'+++ b/website/app/Models/CloudPlan.php\n')
        self.assertEqual(len(sections), 5)
        for section in sections[1:]:
            lines = section.splitlines(keepends=True)
            header = re.fullmatch(rb'@@ -(\d+),(\d+) \+(\d+),(\d+) @@\n', lines[0])
            self.assertIsNotNone(header)
            self.assertTrue(all(line[:1] in (b' ', b'-', b'+') for line in lines[1:]))
            old = b''.join(line[1:] for line in lines[1:] if line[:1] in (b' ', b'-'))
            new = b''.join(line[1:] for line in lines[1:] if line[:1] in (b' ', b'+'))
            self.assertEqual(old.count(b'\n'), int(header[2]))
            self.assertEqual(new.count(b'\n'), int(header[4]))
            self.assertEqual(adjusted_base.count(old), 1)
            adjusted_base = adjusted_base.replace(old, new, 1)
        return adjusted_base

    def test_source_pins_and_overlays_match_reviewed_git_and_protect_other_edits(self):
        # Metadata is pinned to the independent enrollment commit; in PR CI it
        # is an ancestor of HEAD. The assembler also requires origin/develop.
        git(REPO, 'merge-base', '--is-ancestor', self.enrolled['manifest_commit'], 'HEAD')
        git(REPO, 'merge-base', '--is-ancestor', self.enrolled['git_source_commit'], 'refs/remotes/origin/develop')
        folder = f'scripts/releases/{GPU_PUBLIC_PRICES_RELEASE}'
        self.assertEqual(integration_blob(REPO, self.enrolled['manifest_commit'], f'{folder}/manifest.json', MAX_JSON),
                         self.manifest)
        self.assertEqual(integration_blob(REPO, self.enrolled['manifest_commit'],
                                          f'{folder}/reconciliation-overlays.json', MAX_JSON), self.overlay_bytes)
        for pin, row in zip(self.enrolled['git_blobs'], self.rows, strict=True):
            source = integration_blob(REPO, self.enrolled['git_source_commit'], pin['source'], MAX_BLOB)
            self.assertEqual(sha(source), pin['sha256'])
            if row['operation'] == 'add':
                self.assertIsNone(row['before'])
                self.assertEqual(sha(source), row['after'])
            else:
                base = integration_blob(REPO, GPU_PUBLIC_PRICES_BASE_COMMIT, row['source'], MAX_BLOB)
                if row['operation'] == 'replace':
                    self.assertEqual(sha(base), row['before'])
                    self.assertEqual(sha(source), row['after'])
                else:
                    # Exact patch, not a Git file overwrite or live snapshot.
                    entry = self.overlays[row['source']]
                    if row['source'] == 'website/app/Models/CloudPlan.php':
                        live_basis = self.historical_model(base)
                        self.assertEqual(sha(live_basis), row['before'])
                        candidate = reproduce(live_basis, entry)
                        self.assertEqual(sha(candidate), row['after'])
                        self.assertIn(b"['vpstc', 'ovh'], true) || $this->isRobotGpu()", candidate)
                        self.assertIn(b"whereNotIn('provider', ['vpstc', 'ovh'])", candidate)
                        self.assertIn(b"if (Setting::get('ovh_auto_order_enabled') !== '1') {$off[]='ovh';}",
                                      candidate)
                        self.assertIn('این دو عدد را همیشه با هم عوض کن'.encode(), candidate)
                        # Only the two overlapping admission anchors differ
                        # from the original reviewed Git diff.
                        normalized = copy.deepcopy(entry)
                        for field in ('old', 'new'):
                            normalized['edits'][2][field] = normalized['edits'][2][field].replace(
                                "These VPS catalogues are prepaid monthly; an hourly price does not grant hourly sales.",
                                "VPS.TC's account catalog is prepaid monthly; even a stale/forged hourly cost grants no sale.",
                            ).replace("in_array($this->provider, ['vpstc', 'ovh'], true)",
                                      "$this->provider === 'vpstc'")
                            normalized['edits'][3][field] = normalized['edits'][3][field].replace(
                                "whereNotIn('provider', ['vpstc', 'ovh'])", "where('provider', '!=', 'vpstc')")
                        self.assertEqual(source, reproduce(base, normalized | {
                            'source_sha256': sha(base), 'proposed_sha256': sha(source)}))
                        base, source = live_basis, candidate
                    else:
                        self.assertEqual(source, reproduce(base, entry | {
                            'source_sha256': sha(base), 'proposed_sha256': sha(source)}))
                    independent = b'\n/* fixture: independently maintained text */\n'
                    diverged, result = base + independent, source + independent
                    self.assertEqual(result, reproduce(diverged, entry | {
                        'source_sha256': sha(diverged), 'proposed_sha256': sha(result)}))
            if row['source'] == 'website/config/robot_gpu_launch.php':
                self.assertIn(b"'paid_contract_installed' => false", source)
            if row['source'] == 'website/app/Services/Cloud/RobotGpuSales.php':
                self.assertIn(b"config('robot_gpu_launch.paid_contract_installed', false) === true", source)


if __name__ == '__main__':
    unittest.main()
