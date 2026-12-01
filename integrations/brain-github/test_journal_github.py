from datetime import date
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch

import journal_github as worker

REPO = "example-team/example"
HEAD = "a" * 40
SECOND = "b" * 40
START = date(2026, 11, 20)
STOP = date(2026, 11, 22)


def row(ref, instant, **extra):
    return {"sha": ref, "commit": {"committer": {"date": instant}, **extra}}


class GitHubJournalTests(unittest.TestCase):
    def setUp(self):
        self.home = tempfile.TemporaryDirectory()
        self.addCleanup(self.home.cleanup)
        self.root = Path(self.home.name).resolve()
        self.dest = self.root / "GitHub Develop"

    def run_sync(self, pages, dry=False):
        replies = iter([([{"sha": HEAD}], False), *pages])
        calls = []

        def fake(repo, query):
            self.assertEqual(repo, REPO)
            calls.append(query)
            return next(replies)

        outcome = worker.sync(REPO, self.root, START, STOP, dry, request=fake)
        self.assertEqual(calls[0], {"sha": "develop", "per_page": 1})
        self.assertTrue(all(query["sha"] == HEAD for query in calls[1:]))
        self.assertEqual([query["page"] for query in calls[1:]], list(range(1, len(calls))))
        return outcome

    def test_only_commit_references_and_idempotent(self):
        pages = [([row(HEAD, "2026-11-21T02:03:04Z", message="DONOTCOPY", author={"email": "name@test.invalid"})], False)]
        self.assertEqual(self.run_sync(pages), (HEAD, 1, 1, 1))
        saved = self.dest / "2026-11-21.md"
        data = saved.read_text()
        self.assertIn(f"https://github.com/{REPO}/commit/{HEAD}", data)
        self.assertNotIn("DONOTCOPY", data)
        self.assertNotIn("test.invalid", data)
        self.assertEqual(saved.stat().st_mode & 0o777, 0o600)
        self.assertEqual(self.run_sync(pages), (HEAD, 1, 1, 0))

    def test_dry_run_does_not_create_folder(self):
        pages = [([row(HEAD, "2026-11-21T02:03:04Z")], False)]
        self.assertEqual(self.run_sync(pages, dry=True), (HEAD, 1, 1, 0))
        self.assertFalse(self.dest.exists())

    def test_pagination_pinned_and_utc_boundaries(self):
        pages = [([row(HEAD, "2026-11-21T23:59:59Z")], True),
                 ([row(SECOND, "2026-11-22T00:00:00Z")], False)]
        self.assertEqual(self.run_sync(pages), (HEAD, 1, 1, 1))
        self.assertFalse((self.dest / "2026-11-22.md").exists())

    def test_no_write_on_partial_pages(self):
        with patch.object(worker, "MAX_PAGES", 1), self.assertRaises(ValueError):
            self.run_sync([([row(HEAD, "2026-11-21T02:03:04Z")], True)])
        self.assertFalse(self.dest.exists())

    def test_no_write_on_cross_page_duplicate(self):
        one = row(HEAD, "2026-11-21T02:03:04Z")
        with self.assertRaises(ValueError):
            self.run_sync([([one], True), ([one], False)])
        self.assertFalse(self.dest.exists())

    def test_preflight_preserves_manual_note_and_other_days(self):
        self.dest.mkdir()
        existing = self.dest / "2026-11-21.md"
        existing.write_text("manual")
        with self.assertRaises(ValueError):
            self.run_sync([([row(HEAD, "2026-11-20T01:02:03Z"),
                             row(SECOND, "2026-11-21T02:03:04Z")], False)])
        self.assertEqual(existing.read_text(), "manual")
        self.assertFalse((self.dest / "2026-11-20.md").exists())

    def test_symlink_page_refused(self):
        self.dest.mkdir()
        target = self.root / "other.md"
        target.write_text("private")
        (self.dest / "2026-11-21.md").symlink_to(target)
        with self.assertRaises(OSError):
            self.run_sync([([row(HEAD, "2026-11-21T02:03:04Z")], False)])
        self.assertEqual(target.read_text(), "private")

    def test_wrong_schema_no_write(self):
        with self.assertRaises(ValueError):
            self.run_sync([([row(HEAD, "2026-11-21T02:03:04+00:00")], False)])
        self.assertFalse(self.dest.exists())

    def test_does_not_accept_other_origin(self):
        with self.assertRaises(ValueError):
            worker.public_request("example/..", {})
        with self.assertRaises(ValueError):
            worker.NoRedirect().redirect_request(None, None, 301, None, {}, "https://example.invalid/")

    def test_write_only_managed_snapshot(self):
        pages = [([row(HEAD, "2026-11-21T02:03:04Z")], False)]
        self.run_sync(pages)
        expanded = [([row(HEAD, "2026-11-21T02:03:04Z"), row(SECOND, "2026-11-21T03:04:05Z")], False)]
        self.assertEqual(self.run_sync(expanded), (HEAD, 1, 2, 1))
        self.assertTrue(worker.managed((self.dest / "2026-11-21.md").read_bytes()))
