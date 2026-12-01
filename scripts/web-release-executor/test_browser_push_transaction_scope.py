"""Exercise the transaction boundary with the exact enrolled browser push manifests."""

from pathlib import Path
import stat
from tempfile import TemporaryDirectory
import unittest

from assemble import integration_blob
from bundle import (BROWSER_PUSH_SOURCE_A, BROWSER_PUSH_SOURCE_B, HERE, MAX_BLOB,
                    profile, validate_metadata)
from transaction import (ReleaseError, install, rollback, shared_locks,
                         validate_transaction_scope)


REPO = HERE.parents[1]
A_ONLY = (
    'public_html/assets/img/servernet-push-192.png',
    'public_html/assets/img/servernet-push-512.png',
    'public_html/console.webmanifest',
    'public_html/servernet-push-sw.js',
)
B_ONLY = ('servernet_app/bootstrap/providers.php',)


def enrolled_inputs(release):
    folder = REPO / 'scripts' / 'releases' / release
    enrolled = profile(release)
    rows, _ = validate_metadata((folder / 'manifest.json').read_bytes(),
                                (folder / 'reconciliation-overlays.json').read_bytes(),
                                enrolled)
    return enrolled, rows


class BrowserPushTransactionScopeTest(unittest.TestCase):
    def test_complete_prepared_manifests_fit_only_their_transaction_phase(self):
        for release, other, size in ((BROWSER_PUSH_SOURCE_A, BROWSER_PUSH_SOURCE_B, 31),
                                     (BROWSER_PUSH_SOURCE_B, BROWSER_PUSH_SOURCE_A, 9)):
            with self.subTest(release=release):
                _, rows = enrolled_inputs(release)
                self.assertEqual(len(rows), size)
                self.assertEqual(len(validate_transaction_scope(rows, release=release)), size)
                with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
                    validate_transaction_scope(rows)
                with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
                    validate_transaction_scope(rows, release=other)

    def test_exceptional_destinations_are_not_family_wildcards(self):
        cases = ((BROWSER_PUSH_SOURCE_A, A_ONLY[0], 'public_html/assets/img/unrelated-192.png'),
                 (BROWSER_PUSH_SOURCE_A, A_ONLY[2], 'public_html/unrelated.webmanifest'),
                 (BROWSER_PUSH_SOURCE_A, A_ONLY[3], 'public_html/unrelated-worker.js'),
                 (BROWSER_PUSH_SOURCE_B, B_ONLY[0], 'servernet_app/bootstrap/unrelated.php'))
        for release, pinned, sibling in cases:
            with self.subTest(release=release, destination=sibling):
                _, rows = enrolled_inputs(release)
                original = next(row for row in rows if row['destination'] == pinned)
                with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
                    validate_transaction_scope([original | {'destination': sibling}], release=release)

    def test_exact_operation_and_digests_are_required_for_each_new_exception(self):
        invented = '0' * 64
        for release, destinations, operation in ((BROWSER_PUSH_SOURCE_A, A_ONLY, 'add'),
                                                 (BROWSER_PUSH_SOURCE_B, B_ONLY, 'replace')):
            _, rows = enrolled_inputs(release)
            for destination in destinations:
                original = next(row for row in rows if row['destination'] == destination)
                self.assertEqual(original['operation'], operation)
                self.assertNotIn(invented, (original['before'], original['after']))
                wrong_operation = 'replace' if operation == 'add' else 'add'
                wrong_before = invented if operation == 'add' else None
                for change in ({'operation': wrong_operation}, {'before': wrong_before},
                               {'before': invented}, {'after': invented}):
                    with self.subTest(destination=destination, change=change):
                        with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
                            validate_transaction_scope([original | change], release=release)


class BrowserPushPinnedTransactionTest(unittest.TestCase):
    def test_source_a_installs_and_rolls_back_all_exact_bytes_in_scratch(self):
        enrolled, rows = enrolled_inputs(BROWSER_PUSH_SOURCE_A)
        candidates = [integration_blob(REPO, enrolled['git_source_commit'], row['source'], MAX_BLOB)
                      for row in rows]
        self.assert_source_a_round_trip(rows, candidates)

    def assert_source_a_round_trip(self, rows, candidates):
        """Use harmless isolated dirfds; do not bootstrap or execute staged files."""
        with TemporaryDirectory(prefix='servernet-push-a-transaction-test-') as temp:
            home = Path(temp).resolve() / 'site-account'
            home.mkdir(mode=0o700)

            def target(relative):
                parts = Path(relative).parts
                directory = home
                for component in parts[:-1]:
                    directory = directory / component
                    directory.mkdir(mode=0o700, exist_ok=True)
                return directory / parts[-1]

            state = target('deploy-backups/web-release-executor/browser-push-a-fixture')
            state.mkdir(mode=0o700)
            target('servernet_app/storage/framework/servernet-release.lock').touch(mode=0o600)
            installed = [target(row['destination']) for row in rows]
            sibling = target('public_html/assets/img/unrelated-fixture.png')
            sibling.write_bytes(b'unrelated test data')
            with shared_locks(home):
                self.assertEqual(install(home, state, rows, candidates,
                                         release=BROWSER_PUSH_SOURCE_A),
                                 {'status': 'installed_pending_activation_and_http', 'files': 31})
            for destination, candidate in zip(installed, candidates, strict=True):
                self.assertEqual(destination.read_bytes(), candidate)
                self.assertEqual(stat.S_IMODE(destination.stat().st_mode), 0o644)
            self.assertEqual(sibling.read_bytes(), b'unrelated test data')
            with shared_locks(home):
                with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
                    rollback(home, state, rows)
                self.assertTrue(all(destination.is_file() for destination in installed))
                self.assertEqual(rollback(home, state, rows, release=BROWSER_PUSH_SOURCE_A),
                                 {'status': 'rolled_back_pending_activation_and_http', 'files': 31})
            for index, (destination, candidate) in enumerate(zip(installed, candidates, strict=True)):
                self.assertFalse(destination.exists())
                self.assertEqual((state / f'source-removed-{index}').read_bytes(), candidate)
            self.assertEqual(sibling.read_bytes(), b'unrelated test data')
