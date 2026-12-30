"""The growth wrapper returns the same route cache file after success, refusal and interruption."""
from contextlib import nullcontext
import hashlib
import importlib.util
import json
from pathlib import Path
import tempfile
import unittest
from unittest import mock

import bundle
import search_growth_scope as growth

SOURCE = Path(bundle.HERE).parent/'releases/search-growth/route_cache_install.py'
BYTES = b'<?php // cached routes'
DIGEST = hashlib.sha256(BYTES).hexdigest()


class GrowthRouteCacheTest(unittest.TestCase):
    def setUp(self):
        spec = importlib.util.spec_from_file_location('growth_route_cache', SOURCE)
        self.tool = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(self.tool)
        folder = tempfile.TemporaryDirectory()
        self.addCleanup(folder.cleanup)
        self.work = Path(folder.name)/'work'
        self.work.mkdir()
        self.cache = Path(folder.name)/'cache/routes-v7.php'
        self.cache.parent.mkdir()
        self.cache.write_bytes(BYTES)
        self.cache.chmod(0o644)
        self.tool.CACHE = self.cache
        self.tool.locks = lambda patient=False: nullcontext()
        self.tool.routes = mock.Mock(return_value=['a', 'b'])

    def assert_restored(self):
        self.assertEqual(BYTES, self.cache.read_bytes())
        self.assertEqual(0o644, self.cache.stat().st_mode & 0o777)

    def test_same_file_returns_after_success_and_failure(self):
        with self.tool.set_aside(self.work, DIGEST) as before:
            self.assertEqual(['a', 'b'], before)
            self.assertFalse(self.cache.exists())
        self.assert_restored()
        (self.work/'routes-v7.php').unlink()
        with self.assertRaises(InterruptedError):
            with self.tool.set_aside(self.work, DIGEST):
                raise InterruptedError('interrupted')
        self.assert_restored()

    def test_nothing_moves_when_the_cache_is_not_the_reviewed_one(self):
        cases = {'digest_changed': lambda: self.cache.write_bytes(b'other'),
                 'other_cache_present': lambda: (self.cache.parent/'config.php').write_text('x'),
                 'cached_routes_differ': lambda: setattr(self.tool, 'routes', mock.Mock(side_effect=[['a'], ['b']]))}
        for label, change in cases.items():
            with self.subTest(label):
                self.cache.write_bytes(BYTES)
                (self.cache.parent/'config.php').unlink(missing_ok=True)
                change()
                with self.assertRaisesRegex(RuntimeError, label):
                    with self.tool.set_aside(self.work, DIGEST):
                        self.fail('entered')
                self.assertTrue(self.cache.exists())
                self.assertFalse((self.work/'routes-v7.php').exists())

    def test_a_cache_built_by_someone_else_meanwhile_is_not_overwritten(self):
        with self.assertRaisesRegex(RuntimeError, 'digest_changed'):
            with self.tool.set_aside(self.work, DIGEST):
                self.cache.write_bytes(b'newer')
        self.assertEqual(b'newer', self.cache.read_bytes())

    def test_the_old_cache_stays_out_when_another_release_changed_the_routes(self):
        with self.assertRaisesRegex(RuntimeError, 'cache_left_out_because_routes_changed'):
            with self.tool.set_aside(self.work, DIGEST):
                self.tool.routes = lambda uncached=False, saved=None: ['a', 'b', 'c'] if uncached else ['a', 'b']
        self.assertFalse(self.cache.exists())
        self.assertEqual(BYTES, (self.work/'routes-v7.php').read_bytes())

    def run_tool(self, *arguments):
        backups = self.work.parent
        capsule = backups/'capsule-search-growth-20261230-r4'
        capsule.mkdir(exist_ok=True)
        manifest = b'{"files":[{"destination":"servernet_app/lang/en/a.php"}]}'
        (capsule/'manifest.json').write_bytes(manifest)
        self.tool.BACKUPS = backups
        pins = {'manifest_sha256': hashlib.sha256(manifest).hexdigest()}
        with mock.patch.object(self.tool.sys, 'argv', ['tool', *arguments]), \
                mock.patch.object(self.tool.os, 'getuid', return_value=self.work.stat().st_uid or 1), \
                mock.patch.object(self.tool.Path, 'home', return_value=self.tool.HOME), \
                mock.patch.object(self.tool, 'verified', lambda path, digest: path.read_bytes()), \
                mock.patch.object(self.tool.signal, 'signal'), mock.patch.object(bundle, 'profile', return_value=pins), \
                mock.patch('builtins.print'):
            self.tool.main()

    def test_a_refused_run_can_be_repeated_and_each_action_can_be_recovered(self):
        release = 'search-growth-20261230-r4'
        attempt = release + '-' + 'a' * 24
        self.tool.operate = mock.Mock(side_effect=RuntimeError('operator_stopped:prepare'))
        for _ in range(2):
            with self.assertRaisesRegex(RuntimeError, 'operator_stopped'):
                self.run_tool('install', release, DIGEST)
            self.assert_restored()
        with self.assertRaisesRegex(RuntimeError, 'operator_stopped'):
            self.run_tool('rollback', release, DIGEST, '--attempt', attempt)
        self.cache.unlink()
        folder = next(self.work.parent.glob(f'route-cache-{release}-rollback-*')).name
        self.run_tool('restore', release, DIGEST, '--work', folder)
        self.assert_restored()
        for bad in ('../x', 'work', ''):
            with self.assertRaisesRegex(RuntimeError, 'invalid_work'):
                self.run_tool('restore', release, DIGEST, '--work', bad)

    def test_releases_that_can_change_routes_are_refused(self):
        folder = Path(bundle.HERE).parent/'releases'
        rows = json.loads((folder/'search-growth-20261230-r4/manifest.json').read_bytes())['files']
        self.assertIn('search-growth-20261230-r4', growth.ROUNDS)
        self.tool.refuse_route_changes([row['destination'] for row in rows])
        for path in ('routes/web.php', 'config/locales.php', 'app/Providers/AppServiceProvider.php'):
            with self.assertRaisesRegex(RuntimeError, 'release_can_change_routes'):
                self.tool.refuse_route_changes(['servernet_app/' + path])

    def test_only_generated_names_are_ignored_when_comparing(self):
        row = {'uri': 'x', 'name': 'generated::abcdefghijklmnop', 'path': 'one'}
        same = dict(row, name='generated::ponmlkjihgfedcba', path='two')
        self.assertEqual(self.tool.normalized([row]), self.tool.normalized([same]))
        self.assertNotEqual(self.tool.normalized([row]), self.tool.normalized([dict(row, uri='y')]))


if __name__ == '__main__':
    unittest.main()
