import hashlib
import importlib.util
import json
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch

spec = importlib.util.spec_from_file_location('acceptance_patch', Path(__file__).with_name('acceptance-patch.py'))
release = importlib.util.module_from_spec(spec)
spec.loader.exec_module(release)


class PatchTests(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.root = Path(self.temp.name)
        self.source = self.root / 'source'
        self.source.mkdir()
        self.directory = self.root / 'backup'
        self.directory.mkdir(mode=0o700)
        self.targets = {}
        self.files = {}
        for i in range(2):
            key = 'payload-' + str(i)
            target = self.root / ('live-' + str(i))
            target.write_bytes(b'old')
            (self.source / key).write_bytes(b'new')
            self.targets[key] = (target, hashlib.sha256(b'old').hexdigest())
            self.files[key] = hashlib.sha256(b'new').hexdigest()
        self.manifest = {'files': self.files}
        self.scope = patch.object(release, 'TARGETS', self.targets)
        self.scope.start()

    def tearDown(self):
        self.scope.stop()
        self.temp.cleanup()

    def test_apply_backup_and_guarded_rollback(self):
        release.apply(self.source, self.manifest, self.directory, 'a' * 40)
        for target, _ in self.targets.values():
            self.assertEqual(target.read_bytes(), b'new')
        self.assertEqual((self.directory / 'before-0').stat().st_mode & 0o777, 0o600)
        with self.assertRaisesRegex(ValueError, 'reconciliation'):
            release.apply(self.source, self.manifest, self.directory, 'a' * 40)
        release.rollback(self.manifest, self.directory, 'a' * 40)
        self.assertTrue(all(p.read_bytes() == b'old' for p, _ in self.targets.values()))

    def test_changed_preimage_prevents_every_write(self):
        self.targets['payload-1'][0].write_bytes(b'concurrent change')
        with self.assertRaisesRegex(ValueError, 'preimage_changed'):
            release.apply(self.source, self.manifest, self.directory, 'a' * 40)
        self.assertEqual(self.targets['payload-0'][0].read_bytes(), b'old')
        self.assertEqual(list(self.directory.iterdir()), [])

    def test_rollback_preserves_later_edit_and_every_other_file(self):
        release.apply(self.source, self.manifest, self.directory, 'a' * 40)
        self.targets['payload-1'][0].write_bytes(b'owner edit')
        with self.assertRaisesRegex(ValueError, 'destination_changed'):
            release.rollback(self.manifest, self.directory, 'a' * 40)
        self.assertEqual(self.targets['payload-0'][0].read_bytes(), b'new')
        self.assertEqual(self.targets['payload-1'][0].read_bytes(), b'owner edit')

    def test_partial_apply_can_only_be_rolled_back_explicitly(self):
        real = release.replace
        def interrupted(target, data, expected):
            if target == self.targets['payload-1'][0]:
                raise RuntimeError('interrupted')
            return real(target, data, expected)
        with patch.object(release, 'replace', side_effect=interrupted):
            with self.assertRaisesRegex(RuntimeError, 'interrupted'):
                release.apply(self.source, self.manifest, self.directory, 'a' * 40)
        self.assertEqual(json.loads((self.directory / 'receipt.json').read_text())['phase'], 'installing')
        release.rollback(self.manifest, self.directory, 'a' * 40)
        self.assertTrue(all(p.read_bytes() == b'old' for p, _ in self.targets.values()))


if __name__ == '__main__':
    unittest.main()
