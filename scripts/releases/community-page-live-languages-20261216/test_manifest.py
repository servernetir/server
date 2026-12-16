import hashlib
import json
from pathlib import Path
import unittest

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[2]
RELEASE = 'community-page-live-languages-20261216'
SOURCE = 'd46fae5555df3b47d7354968933d0dd1a4b46308'


class CommunityLiveManifestTest(unittest.TestCase):
    def setUp(self):
        self.manifest = json.loads((HERE / 'manifest.json').read_text())
        self.rows = self.manifest['files']

    def test_exact_immutable_scope(self):
        self.assertEqual(self.manifest['schema'], 'servernet-web-release/v1')
        self.assertEqual(self.manifest['release'], RELEASE)
        self.assertEqual(self.manifest['git_source_commit'], SOURCE)
        self.assertIs(self.manifest['deployment_authorized'], False)
        self.assertEqual(len(self.rows), 10)
        self.assertEqual((HERE / 'reconciliation-overlays.json').read_text(), '{}\n')
        self.assertEqual(sum(r['operation'] == 'add' for r in self.rows), 1)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 9)

    def test_source_hashes_and_destinations(self):
        for row in self.rows:
            source = ROOT / row['source']
            self.assertTrue(source.is_file(), row['source'])
            self.assertEqual(hashlib.sha256(source.read_bytes()).hexdigest(), row['after'])
            self.assertEqual(row['destination'], 'servernet_app/' + row['source'].removeprefix('website/'))
            self.assertIn(row['operation'], {'add', 'replace'})
            if row['operation'] == 'add':
                self.assertIsNone(row['before'])
            else:
                self.assertRegex(row['before'], r'^[0-9a-f]{64}$')
            self.assertRegex(row['after'], r'^[0-9a-f]{64}$')

    def test_language_scope_only(self):
        sources = {r['source'] for r in self.rows}
        self.assertEqual(sources, set(['website/app/Http/Controllers/CommunityPageController.php','website/app/Http/Controllers/InternationalMarketController.php','website/app/Http/Controllers/SiteController.php','website/app/Services/SiteMenu.php','website/app/Support/InternationalMarket.php','website/config/international-market.php','website/config/servernet.php','website/resources/views/layouts/site.blade.php','website/resources/views/pages/community.blade.php','website/routes/web.php']))
        self.assertFalse(any('/Account/' in p or '/Billing/' in p or '/Finance/' in p for p in sources))


if __name__ == '__main__':
    unittest.main()
