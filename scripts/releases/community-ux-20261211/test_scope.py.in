"""Bound community views and real image release to thirteen exact rows."""
import copy
import importlib.util
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

from assemble import MAX_BLOB, integration_blob
from bundle import ReleaseError, canonical, profile, sha, validate_metadata
from community_ux_scope import RELEASE, EXTRA_DESTINATIONS
from transaction import install, rollback, shared_locks, validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]
FILES = ROOT / 'scripts/releases' / RELEASE
BASE = '84c8e1f676fc85c7db832cf939822003640b4757'


class CommunityUxScopeTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(RELEASE)
        self.manifest = (FILES / 'manifest.json').read_bytes()
        self.overlays = (FILES / 'reconciliation-overlays.json').read_bytes()
        self.rows, self.edits = validate_metadata(self.manifest, self.overlays, self.enrolled)
        self.assertEqual(set(self.edits), {'website/resources/views/account/cloud-server.blade.php'})
        self.assertEqual(len(next(iter(self.edits.values()))['edits']), 1)

    def candidates(self):
        return [integration_blob(ROOT, self.enrolled['git_source_commit'], row['source'], MAX_BLOB)
                for row in self.rows]

    def test_exact_pinned_sources_dependencies_before_consumers(self):
        self.assertEqual(len(validate_transaction_scope(self.rows, release=RELEASE)), 13)
        self.assertEqual(len(EXTRA_DESTINATIONS), 10)
        self.assertEqual({row['destination'] for row in self.rows[:10]}, set(EXTRA_DESTINATIONS))
        self.assertEqual([row['destination'] for row in self.rows[10:]], [
            'servernet_app/resources/views/pages/community.blade.php',
            'servernet_app/resources/views/account/community-store.blade.php',
            'servernet_app/resources/views/account/cloud-server.blade.php',
        ])
        for row, data, pin in zip(self.rows, self.candidates(), self.enrolled['git_blobs'], strict=True):
            if row['operation'] != 'overlay':
                self.assertEqual(sha(data), row['after'])
            self.assertEqual(sha(data), pin['sha256'])
            if row['source'].endswith('.webp'):
                self.assertEqual(data[:4], b'RIFF')
                self.assertEqual(data[8:12], b'WEBP')
        for name, raw in [('manifest.json', self.manifest),
                          ('reconciliation-overlays.json', self.overlays)]:
            self.assertEqual(integration_blob(ROOT, self.enrolled['manifest_commit'],
                             f'scripts/releases/{RELEASE}/{name}', MAX_BLOB), raw)

    def test_image_and_app_public_admission_requires_the_complete_release(self):
        for release in (None, 'community-seo-20261209', 'unregistered-community'):
            with self.subTest(release=release), self.assertRaises(ReleaseError):
                validate_transaction_scope(self.rows, release=release)
        mutations = (
            {'before': '1' * 64}, {'after': '2' * 64},
            {'destination': 'servernet_app/.env'},
            {'destination': 'public_html/assets/images/unreviewed.webp'},
            {'destination': 'servernet_app/public/assets/js/other.js'},
            {'destination': 'servernet_app/routes/web.php'},
        )
        for mutation in mutations:
            changed = copy.deepcopy(self.rows)
            changed[0].update(mutation)
            with self.subTest(mutation=mutation), self.assertRaises(ReleaseError):
                validate_transaction_scope(changed, release=RELEASE)
        for changed in (self.rows[:-1], self.rows[::-1], self.rows + [self.rows[0]]):
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(changed, release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)

    def test_actual_image_bytes_install_and_rollback_preserve_unrelated_files(self):
        with TemporaryDirectory(prefix='community-ux-') as tmp:
            home = Path(tmp).resolve()
            backups = home / 'deploy-backups'
            backups.mkdir(mode=0o700)
            state = backups / 'web-release-executor' / 'fixture'
            state.parent.mkdir(mode=0o700)
            state.mkdir(mode=0o700)
            originals = {}
            rows, candidates = copy.deepcopy(self.rows), self.candidates()
            for index, row in enumerate(rows):
                destination = home / row['destination']
                destination.parent.mkdir(parents=True, exist_ok=True)
                if row['before'] is not None:
                    if row['operation'] == 'overlay':
                        # Do not publish a private production view fixture.
                        # Exercise the exact edit on unrelated sentinel bytes;
                        # all screenshot and other view bytes remain real Git.
                        edit = self.edits[row['source']]['edits'][0]
                        before = ('unrelated prefix\n' + edit['old'] + '\nunrelated suffix').encode()
                        candidates[index] = before.replace(edit['old'].encode(), edit['new'].encode(), 1)
                        row['before'], row['after'] = sha(before), sha(candidates[index])
                    else:
                        before = integration_blob(ROOT, BASE, row['source'], MAX_BLOB)
                        self.assertEqual(sha(before), row['before'])
                    destination.write_bytes(before)
                    destination.chmod(0o640)
                    originals[row['destination']] = before
            unrelated = home / 'public_html/assets/images/community/existing.webp'
            unrelated.write_bytes(b'preserve this unrelated asset')
            lock = home / 'servernet_app/storage/framework/servernet-release.lock'
            lock.parent.mkdir(parents=True)
            lock.touch(mode=0o600)
            with patch('transaction.seo_commercial_rows', return_value=rows), shared_locks(home):
                self.assertEqual(install(home, state, rows, candidates, release=RELEASE)['status'],
                                 'installed_pending_activation_and_http')
            for row, data in zip(rows, candidates, strict=True):
                self.assertEqual((home / row['destination']).read_bytes(), data)
            with patch('transaction.seo_commercial_rows', return_value=rows), shared_locks(home):
                self.assertEqual(rollback(home, state, rows, release=RELEASE)['status'],
                                 'rolled_back_pending_activation_and_http')
            for row in rows:
                destination = home / row['destination']
                if row['before'] is None:
                    self.assertFalse(destination.exists())
                else:
                    self.assertEqual(destination.read_bytes(), originals[row['destination']])
                    self.assertEqual(destination.stat().st_mode & 0o777, 0o640)
            self.assertEqual(unrelated.read_bytes(), b'preserve this unrelated asset')

    def test_enrollment_preserves_existing_profiles_and_owner_policy(self):
        spec = importlib.util.spec_from_file_location('community_ux_enroll', FILES / 'enroll_profile.py')
        enrollment = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(enrollment)
        before = enrollment.BEFORE | {'delegated_authorization.py': 'a' * 64,
                                      'existing-profile.json': 'b' * 64}
        after = before | enrollment.AFTER
        enrollment.validate_scope(before, after)
        self.assertEqual(enrollment.CHANGED, {'bundle.py', 'seo_commercial_scope.py', 'transaction.py'})
        self.assertEqual(enrollment.NEW, {RELEASE + '-profile.json', 'community_ux_scope.py'})
        for name in enrollment.NEW:
            self.assertEqual(sha((ROOT / 'scripts/web-release-executor' / name).read_bytes()), enrollment.AFTER[name])
        with self.assertRaises(RuntimeError):
            enrollment.validate_scope(before, after | {'delegated_authorization.py': 'c' * 64})
        with self.assertRaises(RuntimeError):
            enrollment.validate_scope(before, {k: v for k, v in after.items() if k != 'existing-profile.json'})


if __name__ == '__main__':
    unittest.main()
