import json
import shutil
import os
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch
import zipfile
import tarfile
import io

import verify_release_candidate as v


class StageTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.root = Path(self.tmp.name).resolve()
        self.data = b'reviewed synthetic payload'
        self.pins = {'vendor/example.php': {'before': None, 'after': v.sha(self.data)}}
        self.file = self.root / 'vendor/example.php'
        self.file.parent.mkdir()
        self.file.write_bytes(self.data)

    def test_exact_stage(self):
        v.verify_stage(self.root, self.pins)

    def test_changed_bytes(self):
        self.file.write_bytes(b'changed')
        with self.assertRaises(ValueError):
            v.verify_stage(self.root, self.pins)

    def test_extra_file(self):
        (self.root / 'extra').touch()
        with self.assertRaises(ValueError):
            v.verify_stage(self.root, self.pins)

    def test_missing_file(self):
        self.file.unlink()
        with self.assertRaises(ValueError):
            v.verify_stage(self.root, self.pins)

    def test_symlink(self):
        self.file.unlink()
        self.file.symlink_to('/dev/null')
        with self.assertRaises(ValueError):
            v.verify_stage(self.root, self.pins)

    def test_noncanonical(self):
        for path in ('../escape', '/absolute', 'a//b', 'a/./b', 'a/../b', 'a\\b'):
            with self.subTest(path=path), self.assertRaises(ValueError):
                v.canonical(path)

    def test_framework_count_and_digest(self):
        mapping = {'vendor/laravel/framework/example': v.sha(b'fixture')}
        with patch.dict(v.TREE, {'before': (1, v.digest(mapping))}):
            v.verify_tree(mapping, 'before')
            with self.assertRaises(ValueError):
                v.verify_tree({}, 'before')
            with self.assertRaises(ValueError):
                v.verify_tree({next(iter(mapping)): v.sha(b'changed')}, 'before')

    def test_wrong_archive(self):
        with self.assertRaisesRegex(ValueError, 'ZIP hash mismatch'):
            v.verify_artifact(b'not the approved build')


@unittest.skipUnless(os.environ.get('FRAMEWORK_ARTIFACT'), 'fixed artifact not supplied')
class RealArtifactTests(unittest.TestCase):
    def test_pins_and_raw_stage_rejected(self):
        data = Path(os.environ['FRAMEWORK_ARTIFACT']).read_bytes()
        pins = v.verify_artifact(data)
        self.assertEqual(len(pins), 50)
        self.assertEqual(v.digest(pins), '38155b1c0db9c663feb6abdb58b21bf05ffd1b35f4f112e27abd682d3dd12ac5')
        self.assertEqual(sum(r['before'] is None for r in pins.values()), 2)
        with tempfile.TemporaryDirectory() as work:
            root = Path(work).resolve()
            with zipfile.ZipFile(io.BytesIO(data)) as z:
                tar = z.read('framework-delta.tar.gz')
            with tarfile.open(fileobj=io.BytesIO(tar), mode='r:gz') as t:
                for name in pins:
                    p = root / name
                    p.parent.mkdir(parents=True, exist_ok=True)
                    p.write_bytes(t.extractfile('payload/' + name).read())
            with self.assertRaisesRegex(ValueError, 'stage inventory/hash mismatch'):
                v.verify_stage(root, pins)
            actual = v.inventory(root)
            self.assertEqual({k for k in pins if pins[k]['after'] != actual[k]}, set(v.MAPS))

    def test_tampered_archive(self):
        data = Path(os.environ['FRAMEWORK_ARTIFACT']).read_bytes()
        with self.assertRaisesRegex(ValueError, 'ZIP hash mismatch'):
            v.verify_artifact(data[:-1] + bytes([data[-1] ^ 1]))


@unittest.skipUnless(os.environ.get('FRAMEWORK_REBUILD'), 'isolated rebuild not supplied')
class RebuildTests(unittest.TestCase):
    def test_equivalent_payload(self):
        root = Path(os.environ['FRAMEWORK_REBUILD']).resolve()
        pins = v.verify_rebuild(root)
        self.assertEqual(v.digest(pins), v.PINS_SHA)
        self.assertEqual(len(pins), 50)

    def test_rebuild_inventory_order_is_incidental_but_duplicates_and_drift_fail(self):
        root = Path(os.environ['FRAMEWORK_REBUILD']).resolve()
        with tempfile.TemporaryDirectory() as work:
            copy = Path(work).resolve() / 'delta'
            shutil.copytree(root, copy)
            for name in v.INVENTORY_SHA:
                file = copy / name
                original = file.read_bytes()
                parsed = json.loads(original)
                file.write_text(json.dumps(dict(reversed(list(parsed.items())))))
                self.assertNotEqual(v.sha(file.read_bytes()), v.INVENTORY_SHA[name])
                self.assertEqual(v.digest(v.verify_rebuild(copy)), v.PINS_SHA)
                key = next(iter(parsed))
                file.write_text('{' + json.dumps(key) + ':' + json.dumps(parsed[key]) + ',' + file.read_text()[1:])
                with self.assertRaisesRegex(ValueError, 'duplicate JSON key'):
                    v.verify_rebuild(copy)
                parsed[key] = v.sha(b'changed')
                file.write_text(json.dumps(parsed))
                with self.assertRaisesRegex(ValueError, 'canonical inventory hash mismatch'):
                    v.verify_rebuild(copy)
                file.write_bytes(original)

    def test_rebuild_rejects_manifest_or_payload_change(self):
        root = Path(os.environ['FRAMEWORK_REBUILD']).resolve()
        with tempfile.TemporaryDirectory() as work:
            copy = Path(work).resolve() / 'delta'
            shutil.copytree(root, copy)
            manifest = copy / 'delta.json'
            original = manifest.read_bytes()
            parsed = json.loads(original)
            parsed['run_id'] = '99999999999'
            manifest.write_text(json.dumps(parsed))
            self.assertEqual(v.digest(v.verify_rebuild(copy)), v.PINS_SHA)
            parsed['scope'] = 'changed scope'
            manifest.write_text(json.dumps(parsed))
            with self.assertRaisesRegex(ValueError, 'delta manifest mismatch'):
                v.verify_rebuild(copy)
            manifest.write_bytes(original)
            (copy / 'payload/composer.lock').write_bytes(b'changed')
            with self.assertRaisesRegex(ValueError, 'payload hash mismatch'):
                v.verify_rebuild(copy)


if __name__ == '__main__':
    unittest.main()
