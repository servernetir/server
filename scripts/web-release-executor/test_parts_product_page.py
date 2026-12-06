"""Verify the exact owner-approved parts product page rollout and its rollback."""

import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

from assemble import git, integration_blob
from bundle import MAX_BLOB, MAX_JSON, canonical, checked_candidates, profile, sha, validate_metadata
from parts_product_page_scope import (
    PARTS_PAGE_RELEASE, PARTS_PAGE_ROLLOUT, SOURCE_BASE, DEPENDENCIES, expected_profile, expected_rows,
)
from release_operator import approval_for, identity, check_gpu_preview_dependencies, prepare
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
FOLDER = REPO/'scripts/releases'/PARTS_PAGE_RELEASE
LOCALES = ('fa', 'en', 'tr', 'az', 'ru', 'fr', 'ar')


class PartsProductPageTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(PARTS_PAGE_RELEASE)
        self.manifest = (FOLDER/'manifest.json').read_bytes()
        self.raw = (FOLDER/'reconciliation-overlays.json').read_bytes()
        self.rows, self.overlays = validate_metadata(self.manifest, self.raw, self.enrolled)

    def blobs(self):
        old, new = [], []
        for row, pin in zip(self.rows, self.enrolled['git_blobs'], strict=True):
            after = integration_blob(REPO, self.enrolled['git_source_commit'], row['source'], MAX_BLOB)
            self.assertEqual(sha(after), row['after'])
            self.assertEqual(sha(after), pin['sha256'])
            if row['operation'] == 'add':
                self.assertIsNone(row['before'])
                with self.assertRaises(Exception):
                    integration_blob(REPO, SOURCE_BASE, row['source'], MAX_BLOB)
                old.append(None)
            else:
                before = integration_blob(REPO, SOURCE_BASE, row['source'], MAX_BLOB)
                self.assertEqual(sha(before), row['before'])
                old.append(before)
            new.append(after)
        return old, new

    def test_exact_presentation_scope_rejects_tampering(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual(self.overlays, {})
        self.assertEqual([r['operation'] for r in self.rows], ['add']*10 + ['replace']*2)
        self.assertEqual([r['source'] for r in self.rows],
                         [f'website/lang/{locale}/part_page.php' for locale in LOCALES] + [
                          'website/public/assets/css/part-v2.css', 'website/public/assets/js/part-v2.js',
                          'website/resources/views/partials/part-emblem.blade.php',
                          'website/resources/views/partials/hardware-stock-quote.blade.php',
                          'website/resources/views/pages/part-detail.blade.php'])
        self.assertTrue(all(r['destination'].startswith(('servernet_app/lang/', 'servernet_app/resources/views/',
                                                         'public_html/assets/')) for r in self.rows))
        for mutate in (
                lambda m: m.update(deployment_authorized=True),
                lambda m: m['files'][0].update(destination='servernet_app/config/app.php'),
                lambda m: m['files'][-1].update(after='1'*64),
                lambda m: m['files'].reverse(),
                lambda m: m['files'].pop()):
            obj = json.loads(self.manifest)
            mutate(obj)
            raw = canonical(obj)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, self.raw, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_parts_page_profile'):
                validate_metadata(raw, self.raw, self.enrolled | {'manifest_sha256': sha(raw)})
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, canonical({'unexpected': []}), self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_parts_page_transaction_scope'):
            validate_transaction_scope(self.rows[:-1], release=PARTS_PAGE_RELEASE)

    def test_pinned_git_inputs_and_dictionary_parity(self):
        git(REPO, 'merge-base', '--is-ancestor', self.enrolled['manifest_commit'], 'HEAD')
        git(REPO, 'merge-base', '--is-ancestor', self.enrolled['git_source_commit'], 'refs/remotes/origin/develop')
        path = 'scripts/releases/'+PARTS_PAGE_RELEASE
        self.assertEqual(integration_blob(REPO, self.enrolled['manifest_commit'], path+'/manifest.json',
                                          MAX_JSON), self.manifest)
        self.assertEqual(integration_blob(REPO, self.enrolled['manifest_commit'], path+'/reconciliation-overlays.json',
                                          MAX_JSON), self.raw)
        old, new = self.blobs()
        import re
        keys = [set(re.findall(rb"(?m)^    '([a-z_]+)' =>", blob)) for blob in new[:7]]
        self.assertEqual(len(keys[0]), 17)
        self.assertTrue(all(k == keys[0] for k in keys))
        page = new[-1]
        self.assertNotIn(b"@section('noindex'", page)
        self.assertNotIn(b'<?', page)
        for contract in (b'class="sp-main"', b'class="sp-detail-name"', b'class="sp-spec-table"',
                         b'class="sp-body"', b"@include('partials.part-emblem'", b"'@type' => 'FAQPage'"):
            self.assertIn(contract, page)
        # The shared quote partial stays backward compatible for every other caller.
        self.assertIn(b"$quoteLabel ?? (isset($quoteSlug) ? __('part_finder.quote_cta') : __('shop_seo.stock_cta'))", new[-2])
        self.assertEqual(old[-2].replace(b"{{ isset($quoteSlug) ? __('part_finder.quote_cta') : __('shop_seo.stock_cta') }}",
                                         b"{{ $quoteLabel ?? (isset($quoteSlug) ? __('part_finder.quote_cta') : __('shop_seo.stock_cta')) }}"), new[-2])

    def test_dependencies_fail_before_preparing_candidate(self):
        home = Path('/unused')
        with patch('release_operator.read_relative') as read, patch('release_operator.sha') as digest:
            read.side_effect = [(p.encode(), 0o644) for p, _ in DEPENDENCIES]
            digest.side_effect = [h for _, h in DEPENDENCIES]
            check_gpu_preview_dependencies(home, PARTS_PAGE_RELEASE)
            self.assertEqual([call.args for call in read.call_args_list], [(home, p) for p, _ in DEPENDENCIES])
        with patch('release_operator.read_relative', return_value=(b'changed', 0o644)):
            with self.assertRaisesRegex(ReleaseError, 'parts_page_dependency_drift'):
                check_gpu_preview_dependencies(home, PARTS_PAGE_RELEASE)
        with TemporaryDirectory() as temp:
            root = Path(temp)
            capsule = root/'capsule'
            capsule.mkdir(mode=0o700)
            with (patch('release_operator.load_bundle', return_value=(self.manifest, self.rows, self.overlays, [])),
                  patch('release_operator.shared_locks'), patch('release_operator.check_caches'),
                  patch('release_operator.check_gpu_preview_dependencies', side_effect=ReleaseError('drift')),
                  patch('release_operator.target_dir') as target):
                with self.assertRaisesRegex(ReleaseError, 'drift'):
                    prepare(root, capsule, self.enrolled, 120)
                target.assert_not_called()

    def test_signed_and_delegated_plans_remain_presentation_only(self):
        state = Path(PARTS_PAGE_RELEASE+'-'+'1'*24)
        plan = identity(self.enrolled, state, self.manifest, b'fixture-key', self.rows)
        self.assertEqual(plan['rollout_contract'], PARTS_PAGE_ROLLOUT)
        approval = approval_for(plan, 'apply', 120, 2000000000)
        self.assertTrue(approval['parts_product_page_presentation_only_approved_by_owner'])
        self.assertFalse(approval['activation_included'])
        auth = {'mode': 'owner_delegated', 'policy_id': 'a'*32, 'policy_sha256': 'b'*64}
        delegated = identity(self.enrolled, state, self.manifest, None, self.rows, auth)
        window = approval_for(delegated, 'apply', 120, 2000000000)
        self.assertEqual(window['rollout_contract'], PARTS_PAGE_ROLLOUT)
        self.assertEqual(window['authorization'], auth)

    def test_all_twelve_paths_install_and_rollback_on_disposable_preimages(self):
        old, new = self.blobs()
        with TemporaryDirectory() as temp:
            home = Path(temp).resolve()
            state = home/'deploy-backups/web-release-executor/fixture'
            state.mkdir(parents=True, mode=0o700)
            (home/'deploy-backups').chmod(0o700)
            state.parent.chmod(0o700)
            for row, data in zip(self.rows, old, strict=True):
                dest = home/row['destination']
                dest.parent.mkdir(parents=True, exist_ok=True)
                if data is not None:
                    dest.write_bytes(data)
                    dest.chmod(0o640)
            for rel in SHARED:
                lock = home/rel
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)
            candidates = checked_candidates(home, self.rows, self.overlays, new)
            with shared_locks(home):
                result = install(home, state, self.rows, candidates, release=PARTS_PAGE_RELEASE)
            self.assertEqual(result['status'], 'installed_pending_activation_and_http')
            self.assertEqual(result['files'], 12)
            for row, after in zip(self.rows, new, strict=True):
                self.assertEqual((home/row['destination']).read_bytes(), after)
            with shared_locks(home):
                result = rollback(home, state, self.rows, release=PARTS_PAGE_RELEASE)
            self.assertEqual(result['status'], 'rolled_back_pending_activation_and_http')
            for row, before in zip(self.rows, old, strict=True):
                dest = home/row['destination']
                if before is None:
                    self.assertFalse(dest.exists())
                else:
                    self.assertEqual(dest.read_bytes(), before)


if __name__ == '__main__':
    unittest.main()
