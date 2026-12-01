import copy
import importlib.util
import json
from pathlib import Path
import unittest

s=importlib.util.spec_from_file_location('parts',Path(__file__).resolve().parents[1]/'scripts/localize-legacy-remaining-parts.py')
parts=importlib.util.module_from_spec(s); s.loader.exec_module(parts)

class PartsTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.raw=parts.cpu.MANIFEST.read_bytes(); cls.records=json.loads(cls.raw); cls.source=parts.reference(cls.records)

    def test_exact_scope_and_reproducibility(self):
        out,counts=parts.localize(self.source)
        self.assertEqual(self.raw,parts.cpu.serialize(out))
        self.assertEqual(self.source,parts.reference(out))
        self.assertEqual({l:{'translated':1055,'fixed':227} for l in parts.cpu.NEW_LOCALES},counts)
        self.assertEqual(out,parts.localize(out)[0]); self.assertEqual(207,sum(parts.target(r) for r in out))

    def test_locale_shapes_and_tokens(self):
        for row in filter(parts.target,self.records):
            d=row['data']
            for path,m in parts.cpu.maps(row):
                self.assertEqual(set(parts.cpu.BASE_LOCALES+parts.cpu.NEW_LOCALES),m.keys())
                for l in parts.cpu.NEW_LOCALES:
                    parts.cpu.validate_tokens(m['en'],m[l],path)
                    if path.endswith('/value'): self.assertEqual(m['en'],m[l])
                    else: self.assertNotEqual(m['en'],m[l])
            for l in parts.cpu.NEW_LOCALES:
                self.assertTrue(d['summary'][l].startswith(d['name'][l])); self.assertLessEqual(len(d['summary'][l]),160)
                self.assertEqual(3,len(d['body'][l].split('\n\n')))

    def test_refuse_source_or_locale_drift(self):
        for key,lang,value in [('name','en','changed'),('body','ru','conflict'),('tagline','fa','changed')]:
            source=copy.deepcopy(self.records); row=next(r for r in source if parts.target(r)); row['data'][key][lang]=value
            with self.assertRaises(ValueError): parts.localize(source)

if __name__=='__main__': unittest.main()
