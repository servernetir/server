"""Independent policy checks. No live guard import or real Git mutations."""
import contextlib
import io
import sys
import tempfile
import types
import unittest
from pathlib import Path
from unittest.mock import Mock, patch


def need(test, message):
    if not test:
        raise ValueError(message)


with patch.dict(sys.modules, {
        'compact': types.SimpleNamespace(compact=Mock()),
        'pack': types.SimpleNamespace(pack=Mock()),
        'guard': types.SimpleNamespace(check=Mock(), cmd=Mock(), git=Mock(), need=need, ops=None, root=None)
}):
    import daily


def usage(free):
    return types.SimpleNamespace(total=100, free=free)


class Policies(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        daily.root = Path(tmp.name)
        daily.ops = daily.root
        daily.git = Mock(return_value=b'https://github.com/servernetir/server.git\n')
        daily.compact = Mock(return_value='verified')
        daily.check = Mock()
        daily.pack = Mock()
        daily.cmd = Mock(return_value='{"result":{"status":1,"data":[{"documentroot":"/usr/bin"}]}}')
        self.p = self.make('src')
        self.now = self.p.stat().st_ctime + daily.DAY * 1.5

    @staticmethod
    def make(name):
        p = daily.root / 'build-20261229' / name
        for leaf in ['.git', 'website/app', 'website/vendor']:
            (p / leaf).mkdir(parents=True)
        (p / 'website/artisan').touch()
        return p

    def execute(self, mode='--apply', free=(14, 14), age=0):
        with patch.object(daily.time, 'time', return_value=self.now + age * daily.DAY), \
                patch.object(daily.shutil, 'disk_usage', side_effect=[usage(n) for n in (*free, free[-1], free[-1])]), \
                patch.object(sys, 'argv', ['daily.py', mode]), contextlib.redirect_stdout(io.StringIO()):
            daily.run()

    def test_boundaries(self):
        self.assertEqual([daily.age_days(usage(i)) for i in [9, 15, 16, 20, 21]], [1, 1, 2, 2, 7])
        with self.assertRaises(ValueError):
            daily.age_days(usage(-1))

    def test_dry(self):
        self.execute('--check')
        self.assertFalse(daily.compact.call_args.args[2])
        daily.pack.assert_not_called()

    def test_extras(self):
        self.make('checked')
        self.make('unreviewed')
        self.execute()
        self.assertEqual({c.args[0].name for c in daily.compact.call_args_list}, {'checked', 'src'})
        daily.pack.assert_not_called()

    def test_seven_days(self):
        self.execute(free=(25, 25), age=6)
        daily.pack.assert_called_once_with(self.p, True)

    def test_recovery(self):
        self.execute(free=(14, 25))
        daily.compact.assert_not_called()

    def test_recent(self):
        self.execute(age=-1)
        daily.compact.assert_not_called()

    def test_env(self):
        (self.p / 'website/.env').touch()
        self.execute()
        daily.compact.assert_not_called()

    def test_wrong_project(self):
        daily.git.return_value = b'other'
        self.execute()
        daily.compact.assert_not_called()

    def test_exclusion(self):
        daily.check.side_effect = ValueError('protected')
        self.execute()
        daily.compact.assert_not_called()

    def test_live(self):
        daily.cmd.return_value = daily.cmd.return_value.replace('/usr/bin', str(self.p / 'website'))
        self.execute()
        daily.compact.assert_not_called()

    def test_domain_failure(self):
        daily.cmd.return_value = '{"result":{"status":0}}'
        with self.assertRaises(ValueError):
            self.execute()
        daily.compact.assert_not_called()

    def test_pack_review(self):
        (daily.ops / 'checkout-receipts.jsonl').write_text('{"action":"sparse","path":"' + str(self.p) + '"}\n')
        self.execute('--pack-reviewed')
        daily.compact.assert_not_called()
        daily.pack.assert_called_once_with(self.p, True)


if __name__ == '__main__':
    unittest.main()
