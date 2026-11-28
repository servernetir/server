"""Synthetic Linux filesystem tests for the operator-owned release transaction."""

import fcntl
import hashlib
import json
import os
from pathlib import Path
import stat
import subprocess
import sys
from tempfile import TemporaryDirectory
import unittest

from transaction import ReleaseError, install, read_relative, rollback, shared_locks


def digest(data):
    return hashlib.sha256(data).hexdigest()


class WebReleaseTransactionTest(unittest.TestCase):
    VIEW = 'servernet_app/resources/views/pages/release.blade.php'
    ASSET = 'public_html/assets/css/release.css'
    OLD_VIEW = b'<main>previous reviewed page</main>\n'
    NEW_VIEW = b'<main>reviewed page</main>\n'
    NEW_ASSET = b'main { max-width: 72rem; }\n'

    def setUp(self):
        fixture = TemporaryDirectory(prefix='servernet-web-release-test-')
        self.addCleanup(fixture.cleanup)
        self.ancestor = Path(fixture.name).resolve() / 'home'
        self.ancestor.mkdir(mode=0o700)
        self.home = self.ancestor / 'site-account'
        self.home.mkdir(mode=0o700)
        self.state = self.home / 'deploy-backups' / 'web-release-executor' / 'fixture-release'
        (self.home / 'deploy-backups').mkdir(mode=0o700)
        self.state.parent.mkdir(mode=0o700)
        self.state.mkdir(mode=0o700)
        self.view = self.home / self.VIEW
        self.asset = self.home / self.ASSET
        for path in (self.view.parent, self.asset.parent):
            path.mkdir(parents=True, mode=0o700)
        self.view.write_bytes(self.OLD_VIEW)
        self.view.chmod(0o640)
        self.framework_lock = self.home / 'servernet_app/storage/framework/servernet-release.lock'
        self.framework_lock.parent.mkdir(parents=True, mode=0o700)
        self.framework_lock.touch(mode=0o600)
        self.rows = [
            {'destination': self.ASSET, 'before': None, 'after': digest(self.NEW_ASSET)},
            {'destination': self.VIEW, 'before': digest(self.OLD_VIEW), 'after': digest(self.NEW_VIEW)},
        ]
        self.candidates = [self.NEW_ASSET, self.NEW_VIEW]

    def assert_preimages(self):
        self.assertFalse(self.asset.exists())
        self.assertEqual(self.view.read_bytes(), self.OLD_VIEW)
        self.assertEqual(stat.S_IMODE(self.view.stat().st_mode), 0o640)

    def assert_postimages(self):
        self.assertEqual(self.asset.read_bytes(), self.NEW_ASSET)
        self.assertEqual(self.view.read_bytes(), self.NEW_VIEW)
        self.assertEqual(stat.S_IMODE(self.view.stat().st_mode), 0o640)
        self.assertEqual(self.asset.stat().st_uid, os.geteuid())
        self.assertEqual(self.view.stat().st_uid, os.geteuid())

    def apply(self, **options):
        with shared_locks(self.home):
            return install(self.home, self.state, self.rows, self.candidates, **options)

    def recover(self):
        with shared_locks(self.home):
            return rollback(self.home, self.state, self.rows)

    def test_installs_only_exact_bytes_and_restores_bytes_and_mode(self):
        sibling = self.view.with_name('not-in-release.blade.php')
        sibling.write_bytes(b'unrelated view')
        result = self.apply()
        self.assertEqual(result['status'], 'installed_pending_activation_and_http')
        self.assertEqual(result['files'], 2)
        self.assert_postimages()
        self.assertEqual(sibling.read_bytes(), b'unrelated view')
        result = self.recover()
        self.assertEqual(result['status'], 'rolled_back_pending_activation_and_http')
        self.assert_preimages()
        self.assertEqual((self.state / 'source-removed-0').read_bytes(), self.NEW_ASSET)
        self.assertEqual(sibling.read_bytes(), b'unrelated view')

    def test_candidate_mismatch_fails_before_first_live_write(self):
        self.candidates[-1] = b'not authorized candidate bytes'
        with self.assertRaises(ReleaseError):
            self.apply()
        self.assert_preimages()

    def test_live_drift_fails_before_first_live_write(self):
        self.view.write_bytes(b'newer unrelated work')
        with self.assertRaises(ReleaseError):
            self.apply()
        self.assertFalse(self.asset.exists())
        self.assertEqual(self.view.read_bytes(), b'newer unrelated work')

    def test_unexpected_new_file_is_never_overwritten(self):
        self.asset.write_bytes(b'unrelated new work')
        with self.assertRaises(ReleaseError):
            self.apply()
        self.assertEqual(self.asset.read_bytes(), b'unrelated new work')
        self.assertEqual(self.view.read_bytes(), self.OLD_VIEW)

    def test_newer_file_blocks_rollback_before_any_sibling_write(self):
        self.apply()
        self.asset.write_bytes(b'new work after installation')
        with self.assertRaises(ReleaseError):
            self.recover()
        self.assertEqual(self.asset.read_bytes(), b'new work after installation')
        self.assertEqual(self.view.read_bytes(), self.NEW_VIEW)

    def test_same_digest_foreign_addition_is_preserved(self):
        self.apply()
        replacement = self.asset.with_name('newer-copy.css')
        replacement.write_bytes(self.NEW_ASSET)
        replacement.chmod(stat.S_IMODE(self.asset.stat().st_mode))
        os.replace(replacement, self.asset)
        with self.assertRaises(ReleaseError):
            self.recover()
        self.assert_postimages()

    def test_corrupt_private_backup_blocks_all_restore_writes(self):
        self.apply()
        backup = self.state / 'source-before-1'
        backup.write_bytes(b'corrupt synthetic backup')
        with self.assertRaises(ReleaseError):
            self.recover()
        self.assert_postimages()

    def test_install_callback_failure_reverts_own_changes_without_replay(self):
        observed = []

        def reject():
            self.assert_postimages()
            observed.append(True)
            raise RuntimeError('synthetic rejection after write')

        with self.assertRaises(ReleaseError):
            self.apply(on_installed=reject)
        self.assertEqual(observed, [True])
        self.assert_preimages()
        with self.assertRaises(ReleaseError):
            self.apply()
        self.assert_preimages()

    def test_successful_install_cannot_be_replayed(self):
        self.apply()
        with self.assertRaises(ReleaseError):
            self.apply()
        self.assert_postimages()

    def test_state_outside_the_executor_root_is_rejected(self):
        self.state = self.home / 'deploy-backups' / 'unrelated-release'
        self.state.mkdir(mode=0o700)
        with self.assertRaises(ReleaseError):
            self.apply()
        self.assertEqual(list(self.state.iterdir()), [])
        self.assert_preimages()

    def test_partial_transaction_journal_fails_closed_without_replay(self):
        journal = self.state / 'source-transaction.json'
        incomplete = b'{"schema":1,"phase":"installing","rows":'
        journal.write_bytes(incomplete)
        journal.chmod(0o600)
        with self.assertRaises(ReleaseError):
            self.apply()
        with self.assertRaises(ReleaseError):
            self.recover()
        self.assertEqual(journal.read_bytes(), incomplete)
        self.assert_preimages()

    def test_holds_framework_lock_and_rejects_contention(self):
        with self.framework_lock.open('r+') as claim:
            fcntl.flock(claim, fcntl.LOCK_EX | fcntl.LOCK_NB)
            with self.assertRaises(ReleaseError):
                self.apply()
            self.assert_preimages()

        observed = []

        def check_held():
            with self.framework_lock.open('r+') as claim:
                with self.assertRaises(BlockingIOError):
                    fcntl.flock(claim, fcntl.LOCK_EX | fcntl.LOCK_NB)
            observed.append(True)

        self.apply(on_installed=check_held)
        self.assertEqual(observed, [True])

    def test_legacy_home_lock_also_blocks_the_release(self):
        path = self.home / '.servernet-web-release.lock'
        path.touch(mode=0o600)
        with path.open('r+') as claim:
            fcntl.flock(claim, fcntl.LOCK_EX | fcntl.LOCK_NB)
            with self.assertRaises(ReleaseError):
                self.apply()
        self.assert_preimages()

    def test_safe_read_blocks_parent_symlink_leaf_symlink_and_hardlink(self):
        with self.assertRaises(ReleaseError):
            read_relative(self.home, '../outside')
        alias = self.home / 'alias'
        alias.symlink_to(self.view.parent, target_is_directory=True)
        with self.assertRaises(ReleaseError):
            read_relative(self.home, f'alias/{self.view.name}')
        link = self.view.with_name('leaf-symlink.blade.php')
        link.symlink_to(self.view)
        with self.assertRaises(ReleaseError):
            read_relative(self.home, link.relative_to(self.home).as_posix())
        hard = self.view.with_name('hardlink.blade.php')
        os.link(self.view, hard)
        with self.assertRaises(ReleaseError):
            self.apply()
        self.assert_preimages()

    def test_safe_read_bounds_bytes_and_distinguishes_missing(self):
        data, mode = read_relative(self.home, self.VIEW, len(self.OLD_VIEW))
        self.assertEqual((data, mode), (self.OLD_VIEW, 0o640))
        with self.assertRaises(ReleaseError):
            read_relative(self.home, self.VIEW, len(self.OLD_VIEW) - 1)
        self.assertIsNone(read_relative(self.home, self.ASSET, missing=True))
        with self.assertRaises(ReleaseError):
            read_relative(self.home, self.ASSET)

    @unittest.skipIf(os.geteuid() == 0, 'root cannot reproduce a search-only directory')
    def test_search_only_absolute_ancestor_still_allows_owned_release_and_rollback(self):
        # Model cPanel's /home: the account can traverse it, not list it.
        self.ancestor.chmod(0o100)
        try:
            with self.assertRaises(PermissionError):
                os.listdir(self.ancestor)
            self.assertEqual(read_relative(self.home, self.VIEW), (self.OLD_VIEW, 0o640))
            self.apply()
            self.assert_postimages()
            self.recover()
            self.assert_preimages()
            self.assertEqual(stat.S_IMODE(self.ancestor.stat().st_mode), 0o100)
            with self.assertRaises(PermissionError):
                os.listdir(self.ancestor)
        finally:
            self.ancestor.chmod(0o700)

    @unittest.skipIf(os.geteuid() == 0, 'root cannot reproduce denied path search')
    def test_absolute_ancestor_without_search_permission_is_rejected(self):
        self.ancestor.chmod(0o400)
        try:
            with self.assertRaises(ReleaseError):
                read_relative(self.home, self.VIEW)
            with self.assertRaises(ReleaseError):
                self.apply()
        finally:
            self.ancestor.chmod(0o700)
        self.assert_preimages()

    def test_absolute_ancestor_symlink_is_still_rejected(self):
        alias = self.ancestor.parent / 'alias'
        alias.symlink_to(self.ancestor, target_is_directory=True)
        with self.assertRaises(ReleaseError):
            read_relative(alias / self.home.name, self.VIEW)
        with self.assertRaises(ReleaseError), shared_locks(alias / self.home.name):
            self.fail('absolute ancestor symlink was followed')

    def test_interrupted_install_is_recoverable_but_never_replayed(self):
        # Simulate process death after setting the postimages but before the
        # happy-path receipt. Only synthetic temp trees are visible to child.
        worker = '''
import json
import os
from pathlib import Path
import sys
from transaction import install, shared_locks

home, state = Path(sys.argv[1]), Path(sys.argv[2])
rows = json.loads(sys.argv[3])
candidates = [bytes.fromhex(item) for item in json.loads(sys.argv[4])]
with shared_locks(home):
    install(home, state, rows, candidates, on_installed=lambda: os._exit(57))
'''
        child = subprocess.run(
            [sys.executable, '-B', '-c', worker, str(self.home), str(self.state),
             json.dumps(self.rows), json.dumps([data.hex() for data in self.candidates])],
            cwd=Path(__file__).resolve().parent,
            timeout=15,
            capture_output=True,
            text=True,
        )
        self.assertEqual(child.returncode, 57, child.stderr)
        self.assert_postimages()
        with self.assertRaises(ReleaseError):
            self.apply()
        self.recover()
        self.assert_preimages()


if __name__ == '__main__':
    unittest.main()
