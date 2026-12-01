import copy
import importlib.util
import json
from pathlib import Path
import unittest

s=importlib.util.spec_from_file_location('servers',Path(__file__).resolve().parents[1]/'scripts/localize-legacy-server-patches.py');m=importlib.util.module_from_spec(s);s.loader.exec_module(m)

class ServerPatchTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.raw=m.cpu.MANIFEST.read_bytes();cls.rows=json.loads(cls.raw);cls.source=m.reference(cls.rows)

    def test_exact_reproduction_and_counts(self):
        out,counts=m.localize(self.source)
        self.assertEqual(self.raw,m.cpu.serialize(out));self.assertEqual(self.source,m.reference(out))
        self.assertEqual({l:{'translated':661,'fixed':324} for l in m.cpu.NEW_LOCALES},counts)
        self.assertEqual(out,m.localize(out)[0]);self.assertEqual(39,sum(map(m.new_server,out)));self.assertEqual(34,sum(map(m.effective_patch,out)))
        for a,b in zip(self.source,out):
            if 'before' in a:self.assertEqual(a['before'],b['before'])

    def test_shapes_tokens_and_no_copied_prose(self):
        for row in self.rows:
            for path,mapping in m.maps(row):
                self.assertEqual(set(m.cpu.BASE_LOCALES+m.cpu.NEW_LOCALES+ (('label',) if path.endswith('/direct') else ())),mapping.keys())
                for i,l in enumerate(m.cpu.NEW_LOCALES):
                    m.cpu.validate_tokens(mapping['en'],mapping[l],path)
                    if path.endswith(('/direct','/value')):
                        data=row['data'] if m.new_server(row) else row['patch'];label=data['specs'][int(path.split('/')[1])]['label']['en'];self.assertEqual(m.value(label,mapping['en'],i)[0],mapping[l])
                    else:self.assertNotEqual(mapping['en'],mapping[l])
            if m.new_server(row):
                d=row['data'];self.assertIsNone(d['strengths']);self.assertIsNone(d['weaknesses'])
                for l in m.cpu.NEW_LOCALES:
                    self.assertTrue(d['hero_d'][l].startswith(d['name'][l]));self.assertLessEqual(len(d['hero_d'][l]),160)

    def test_drift_fails(self):
        for mutation in ('guard','translation','source'):
            rows=copy.deepcopy(self.rows)
            if mutation=='guard':next(r for r in rows if m.effective_patch(r))['before']['body']={'en':'changed'}
            else:next(r for r in rows if m.new_server(r))['data']['name']['ru' if mutation=='translation' else 'en']='changed'
            with self.assertRaises(ValueError):m.localize(rows)

if __name__=='__main__':unittest.main()
