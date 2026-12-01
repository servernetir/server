from datetime import datetime, timezone
from pathlib import Path
import tempfile
import unittest

from journal_knowledge import publish

NOW = datetime(2026, 12, 1, 21, 40, tzinfo=timezone.utc)
STAMP = "2026-12-01T21:00:00Z"


def snapshot(**extra):
    return {"schema": 1, "as_of": STAMP, "cases": 3, "topics": {"dns": 2},
            "outcomes": {"customer_confirmed_report": 1, "staff_closed_unconfirmed": 2},
            "techniques": {"staff_reported_dns_change": 1}} | extra


def receipt(**extra):
    return {"schema": 1, "date": "2026-12-02", "slug": "journal-test", "title": "ثبت تصمیم",
            "decision": "نتیجهٔ فنی بررسی شد.", "evidence": "یک آزمون قبول شد.",
            "next_step": "اجرای بعدی را بررسی کن."} | extra


class JournalTest(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root = Path(temp.name).resolve()

    def run_write(self, obj, kind="support", dry=False):
        return publish(kind, obj, self.root, NOW, dry)

    def test_support_approved_counts_and_real_outcomes(self):
        self.assertEqual(self.run_write(snapshot()), "written")
        path = self.root / "Support Lessons/2026-12-01.md"
        text = path.read_text()
        self.assertIn("مشتری رفع را تأیید کرد: 1", text)
        self.assertIn("کارشناس بست؛ تأیید مشتری ندارد: 2", text)
        self.assertEqual(path.stat().st_mode & 0o777, 0o600)
        self.assertEqual(self.run_write(snapshot()), "unchanged")

    def test_dry_run_does_not_create_folder(self):
        self.assertEqual(self.run_write(snapshot(), dry=True), "validated")
        self.assertFalse(list(self.root.iterdir()))

    def test_reject_raw_or_unknown_fields(self):
        for row in (snapshot(body="no"), snapshot(topics={"unknown": 2}), snapshot(cases=True)):
            with self.assertRaises(ValueError):
                self.run_write(row)
        self.assertFalse(list(self.root.iterdir()))

    def test_reject_bad_outcome_total(self):
        with self.assertRaises(ValueError):
            self.run_write(snapshot(outcomes={"customer_confirmed_report": 1}))

    def test_reject_old_and_future_snapshots(self):
        for stamp in ("2026-11-28T21:20:00Z", "2026-12-01T22:00:00Z"):
            with self.assertRaises(ValueError):
                self.run_write(snapshot(as_of=stamp))

    def test_preserve_manual_support_page(self):
        self.run_write(snapshot())
        path = self.root / "Support Lessons/2026-12-01.md"
        path.write_text("manual edit\n")
        with self.assertRaises(ValueError):
            self.run_write(snapshot(as_of="2026-12-01T21:10:00Z"))
        self.assertEqual(path.read_text(), "manual edit\n")

    def test_update_only_forward_managed_support_page(self):
        self.run_write(snapshot())
        self.assertEqual(self.run_write(snapshot(as_of="2026-12-01T21:10:00Z")), "written")
        with self.assertRaises(ValueError):
            self.run_write(snapshot())

    def test_work_is_idempotent_and_immutable(self):
        self.assertEqual(self.run_write(receipt(), "work"), "written")
        self.assertEqual(self.run_write(receipt(), "work"), "unchanged")
        with self.assertRaises(ValueError):
            self.run_write(receipt(title="عنوان دیگر"), "work")

    def test_refuse_possible_secrets_identifiers_markup_or_paths(self):
        for value in ("test@example.com", "https://example.com", "secret value",
                      "192.0.2.1", "۱۲۳۴۵۶۷۸۹۰", "line\nnext", "<script>"):
            with self.assertRaises(ValueError):
                self.run_write(receipt(evidence=value), "work")
        with self.assertRaises(ValueError):
            self.run_write(receipt(slug="../elsewhere"), "work")
        self.assertFalse(list(self.root.iterdir()))

    def test_refuse_symlink_folder(self):
        target = self.root / "other"
        target.mkdir()
        (self.root / "Work Receipts").symlink_to(target)
        with self.assertRaises(ValueError):
            self.run_write(receipt(), "work")
        self.assertFalse(list(target.iterdir()))
