import copy
import importlib.util
import json
from pathlib import Path
import unittest

spec = importlib.util.spec_from_file_location('storage', Path(__file__).resolve().parents[1]/'scripts/localize-legacy-storage-memory.py')
storage = importlib.util.module_from_spec(spec)
spec.loader.exec_module(storage)

class StorageMemoryTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.committed = storage.cpu.MANIFEST.read_bytes()
        cls.records = json.loads(cls.committed)
        cls.source = storage.reference(cls.records)

    def test_reproduction_and_scope(self):
        output, counts = storage.localize(self.source)
        self.assertEqual(self.committed, storage.cpu.serialize(output))
        self.assertEqual(self.source, storage.reference(output))
        self.assertEqual({l: {'translated': 1221, 'fixed': 509} for l in storage.cpu.NEW_LOCALES}, counts)
        self.assertEqual(output, storage.localize(output)[0])
        for old, new in zip(self.source, output):
            if not storage.target(old): self.assertEqual(old, new)

    def test_exact_locale_maps_and_technical_identifiers(self):
        for row in filter(storage.target, self.records):
            d = row['data']
            for path, mapping in storage.cpu.maps(row):
                self.assertEqual(set(storage.cpu.BASE_LOCALES+storage.cpu.NEW_LOCALES), mapping.keys())
                for l in storage.cpu.NEW_LOCALES:
                    self.assertTrue(mapping[l].strip())
                    storage.cpu.validate_tokens(mapping['en'], mapping[l], path)
                    if path.endswith('/value'): self.assertEqual(mapping['en'], mapping[l])
                    else: self.assertNotEqual(mapping['en'], mapping[l])
            for i,l in enumerate(storage.cpu.NEW_LOCALES):
                self.assertTrue(d['summary'][l].startswith(d['name'][l]))
                self.assertLessEqual(len(d['summary'][l]),160)
                self.assertEqual(3,len(d['body'][l].split('\n\n')))
                model=d['specs'][0]['value']['en']
                self.assertIn(storage.display(model,i),d['name'][l])

    def test_source_or_translation_drift_fails(self):
        for change in (lambda d:d['attrs'].__setitem__('gb',123), lambda d:d['name'].__setitem__('en','new source'),lambda d:d['name'].__setitem__('ru','conflict')):
            records=copy.deepcopy(self.records)
            change(next(row['data'] for row in records if storage.target(row)))
            with self.assertRaises(ValueError): storage.localize(records)

if __name__=='__main__': unittest.main()
