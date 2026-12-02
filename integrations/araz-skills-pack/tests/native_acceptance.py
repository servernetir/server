"""Run with the already installed Hermes launcher, not a substitute runtime."""
import json
import os
from pathlib import Path
import unittest

from tools.skill_manager_tool import _validate_frontmatter, _validate_content_size
from tools.skills_guard import scan_skill
from tools.skills_tool import find_all_skills, skill_view

ROOT = Path(os.environ['SERVERNET_SKILL_PACK_STAGE'])
MANIFEST = json.loads((ROOT / 'manifest.json').read_text())


class NativeSkillAcceptance(unittest.TestCase):
    def test_native_frontmatter_and_size_validation(self):
        for name in MANIFEST['skills']:
            with self.subTest(skill=name):
                content = (ROOT / 'skills' / name / 'SKILL.md').read_text()
                self.assertIsNone(_validate_frontmatter(content))
                self.assertIsNone(_validate_content_size(content))

    def test_native_security_scan(self):
        summaries = []
        for name in MANIFEST['skills']:
            result = scan_skill(ROOT / 'skills' / name, source='servernetir/server', trust_level='community')
            summaries.append({'name': name, 'verdict': result.verdict, 'findings': len(result.findings)})
            with self.subTest(skill=name):
                self.assertNotEqual(result.verdict, 'dangerous', result.summary)
        print('native_skill_scans=' + json.dumps(summaries, sort_keys=True))

    @unittest.skipUnless(os.environ.get('SERVERNET_SKILL_PACK_INSTALLED') == '1', 'Run after installation')
    def test_catalog_and_real_skill_views(self):
        names = {row['name'] for row in find_all_skills()}
        self.assertTrue(set(MANIFEST['skills']).issubset(names))
        for name in MANIFEST['skills']:
            with self.subTest(skill=name):
                view = json.loads(skill_view(name, preprocess=False))
                self.assertTrue(view.get('success'), view.get('error'))
                self.assertEqual(view['name'], name)
                self.assertIn('Source:', view['content'])
        print('native_loadable_skill_count=' + str(len(names)))


if __name__ == '__main__':
    unittest.main()
