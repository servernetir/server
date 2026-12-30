import datetime as dt
import json
import os
from pathlib import Path
import tempfile
import time
import unittest
from unittest.mock import patch
import cold


class ColdTest(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        home = Path(tmp.name)
        self.vault = home/'second'/home.name/'traffic-cold-v1'
        for folder in (home/'reports',home/'ops',home/'ops'/'recovery',self.vault):
            folder.mkdir(mode=0o700,parents=True)
        mock = patch.multiple(cold, SOURCE=home/'reports', LOCAL=home/'ops', HOME=home,
                              PACKS=home/'ops'/'recovery', medium=lambda: self.vault)
        mock.start()
        self.addCleanup(mock.stop)
        space = patch.object(cold.shutil,'disk_usage')
        self.disk = space.start()
        self.addCleanup(space.stop)
        self.disk.return_value.free = 50 * 1024**3
        (cold.LOCAL/'volume.json').write_text(json.dumps({'mount':str(home/'second')}))
        self.current = '20261103_100000-00000001.json'
        self.old = '20261103_095500-00000002.json'
        self.data = b'{"observed_at":"2026-11-03T09:55:00+00:00","current_cycle":"test","reports":[{}]}'
        for name in (self.old,self.current):
            (cold.SOURCE/name).write_bytes(self.data)
        (cold.SOURCE/'last-result.json').write_text(json.dumps({'source_file':self.current}))
        (cold.SOURCE/'run.lock').touch()
        self.cut = max(time.time()+60,dt.datetime(2027,1,1,tzinfo=dt.timezone.utc).timestamp())

    def archive(self):
        return cold.archive(cold.candidates(self.cut),self.cut,self.vault)

    def test_latest_and_recent_preserved(self):
        self.assertEqual(cold.candidates(time.time()-7*cold.DAY),[])
        self.assertEqual([k for k,fp in cold.candidates(self.cut)],[self.old])

    def test_link_and_offline_restore(self):
        pack=self.archive()
        self.assertTrue((cold.SOURCE/self.old).is_symlink())
        self.assertEqual((cold.SOURCE/self.old).read_bytes(),self.data)
        cold.verify(self.vault)
        self.vault.rename(self.vault.parent/'offline')
        cold.restore(pack)
        cold.restore(pack)
        self.assertFalse((cold.SOURCE/self.old).is_symlink())
        self.assertEqual((cold.SOURCE/self.old).read_bytes(),self.data)

    def test_wrong_destination(self):
        (self.vault/self.old).write_text('different')
        with self.assertRaises(ValueError):
            self.archive()
        self.assertFalse((cold.SOURCE/self.old).is_symlink())

    def test_modified_input(self):
        batch=cold.candidates(self.cut)
        (cold.SOURCE/self.old).write_bytes(self.data+b' ')
        with self.assertRaises(ValueError):
            cold.archive(batch,self.cut,self.vault)
        self.assertFalse((cold.SOURCE/self.old).is_symlink())

    def test_hardlink(self):
        os.link(cold.SOURCE/self.old,cold.SOURCE/'shadow')
        with self.assertRaises(ValueError):
            cold.candidates(self.cut)

    def test_corrupt_primary(self):
        pack=self.archive()
        (self.vault/self.old).write_bytes(b'changed')
        with self.assertRaises(ValueError):
            cold.verify(self.vault)
        cold.restore(pack)
        self.assertEqual((cold.SOURCE/self.old).read_bytes(),self.data)

    def test_low_space(self):
        self.disk.return_value.free = 20 * 1024**3
        with self.assertRaisesRegex(ValueError,'insufficient reserve'):
            self.archive()
        self.assertFalse((cold.SOURCE/self.old).is_symlink())

    def test_bad_json(self):
        (cold.SOURCE/self.old).write_text('not json')
        with self.assertRaises(ValueError):
            self.archive()
        self.assertFalse((cold.SOURCE/self.old).is_symlink())

    def test_no_unknown_restore(self):
        pack=self.archive()
        src=cold.SOURCE/self.old
        src.unlink()
        src.symlink_to(self.vault/'wrong')
        with self.assertRaises(ValueError):
            cold.restore(pack)
        self.assertEqual(os.readlink(src),str(self.vault/'wrong'))


if __name__ == '__main__':
    unittest.main()
