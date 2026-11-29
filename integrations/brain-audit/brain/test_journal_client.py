from datetime import date, timedelta
import os
from pathlib import Path
import tempfile
import unittest

import journal_client as j


class JournalTests(unittest.TestCase):
    def setUp(self):
        self.start = date(2025, 1, 15)
        self.stop = self.start + timedelta(days=1)
        self.envelope = {"version": 1, "timezone": "UTC", "from": str(self.start),
                         "to": str(self.stop), "counts": [{"day": str(self.start),
                         "category": "support", "state": "completed", "count": 2}]}

    def mutate(self, **fields):
        self.envelope["counts"][0].update(fields)
        with self.assertRaises((TypeError, ValueError)):
            j.validate(self.envelope, self.start, self.stop)

    def test_reject_out_of_range_date(self):
        self.mutate(day=str(self.stop))

    def test_reject_unapproved_fields(self):
        self.mutate(command="raw data must not enter notes")

    def test_reject_bad_category_and_count(self):
        self.mutate(category="arbitrary", count=True)

    def test_reject_duplicate_bucket(self):
        self.envelope["counts"] *= 2
        with self.assertRaises(ValueError):
            j.validate(self.envelope, self.start, self.stop)

    def test_rotation_and_idempotency_and_manual_edit(self):
        with tempfile.TemporaryDirectory() as d:
            root = Path(d).resolve()
            token = root / "credential"
            token.write_text("a" * 64)
            token.chmod(0o600)
            def feed(t, start, stop):
                self.assertEqual(t, "a"*64)
                return j.validate(self.envelope, start, stop)
            self.assertEqual(j.sync(token, root, self.start, self.stop, True, fetcher=feed), (1, 0))
            self.assertFalse((root/"Plugin Audit").exists())
            self.assertEqual(j.sync(token, root, self.start, self.stop, False, fetcher=feed), (1, 1))
            p = root/"Plugin Audit"/f"{self.start}.md"
            self.assertTrue(j.is_managed(p.read_bytes()))
            before = p.stat().st_mtime_ns
            self.assertEqual(j.sync(token, root, self.start, self.stop, False, fetcher=feed), (1, 0))
            self.assertEqual(p.stat().st_mtime_ns, before)
            self.envelope["counts"][0]["count"] = 3
            self.assertEqual(j.sync(token, root, self.start, self.stop, False, fetcher=feed), (1, 1))
            self.assertTrue(j.is_managed(p.read_bytes()))
            p.write_bytes(p.read_bytes()+b"manual changes")
            with self.assertRaisesRegex(ValueError, "no overwrite"):
                j.sync(token, root, self.start, self.stop, False, fetcher=feed)
            self.assertTrue(p.read_bytes().endswith(b"manual changes"))

    def test_page_symlink_is_rejected(self):
        with tempfile.TemporaryDirectory() as d:
            root = Path(d).resolve()
            target = root / "outside"
            target.write_bytes(b"private data")
            (root / f"{self.start}.md").symlink_to(target)
            with self.assertRaises(OSError):
                j.write_page(root, self.start, b"x")
            self.assertEqual(target.read_bytes(), b"private data")

    def test_credential_mode_and_symlink(self):
        with tempfile.TemporaryDirectory() as d:
            token = Path(d) / "token"
            token.write_text("a"*64)
            token.chmod(0o644)
            with self.assertRaises(ValueError):
                j.secret(token)
            token.chmod(0o600)
            link = Path(d)/"link"
            os.symlink(token, link)
            with self.assertRaises(OSError):
                j.secret(link)

    def test_reject_redirect(self):
        with self.assertRaises(ValueError):
            j.NoRedirect().redirect_request(None, None, 302, "", {}, "https://elsewhere.example")

    def test_endpoint_requires_https_and_exact_resource(self):
        url = "https://console.example.com/api/servernet-brain/v1/audit"
        self.assertEqual(j.check_endpoint(url), url)
        for rejected in (url.replace("https:", "http:"), url + "?v=1",
                         url + "#fragment", url.replace("console", "user@console"),
                         url.replace("v1/audit", "v1/other")):
            with self.subTest(rejected=rejected), self.assertRaises(ValueError):
                j.check_endpoint(rejected)


if __name__ == "__main__":
    unittest.main()
