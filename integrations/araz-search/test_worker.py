import hashlib
import unittest
from pathlib import Path
from tempfile import TemporaryDirectory
from worker import search

class SearchTest(unittest.TestCase):
    def test_live_and_private(self):
        with TemporaryDirectory() as d:
            root = Path(d)
            page = root / 'article.md'
            job = {'id':'a','terms':[hashlib.sha256('adns'.encode()).hexdigest()]}
            page.write_text('other topic')
            self.assertEqual(search(root,job)['sources'],[])
            page.write_text('DNS private example.\nsupport_public: DNS private example')
            result = search(root,job)
            self.assertIn('dns',result['checks'])
            self.assertNotIn('private',str(result))
            page.write_text('---\nclassification: public\nstatus: verified\nreview_at: 2099-01-01\n---\nsupport_public: DNS inspect TTL')
            self.assertEqual(search(root,job)['excerpts'],['DNS inspect TTL'])
            page.write_text(page.read_text().replace('2099','2000'))
            self.assertEqual(search(root,job)['excerpts'],[])
            page.write_text('---\nstatus: revoked\n---\nDNS')
            self.assertEqual(search(root,job)['sources'],[])
            page.unlink()
            self.assertEqual(search(root,job)['scanned'],0)

if __name__ == '__main__':
    unittest.main()
