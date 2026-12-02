"""Verify exact catalogue-only enrollment, strict dependencies and rollback."""
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

from assemble import assemble, git, integration_blob
from bundle import MAX_BLOB, MAX_JSON, canonical, checked_candidates, load_bundle, profile, sha, validate_metadata
from iran_catalog_compat_scope import (IRAN_CATALOG_RELEASE as RELEASE, IRAN_CATALOG_ROLLOUT,
                                      MANIFEST_COMMIT, SOURCE_COMMIT, PINS, DEPENDENCIES,
                                      expected_profile, expected_rows)
from release_operator import identity, approval_for, check_seo_dependency
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
FOLDER = REPO / 'scripts/releases' / RELEASE
MANIFEST = (FOLDER / 'manifest.json').read_bytes()
OVERLAYS = (FOLDER / 'reconciliation-overlays.json').read_bytes()


class IranCatalogCompatScopeTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(RELEASE)
        self.rows, overlays = validate_metadata(MANIFEST, OVERLAYS, self.enrolled)
        self.assertEqual(overlays, {})

    def test_exact_scope_never_admits_purchase_or_sitemap_writes(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual(len(self.rows), 4)
        self.assertEqual(len(validate_transaction_scope(self.rows, release=RELEASE)), 4)
        self.assertEqual(set(row['operation'] for row in self.rows), {'replace'})
        self.assertFalse(json.loads(MANIFEST)['deployment_authorized'])
        self.assertTrue(all(path not in {r['destination'] for r in self.rows} for path, _ in DEPENDENCIES))
        for change in ({'destination': 'servernet_app/app/Services/Customer/IranSalesGate.php'},
                       {'destination': 'servernet_app/app/Http/Controllers/SiteController.php'},
                       {'after': '2' * 64}, {'operation': 'add'}):
            manifest = json.loads(MANIFEST)
            manifest['files'][0].update(change)
            raw = canonical(manifest)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, OVERLAYS, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_iran_catalog_profile'):
                validate_metadata(raw, OVERLAYS, self.enrolled | {'manifest_sha256': sha(raw)})
            with self.assertRaisesRegex(ReleaseError, 'invalid_iran_catalog_transaction_scope'):
                validate_transaction_scope(manifest['files'], release=RELEASE)

    def test_exact_pins_for_dependencies_are_checked_only_for_this_release(self):
        with TemporaryDirectory() as temp:
            home = Path(temp).resolve()
            synthetic = []
            for i, (path, _) in enumerate(DEPENDENCIES):
                dst = home / path
                dst.parent.mkdir(parents=True, exist_ok=True)
                data = f'fixture-dependency-{i}'.encode()
                dst.write_bytes(data)
                synthetic.append((path, sha(data)))
            with patch('release_operator.IRAN_CATALOG_DEPENDENCIES', tuple(synthetic)):
                check_seo_dependency(home, RELEASE)
                (home / synthetic[0][0]).write_bytes(b'unreviewed change')
                with self.assertRaisesRegex(ReleaseError, 'iran_catalog_dependency_drift:'):
                    check_seo_dependency(home, RELEASE)
                check_seo_dependency(home, 'unrelated_release')

    def test_delegation_and_exact_rollout_contract(self):
        plan = identity(self.enrolled, Path(RELEASE + '-' + '1' * 24), MANIFEST,
                        b'fixture-key', self.rows)
        self.assertEqual(plan['rollout_contract'], IRAN_CATALOG_ROLLOUT)
        self.assertTrue(approval_for(plan, 'apply', 600, 2000000000)
                        ['persian_public_catalog_only_strict_purchase_gate_unchanged_confirmed_by_owner'])
        with self.assertRaisesRegex(ReleaseError, 'invalid_iran_catalog_rollout'):
            approval_for(plan | {'rollout_contract': 'changed'}, 'apply', 600, 2000000000)
        delegated = identity(self.enrolled, Path(RELEASE + '-' + '2' * 24), MANIFEST, None,
                             self.rows, {'mode': 'owner_delegated', 'policy_id': '1' * 32,
                                         'policy_sha256': '2' * 64})
        receipt = approval_for(delegated, 'apply', 600, 2000000000)
        self.assertEqual(receipt['schema'], 'servernet-web-delegated-approval/v1')
        self.assertEqual(receipt['rollout_contract'], IRAN_CATALOG_ROLLOUT)
        self.assertFalse(receipt['activation_included'])

    def test_immutable_git_sources_and_full_guarded_transaction(self):
        for commit in (SOURCE_COMMIT, MANIFEST_COMMIT):
            git(REPO, 'merge-base', '--is-ancestor', commit, 'HEAD')
        for name, raw in [('manifest.json', MANIFEST), ('reconciliation-overlays.json', OVERLAYS)]:
            self.assertEqual(integration_blob(REPO, MANIFEST_COMMIT,
                             f'scripts/releases/{RELEASE}/{name}', MAX_JSON), raw)
        before, after = [], []
        for source, _, old, new, preimage in PINS:
            original = integration_blob(REPO, preimage, source, MAX_BLOB)
            replacement = integration_blob(REPO, SOURCE_COMMIT, source, MAX_BLOB)
            self.assertEqual(sha(original), old)
            self.assertEqual(sha(replacement), new)
            before.append(original)
            after.append(replacement)
        with TemporaryDirectory(prefix='iran-catalog-') as tmp:
            home = Path(tmp).resolve()
            backups = home / 'deploy-backups'
            backups.mkdir(mode=0o700)
            state = backups / 'web-release-executor' / 'fixture'
            state.parent.mkdir(mode=0o700)
            state.mkdir(mode=0o700)
            for row, data in zip(self.rows, before, strict=True):
                path = home / row['destination']
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_bytes(data)
                path.chmod(0o640)
            for relative in SHARED:
                lock = home / relative
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)
            self.assertEqual(checked_candidates(home, self.rows, {}, after), after)
            with shared_locks(home):
                self.assertEqual(install(home, state, self.rows, after, release=RELEASE)['status'],
                                 'installed_pending_activation_and_http')
            for row, data in zip(self.rows, after, strict=True):
                self.assertEqual((home / row['destination']).read_bytes(), data)
            with shared_locks(home):
                self.assertEqual(rollback(home, state, self.rows, release=RELEASE)['status'],
                                 'rolled_back_pending_activation_and_http')
            for row, data in zip(self.rows, before, strict=True):
                self.assertEqual((home / row['destination']).read_bytes(), data)

    def test_assemble_only_pinned_objects(self):
        with TemporaryDirectory() as temp:
            capsule = Path(temp).resolve() / 'capsule'
            self.assertEqual(assemble(REPO, capsule, self.enrolled), 4)
            raw, rows, overlays, sources = load_bundle(capsule, self.enrolled)
            self.assertEqual(raw, MANIFEST)
            self.assertEqual(rows, self.rows)
            self.assertEqual(overlays, {})
            self.assertEqual([sha(data) for data in sources], [r['after'] for r in rows])


if __name__ == '__main__':
    unittest.main()
