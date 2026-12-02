"""Independent fixed-scope KB admission, pin and local transaction tests."""
import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

from assemble import git, integration_blob
from bundle import (MAX_BLOB, MAX_JSON, canonical, checked_candidates, profile,
                    reproduce, sha, validate_metadata)
from release_operator import identity, approval_for
from seo_kb_scope import (SEO_KB_RELEASE, SEO_KB_ROLLOUT, SOURCE_COMMIT,
                           MANIFEST_COMMIT, SITE_SOURCE, expected_profile, expected_rows)
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
FOLDER = REPO / 'scripts/releases' / SEO_KB_RELEASE
MANIFEST = (FOLDER / 'manifest.json').read_bytes()
OVERLAYS = (FOLDER / 'reconciliation-overlays.json').read_bytes()
PRE_PR347 = '2841351a3fe9e10b8bee998bbde5bca15ebadaf7'


class SeoKbScopeTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(SEO_KB_RELEASE)
        self.rows, self.overlays = validate_metadata(MANIFEST, OVERLAYS, self.enrolled)

    def test_exact_four_rows_in_dependency_order(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual([row['destination'] for row in self.rows], [
            'servernet_app/app/Services/DocsRepository.php',
            'servernet_app/app/Http/Controllers/DocsController.php',
            'servernet_app/resources/views/pages/docs-article.blade.php',
            'servernet_app/app/Http/Controllers/SiteController.php',
        ])
        self.assertEqual([row['operation'] for row in self.rows], ['replace', 'replace', 'replace', 'overlay'])
        self.assertFalse(json.loads(MANIFEST)['deployment_authorized'])
        self.assertEqual(set(self.overlays), {SITE_SOURCE})
        self.assertEqual(len(self.overlays[SITE_SOURCE]['edits']), 1)
        self.assertEqual(len(validate_transaction_scope(self.rows, release=SEO_KB_RELEASE)), 4)

    def test_payload_cannot_change_pins_or_scope(self):
        for change in ({'before': '1' * 64}, {'after': '2' * 64},
                       {'destination': 'servernet_app/.env'}, {'operation': 'add'}):
            manifest = json.loads(MANIFEST)
            manifest['files'][0].update(change)
            raw = canonical(manifest)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, OVERLAYS, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_seo_kb_profile'):
                validate_metadata(raw, OVERLAYS, self.enrolled | {'manifest_sha256': sha(raw)})
            with self.assertRaisesRegex(ReleaseError, 'invalid_seo_kb_transaction_scope'):
                validate_transaction_scope(manifest['files'], release=SEO_KB_RELEASE)
        for rows in ([], self.rows * 2, self.rows[:-1], list(reversed(self.rows)),
                     self.rows + [{'destination': 'servernet_app/routes/web.php'}]):
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=SEO_KB_RELEASE)

    def test_only_exact_overlay_is_admitted_and_unique_hunk_is_reversible(self):
        entry = self.overlays[SITE_SOURCE]
        self.assertEqual(entry['source_sha256'], self.rows[-1]['before'])
        self.assertEqual(entry['proposed_sha256'], self.rows[-1]['after'])
        edit = entry['edits'][0]
        self.assertEqual(edit['count'], 1)
        self.assertIn("DocsRepository::class)->tree()", edit['old'])
        self.assertIn("->with('translations:id,post_id,locale,updated_at')->orderBy('id')->lazy(100)", edit['new'])
        self.assertIn("if ($translation === null)", edit['new'])
        # Use disposable, synthetic surrounding bytes; no production preimage is stored here.
        old = b'unchanged before\n' + edit['old'].encode() + b'unchanged after\n'
        new = b'unchanged before\n' + edit['new'].encode() + b'unchanged after\n'
        fixture = {'source_sha256': sha(old), 'proposed_sha256': sha(new), 'edits': [edit]}
        self.assertEqual(reproduce(old, fixture), new)
        with self.assertRaisesRegex(ReleaseError, 'overlay_preimage_mismatch'):
            reproduce(b'concurrent edit\n' + old, fixture)
        ambiguous = old + edit['old'].encode()
        with self.assertRaisesRegex(ReleaseError, 'overlay_anchor_mismatch'):
            reproduce(ambiguous, fixture | {'source_sha256': sha(ambiguous)})
        for mutation in ({'count': 2}, {'new': 'unreviewed'}):
            overlay = copy.deepcopy(self.overlays)
            overlay[SITE_SOURCE]['edits'][0].update(mutation)
            raw = canonical(overlay)
            with self.assertRaises(ReleaseError):
                validate_metadata(MANIFEST, raw, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_seo_kb_profile'):
                validate_metadata(MANIFEST, raw, self.enrolled | {'overlay_sha256': sha(raw)})

    def test_rollout_bound_to_exact_plan_and_rollback(self):
        plan = identity(self.enrolled, Path(SEO_KB_RELEASE + '-' + '1' * 24),
                        MANIFEST, b'synthetic-signer', self.rows)
        self.assertEqual(plan['rollout_contract'], SEO_KB_ROLLOUT)
        self.assertFalse(plan['activation_included'])
        receipt = approval_for(plan, 'apply', 600, 2000000000)
        self.assertTrue(receipt['kb_real_translations_only_preserve_live_market_sitemap_confirmed_by_owner'])
        self.assertEqual(receipt['plan_sha256'], sha(canonical(plan)))
        self.assertFalse(receipt['activation_included'])
        self.assertNotIn('kb_real_translations_only_preserve_live_market_sitemap_confirmed_by_owner',
                         approval_for(plan, 'rollback', 600, 2000000000))
        with self.assertRaisesRegex(ReleaseError, 'invalid_seo_kb_rollout'):
            approval_for(plan | {'rollout_contract': 'changed'}, 'apply', 600, 2000000000)

    def test_exact_live_preimage_guard_and_local_transaction(self):
        with TemporaryDirectory() as temp:
            home = Path(temp).resolve()
            backups = home / 'deploy-backups'
            root = backups / 'web-release-executor'
            root.mkdir(parents=True, mode=0o700)
            backups.chmod(0o700)
            state = root / 'fixture'
            state.mkdir(mode=0o700)
            synthetic_rows = copy.deepcopy(self.rows)
            before, candidates = [], []
            for index, row in enumerate(synthetic_rows):
                old, new = f'before-{index}'.encode(), f'after-{index}'.encode()
                target = home / row['destination']
                target.parent.mkdir(parents=True, exist_ok=True)
                target.write_bytes(old)
                target.chmod(0o640)
                row['before'], row['after'] = sha(old), sha(new)
                before.append(old)
                candidates.append(new)
            for relative in SHARED:
                lock = home / relative
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)
            # Fixed real pins must reject these deliberately different synthetic preimages.
            with self.assertRaisesRegex(ReleaseError, 'live_drift:'):
                checked_candidates(home, self.rows, self.overlays, candidates)
            # Substitute synthetic hashes only in this isolated test, never in the admission profile.
            with patch('transaction.seo_kb_rows', return_value=synthetic_rows):
                with shared_locks(home):
                    result = install(home, state, synthetic_rows, candidates, release=SEO_KB_RELEASE)
                self.assertEqual(result['status'], 'installed_pending_activation_and_http')
                for row, data in zip(synthetic_rows, candidates, strict=True):
                    self.assertEqual((home / row['destination']).read_bytes(), data)
                    self.assertEqual((home / row['destination']).stat().st_mode & 0o777, 0o640)
                with shared_locks(home):
                    result = rollback(home, state, synthetic_rows, release=SEO_KB_RELEASE)
                self.assertEqual(result['status'], 'rolled_back_pending_activation_and_http')
                for row, data in zip(synthetic_rows, before, strict=True):
                    self.assertEqual((home / row['destination']).read_bytes(), data)
                    self.assertEqual((home / row['destination']).stat().st_mode & 0o777, 0o640)

                second = root / 'second'
                second.mkdir(mode=0o700)
                with shared_locks(home):
                    install(home, second, synthetic_rows, candidates, release=SEO_KB_RELEASE)
                target = home / synthetic_rows[-1]['destination']
                target.write_bytes(b'newer concurrent edit')
                with shared_locks(home), self.assertRaises(ReleaseError):
                    rollback(home, second, synthetic_rows, release=SEO_KB_RELEASE)
                self.assertEqual(target.read_bytes(), b'newer concurrent edit')

    def test_pinned_git_inputs_and_preimages_where_reconstructible(self):
        git(REPO, 'merge-base', '--is-ancestor', SOURCE_COMMIT, 'HEAD')
        git(REPO, 'merge-base', '--is-ancestor', MANIFEST_COMMIT, 'HEAD')
        for filename, expected in [('manifest.json', MANIFEST), ('reconciliation-overlays.json', OVERLAYS)]:
            self.assertEqual(integration_blob(REPO, MANIFEST_COMMIT,
                             f'scripts/releases/{SEO_KB_RELEASE}/{filename}', MAX_JSON), expected)
        for index, (row, pin) in enumerate(zip(self.rows, self.enrolled['git_blobs'], strict=True)):
            data = integration_blob(REPO, SOURCE_COMMIT, row['source'], MAX_BLOB)
            self.assertEqual(sha(data), pin['sha256'])
            if index < 3:
                self.assertEqual(sha(data), row['after'])
            if index in (1, 2):
                previous = integration_blob(REPO, PRE_PR347, row['source'], MAX_BLOB)
                self.assertEqual(sha(previous), row['before'])
            elif index == 0:
                # The live repository had the newer metadata-only query but not PR347.
                # Reverse only the four observed PR347 changes; the result must match live.
                previous = data.decode()
                for new, old in (
                    ("600, function () use ($locale) {", "600, function () {"),
                    ("                        ->filter(fn (Post $p) => $p->translations->contains('locale', $locale))\n", ""),
                    ("$p->translations->firstWhere('locale', $locale)->title ?? $p->slug", "optional($p->tr())->title ?? $p->slug"),
                    ("            'untranslated' => $t === null || $t->locale !== app()->getLocale(),\n"
                     "            'translated_locales' => $p->translations->pluck('locale')->all(),\n", ""),
                ):
                    self.assertEqual(previous.count(new), 1)
                    previous = previous.replace(new, old, 1)
                self.assertEqual(sha(previous.encode()), row['before'])
            else:
                edit = self.overlays[SITE_SOURCE]['edits'][0]
                self.assertEqual(data.count(edit['new'].encode()), 1)
                self.assertEqual(data.count(edit['old'].encode()), 0)
                # The full source hash intentionally differs from the observed live overlay candidate.
                self.assertNotEqual(sha(data), row['after'])
