"""Exercise the fixed SEO packet without writing production or issuing approvals."""

import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

from assemble import git, integration_blob
from bundle import (MAX_BLOB, MAX_JSON, canonical, profile, reproduce, sha,
                    validate_metadata)
from release_operator import (SEO_DISCOVERY_ROLLOUT, approval_for,
                              check_seo_dependency, identity)
from seo_discovery_release_scope import (
    SEO_DISCOVERY_MANIFEST_COMMIT, SEO_DISCOVERY_RELEASE,
    expected_profile, expected_rows,
)
from seo_discovery_scope import (
    SEO_DISCOVERY_BASE_COMMIT, SEO_DISCOVERY_DEPENDENCY,
    SEO_DISCOVERY_SOURCE_COMMIT, SEO_DISCOVERY_PATHS,
)
from transaction import ReleaseError, install, rollback, shared_locks, SHARED, validate_transaction_scope

HERE = Path(__file__).resolve().parent
REPO = HERE.parents[1]
FOLDER = REPO / 'scripts/releases' / SEO_DISCOVERY_RELEASE
MANIFEST = (FOLDER / 'manifest.json').read_bytes()
OVERLAYS = (FOLDER / 'reconciliation-overlays.json').read_bytes()


class SeoDiscoveryEnrollmentTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(SEO_DISCOVERY_RELEASE)
        self.rows, self.overlays = validate_metadata(MANIFEST, OVERLAYS, self.enrolled)

    def test_exact_eight_row_profile_and_live_pins(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual([(r['source'], r['destination'], r['operation']) for r in self.rows],
                         list(SEO_DISCOVERY_PATHS))
        self.assertEqual(len(self.rows), 8)
        self.assertEqual(len({r['source'] for r in self.rows}), 7)
        self.assertEqual(self.rows[-2]['before'], self.rows[-1]['before'])
        self.assertEqual(self.rows[-2]['after'], self.rows[-1]['after'])
        self.assertEqual([len(self.overlays[r['source']]['edits']) for r in self.rows
                          if r['operation'] == 'overlay'], [5, 1])
        self.assertFalse(json.loads(MANIFEST)['deployment_authorized'])
        self.assertNotIn('ConsoleHost.php', MANIFEST.decode())

    def test_metadata_and_profile_cannot_be_rebased_by_payload(self):
        for mutate in (
                lambda m: m.update(deployment_authorized=True),
                lambda m: m['files'][0].update(destination='servernet_app/.env'),
                lambda m: m['files'][0].update(before='1' * 64),
                lambda m: m['files'][-1].update(after='2' * 64),
                lambda m: m['files'].append(copy.deepcopy(m['files'][0])),
        ):
            manifest = json.loads(MANIFEST)
            mutate(manifest)
            raw = canonical(manifest)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, OVERLAYS, self.enrolled)
            # Even a caller-modified profile with the new checksum is refused.
            with self.assertRaisesRegex(ReleaseError, 'unexpected_seo_discovery_profile'):
                validate_metadata(raw, OVERLAYS, self.enrolled | {'manifest_sha256': sha(raw)})
        overlays = copy.deepcopy(self.overlays)
        overlays[self.rows[4]['source']]['edits'][-1]['new'] += ' '
        raw = canonical(overlays)
        with self.assertRaises(ReleaseError):
            validate_metadata(MANIFEST, raw, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'unexpected_seo_discovery_profile'):
            validate_metadata(MANIFEST, raw, self.enrolled | {'overlay_sha256': sha(raw)})

    def test_transaction_exceptions_are_not_generic(self):
        validated = validate_transaction_scope(self.rows, release=SEO_DISCOVERY_RELEASE)
        self.assertEqual(validated, [{k: row[k] for k in ('destination', 'before', 'after')}
                                     for row in self.rows])
        for release in (None, 'international-market-pilot-20261128', 'browser-push-source-a-20261129',
                        'seo-discovery-source-20261131'):
            with self.subTest(release=release), self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
                validate_transaction_scope(self.rows, release=release)
        for change in (
                self.rows[:-1], self.rows[::-1],
                [self.rows[0] | {'operation': 'add'}, *self.rows[1:]],
                [self.rows[0] | {'source': 'website/resources/content/other.php'}, *self.rows[1:]],
                [self.rows[0] | {'destination': 'servernet_app/resources/content/other.php'}, *self.rows[1:]],
                [*self.rows[:-1], self.rows[-1] | {'destination': 'public_html/anything.txt'}],
                [*self.rows[:-1], self.rows[-1] | {'before': '1' * 64}],
                [*self.rows[:-1], self.rows[-1] | {'after': '2' * 64}],
                [self.rows[0], *self.rows],
                [*self.rows, {'destination': 'servernet_app/.env', 'before': '1' * 64,
                              'after': '2' * 64, 'operation': 'replace'}],
        ):
            with self.subTest(count=len(change)), self.assertRaisesRegex(ReleaseError, 'invalid_seo_discovery_transaction_scope'):
                validate_transaction_scope(change, release=SEO_DISCOVERY_RELEASE)
        # Previously permitted ordinary transactions remain unchanged.
        self.assertEqual(validate_transaction_scope([self.rows[1]]),
                         [{k: self.rows[1][k] for k in ('destination', 'before', 'after')}])

    def test_both_install_and_rollback_reject_unenrolled_rows_before_io(self):
        with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
            install(Path('/unused-home'), Path('/unused-state'), self.rows, [])
        with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
            rollback(Path('/unused-home'), Path('/unused-state'), self.rows)
        with self.assertRaisesRegex(ReleaseError, 'invalid_seo_discovery_transaction_scope'):
            install(Path('/unused-home'), Path('/unused-state'), self.rows[:-1], [],
                    release=SEO_DISCOVERY_RELEASE)
        with self.assertRaisesRegex(ReleaseError, 'invalid_seo_discovery_transaction_scope'):
            rollback(Path('/unused-home'), Path('/unused-state'), self.rows[:-1],
                     release=SEO_DISCOVERY_RELEASE)

    def test_scope_preserves_signed_attempt_contract(self):
        state = Path(SEO_DISCOVERY_RELEASE + '-' + '1' * 24)
        plan = identity(self.enrolled, state, MANIFEST, b'synthetic-signer', self.rows)
        self.assertEqual(plan['rollout_contract'], SEO_DISCOVERY_ROLLOUT)
        self.assertEqual(plan['manifest_commit'], SEO_DISCOVERY_MANIFEST_COMMIT)
        approval = approval_for(plan, 'apply', 600, 2000000000)
        self.assertTrue(approval['seo_scope_preserves_sitemap_language_gates_and_defers_mail_confirmed_by_owner'])
        self.assertEqual(approval['plan_sha256'], sha(canonical(plan)))
        self.assertFalse(approval['activation_included'])
        self.assertEqual(approval['expires_at'] - approval['not_before'], 600)
        restored = approval_for(plan, 'rollback', 600, 2000000000)
        self.assertEqual(restored['action'], 'rollback')
        self.assertNotIn('seo_scope_preserves_sitemap_language_gates_and_defers_mail_confirmed_by_owner',
                         restored)
        with self.assertRaisesRegex(ReleaseError, 'invalid_seo_discovery_rollout'):
            approval_for(plan | {'rollout_contract': 'changed'}, 'apply', 600, 2000000000)

    def test_compatibility_dependency_is_revalidated_for_seo_only(self):
        destination, allowed = SEO_DISCOVERY_DEPENDENCY
        with patch('release_operator.read_relative') as read:
            with patch('release_operator.sha', return_value=allowed[0]):
                check_seo_dependency(Path('/unused'), SEO_DISCOVERY_RELEASE)
                read.assert_called_once_with(Path('/unused'), destination)
            read.reset_mock()
            with patch('release_operator.sha', return_value='1' * 64):
                with self.assertRaisesRegex(ReleaseError, 'seo_market_dependency_drift'):
                    check_seo_dependency(Path('/unused'), SEO_DISCOVERY_RELEASE)
            read.reset_mock()
            check_seo_dependency(Path('/unused'), 'international-market-pilot-20261128')
            read.assert_not_called()

    def test_exact_path_handling_and_rollback_on_disposable_files(self):
        # Synthetic candidate pins substitute only inside this test; the
        # real immutable rows are tested separately above.
        with TemporaryDirectory() as temp:
            home = Path(temp).resolve()
            root = home / 'deploy-backups/web-release-executor'
            root.mkdir(parents=True, mode=0o700)
            (home/'deploy-backups').chmod(0o700)
            state = root / 'fixture'
            state.mkdir(mode=0o700)
            rows = copy.deepcopy(self.rows)
            before = []
            candidates = []
            for index, row in enumerate(rows):
                target = home / row['destination']
                target.parent.mkdir(parents=True, exist_ok=True)
                key = 'robots' if index >= 6 else str(index)
                old = ('before-'+key).encode()
                new = ('after-'+key).encode()
                target.write_bytes(old)
                target.chmod(0o640)
                row['before'], row['after'] = sha(old), sha(new)
                before.append(old)
                candidates.append(new)
            for relative in SHARED:
                lock = home/relative
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.write_bytes(b'')
                lock.chmod(0o600)
            with patch('transaction.seo_discovery_rows', return_value=rows):
                with shared_locks(home):
                    result = install(home, state, rows, candidates, release=SEO_DISCOVERY_RELEASE)
                    self.assertEqual(result['status'], 'installed_pending_activation_and_http')
                for row, candidate in zip(rows, candidates, strict=True):
                    target = home/row['destination']
                    self.assertEqual(target.read_bytes(), candidate)
                    self.assertEqual(target.stat().st_mode & 0o777, 0o640)
                with shared_locks(home):
                    result = rollback(home, state, rows, release=SEO_DISCOVERY_RELEASE)
                    self.assertEqual(result['status'], 'rolled_back_pending_activation_and_http')
                for row, original in zip(rows, before, strict=True):
                    target = home/row['destination']
                    self.assertEqual(target.read_bytes(), original)
                    self.assertEqual(target.stat().st_mode & 0o777, 0o640)


class SeoDiscoveryPinnedGitTest(unittest.TestCase):
    def test_immutable_metadata_and_source_blobs_are_regular_and_exact(self):
        enrolled = profile(SEO_DISCOVERY_RELEASE)
        git(REPO, 'merge-base', '--is-ancestor', enrolled['manifest_commit'], 'HEAD')
        git(REPO, 'merge-base', '--is-ancestor', enrolled['git_source_commit'], 'refs/remotes/origin/develop')
        git(REPO, 'merge-base', '--is-ancestor', SEO_DISCOVERY_BASE_COMMIT, enrolled['git_source_commit'])
        folder = f'scripts/releases/{SEO_DISCOVERY_RELEASE}'
        self.assertEqual(integration_blob(REPO, enrolled['manifest_commit'], f'{folder}/manifest.json', MAX_JSON),
                         MANIFEST)
        self.assertEqual(integration_blob(REPO, enrolled['manifest_commit'],
                                          f'{folder}/reconciliation-overlays.json', MAX_JSON), OVERLAYS)
        rows, overlays = validate_metadata(MANIFEST, OVERLAYS, enrolled)
        original = json.loads((HERE/'seo-discovery-preview.json').read_bytes())
        for pin, row, prior in zip(enrolled['git_blobs'], rows, original['files'], strict=True):
            base = integration_blob(REPO, SEO_DISCOVERY_BASE_COMMIT, row['source'], MAX_BLOB)
            source = integration_blob(REPO, SEO_DISCOVERY_SOURCE_COMMIT, row['source'], MAX_BLOB)
            self.assertEqual(sha(source), pin['sha256'])
            self.assertEqual(row['before'], prior['before'])
            if row['operation'] == 'replace':
                self.assertEqual(sha(source), row['after'])
                self.assertEqual(sha(base), row['before'])
            else:
                entry = overlays[row['source']]
                # Re-anchor only; prove the transformation of the reviewed
                # Git source is still exactly the previously tested patch.
                self.assertEqual(source, reproduce(base, entry | {
                    'source_sha256': sha(base), 'proposed_sha256': sha(source)}))
                if row['source'].endswith('/SiteController.php'):
                    self.assertEqual(entry['edits'][:4], prior['edits'][:4])
                    self.assertNotIn('public function sitemap(', entry['edits'][-1]['old'])
                    self.assertNotIn('public function sitemap(', entry['edits'][-1]['new'])
                    # A distinct sitemap body must remain byte-exact.
                    previous_body = b'        return $this->urlsetResponse($this->sitemapEntries());\n'
                    independent_body = b'        return $this->independentlyMaintainedSitemap();\n'
                    self.assertEqual(base.count(previous_body), 1)
                    diverged = base.replace(previous_body, independent_body, 1)
                    candidate = source.replace(previous_body, independent_body, 1)
                    self.assertEqual(candidate, reproduce(diverged, entry | {
                        'source_sha256': sha(diverged), 'proposed_sha256': sha(candidate)}))
                else:
                    self.assertEqual(entry['edits'], prior['edits'])


if __name__ == '__main__':
    unittest.main()
