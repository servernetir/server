"""Verify exact public SEO enrolment and reversible, isolated transactions."""
import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

from assemble import assemble, git, integration_blob
from bundle import (MAX_BLOB, MAX_JSON, canonical, checked_candidates, load_bundle,
                    profile, reproduce, sha, validate_metadata)
from release_operator import identity, approval_for
from seo_commercial_scope import (SEO_COMMERCIAL_RELEASE as RELEASE, SEO_COMMERCIAL_ROLLOUT,
                                  SOURCE_COMMIT, MANIFEST_COMMIT, BASE_COMMIT,
                                  OVERLAY_COUNTS, expected_profile, expected_rows)
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
FOLDER = REPO / 'scripts/releases' / RELEASE
MANIFEST = (FOLDER / 'manifest.json').read_bytes()
OVERLAYS = (FOLDER / 'reconciliation-overlays.json').read_bytes()


class SeoCommercialScopeTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(RELEASE)
        self.rows, self.overlays = validate_metadata(MANIFEST, OVERLAYS, self.enrolled)

    def test_exact_profile_and_content_exceptions(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual(len(self.rows), 14)
        self.assertFalse(json.loads(MANIFEST)['deployment_authorized'])
        self.assertEqual([row['operation'] for row in self.rows[:2]], ['add', 'add'])
        self.assertEqual({source: len(entry['edits']) for source, entry in self.overlays.items()},
                         OVERLAY_COUNTS)
        self.assertEqual(len(validate_transaction_scope(self.rows, release=RELEASE)), 14)
        self.assertFalse(any(row['destination'].endswith('/ConsoleHost.php') for row in self.rows))
        for row in self.rows:
            if '/resources/content/' in row['destination']:
                with self.assertRaises(ReleaseError):
                    validate_transaction_scope([row], release='unrelated')
        for rows in (self.rows[:-1], list(reversed(self.rows)), self.rows + [self.rows[0]]):
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)

    def test_payload_cannot_change_exact_pins(self):
        for mutation in ({'before': '1' * 64}, {'after': '2' * 64},
                         {'destination': 'servernet_app/resources/content/unreviewed.php'},
                         {'operation': 'replace'}):
            manifest = json.loads(MANIFEST)
            manifest['files'][0].update(mutation)
            raw = canonical(manifest)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, OVERLAYS, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_seo_commercial_profile'):
                validate_metadata(raw, OVERLAYS, self.enrolled | {'manifest_sha256': sha(raw)})
            with self.assertRaisesRegex(ReleaseError, 'invalid_seo_commercial_transaction_scope'):
                validate_transaction_scope(manifest['files'], release=RELEASE)
        mutated = copy.deepcopy(self.overlays)
        next(iter(mutated.values()))['edits'][0]['count'] = 2
        raw = canonical(mutated)
        with self.assertRaises(ReleaseError):
            validate_metadata(MANIFEST, raw, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'unexpected_seo_commercial_profile'):
            validate_metadata(MANIFEST, raw, self.enrolled | {'overlay_sha256': sha(raw)})

    def test_source_pins_and_every_overlay_anchor_in_reviewed_git(self):
        for commit in (SOURCE_COMMIT, MANIFEST_COMMIT, BASE_COMMIT):
            git(REPO, 'merge-base', '--is-ancestor', commit, 'HEAD')
        for filename, raw in [('manifest.json', MANIFEST), ('reconciliation-overlays.json', OVERLAYS)]:
            self.assertEqual(integration_blob(REPO, MANIFEST_COMMIT,
                             f'scripts/releases/{RELEASE}/{filename}', MAX_JSON), raw)
        for row, pin in zip(self.rows, self.enrolled['git_blobs'], strict=True):
            source = row['source']
            reviewed = integration_blob(REPO, SOURCE_COMMIT, source, MAX_BLOB)
            self.assertEqual(sha(reviewed), pin['sha256'])
            if row['operation'] != 'overlay':
                self.assertEqual(sha(reviewed), row['after'])
                if row['operation'] == 'replace':
                    self.assertEqual(sha(integration_blob(REPO, BASE_COMMIT, source, MAX_BLOB)), row['before'])
                continue
            edits = self.overlays[source]['edits']
            old = integration_blob(REPO, BASE_COMMIT, source, MAX_BLOB)
            # The sitemap's filter was already in reviewed Git but not in the live file.
            if source.endswith('/SiteController.php'):
                for edit in reversed(edits):
                    self.assertEqual(old.count(edit['new'].encode()), 1)
                    old = old.replace(edit['new'].encode(), edit['old'].encode(), 1)
            applied = old
            for edit in edits:
                self.assertEqual(applied.count(edit['old'].encode()), 1)
                self.assertEqual(reviewed.count(edit['new'].encode()), 1)
                applied = applied.replace(edit['old'].encode(), edit['new'].encode(), 1)
            self.assertEqual(applied, reviewed)
            # A disposable independent edit illustrates why whole-file copying is unsafe.
            prefix = b'independent surrounding bytes\n'
            fixture = {'source_sha256': sha(prefix + old),
                       'proposed_sha256': sha(prefix + reviewed), 'edits': edits}
            self.assertEqual(reproduce(prefix + old, fixture), prefix + reviewed)
            with self.assertRaisesRegex(ReleaseError, 'overlay_preimage_mismatch'):
                reproduce(b'new drift\n' + prefix + old, fixture)

    def test_rollout_contract_preserves_signed_fallback_and_delegation(self):
        plan = identity(self.enrolled, Path(RELEASE + '-' + '1' * 24), MANIFEST,
                        b'fixture-signing-key', self.rows)
        self.assertEqual(plan['rollout_contract'], SEO_COMMERCIAL_ROLLOUT)
        self.assertFalse(plan['activation_included'])
        approval = approval_for(plan, 'apply', 600, 2000000000)
        self.assertTrue(approval['commercial_public_only_preserve_purchase_and_locale_gates_confirmed_by_owner'])
        self.assertEqual(approval['plan_sha256'], sha(canonical(plan)))
        self.assertNotIn('commercial_public_only_preserve_purchase_and_locale_gates_confirmed_by_owner',
                         approval_for(plan, 'rollback', 600, 2000000000))
        with self.assertRaisesRegex(ReleaseError, 'invalid_seo_commercial_rollout'):
            approval_for(plan | {'rollout_contract': 'unreviewed'}, 'apply', 600, 2000000000)
        authorization = {'mode': 'owner_delegated', 'policy_id': '1' * 32, 'policy_sha256': '2' * 64}
        delegated = identity(self.enrolled, Path(RELEASE + '-' + '2' * 24), MANIFEST,
                             None, self.rows, authorization)
        approved = approval_for(delegated, 'apply', 600, 2000000000)
        self.assertEqual(approved['schema'], 'servernet-web-delegated-approval/v1')
        self.assertEqual(approved['authorization'], authorization)
        self.assertEqual(approved['rollout_contract'], SEO_COMMERCIAL_ROLLOUT)
        self.assertNotIn('commercial_public_only_preserve_purchase_and_locale_gates_confirmed_by_owner', approved)

    def test_guarded_transaction_and_rollback_on_disposable_files(self):
        with TemporaryDirectory(prefix='seo-commercial-') as tmp:
            home = Path(tmp).resolve()
            backups = home / 'deploy-backups'
            backups.mkdir(mode=0o700)
            state = backups / 'web-release-executor' / 'fixture'
            state.parent.mkdir(mode=0o700)
            state.mkdir(mode=0o700)
            rows = copy.deepcopy(self.rows)
            before, candidates = [], []
            for i, row in enumerate(rows):
                old = None if row['operation'] == 'add' else f'before-{i}'.encode()
                new = f'after-{i}'.encode()
                target = home / row['destination']
                target.parent.mkdir(parents=True, exist_ok=True)
                if old is not None:
                    target.write_bytes(old)
                    target.chmod(0o640)
                row['before'], row['after'] = sha(old) if old is not None else None, sha(new)
                before.append(old)
                candidates.append(new)
            for relative in SHARED:
                lock = home / relative
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)
            with self.assertRaisesRegex(ReleaseError, 'live_drift:|candidate_mismatch:'):
                checked_candidates(home, self.rows, self.overlays, candidates)
            # Substitute synthetic hashes only in this isolated test, never in the release.
            with patch('transaction.seo_commercial_rows', return_value=rows):
                with shared_locks(home):
                    self.assertEqual(install(home, state, rows, candidates, release=RELEASE)['status'],
                                     'installed_pending_activation_and_http')
                for row, data in zip(rows, candidates, strict=True):
                    self.assertEqual((home / row['destination']).read_bytes(), data)
                with shared_locks(home):
                    self.assertEqual(rollback(home, state, rows, release=RELEASE)['status'],
                                     'rolled_back_pending_activation_and_http')
                for row, old in zip(rows, before, strict=True):
                    target = home / row['destination']
                    if old is None:
                        self.assertFalse(target.exists())
                    else:
                        self.assertEqual(target.read_bytes(), old)
                        self.assertEqual(target.stat().st_mode & 0o777, 0o640)

    def test_assemble_only_pinned_source_objects(self):
        with TemporaryDirectory(prefix='seo-commercial-capsule-') as tmp:
            capsule = Path(tmp).resolve() / 'capsule'
            self.assertEqual(assemble(REPO, capsule, self.enrolled), len(self.rows))
            raw, rows, overlays, sources = load_bundle(capsule, self.enrolled)
            self.assertEqual(raw, MANIFEST)
            self.assertEqual(rows, self.rows)
            self.assertEqual(overlays, self.overlays)
            self.assertEqual([sha(data) for data in sources], [pin['sha256'] for pin in self.enrolled['git_blobs']])


if __name__ == '__main__':
    unittest.main()
