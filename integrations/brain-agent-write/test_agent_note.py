import base64
import json
from pathlib import Path
import subprocess
import tempfile
import unittest

import agent_note as a

NOW = 1770000000


def payload(**updates):
    return {"schema": 1, "operation": "put", "timestamp": NOW, "slug": "safe-note",
            "expected_revision": None, "title": "عنوان نمونه", "summary": "خلاصهٔ بررسی",
            "evidence": "شاهد آزمون", "next_step": "پیگیری نتیجه"} | updates


class AgentNotesTest(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root = Path(temp.name).resolve()
        for actor in a.ACTORS:
            (self.root / actor).mkdir(mode=0o750)

    def put(self, user="araz", **updates):
        return a.apply(self.root, user, a.validate(payload(**updates), NOW))

    def test_create_update_read_revision_and_reject_replay(self):
        made = self.put()
        self.assertEqual(made["status"], "created")
        got = a.apply(self.root, "araz", a.validate({"schema": 1, "operation": "get",
                            "slug": "safe-note", "timestamp": NOW}, NOW))
        self.assertEqual(got["revision"], made["revision"])
        changed = self.put(expected_revision=made["revision"], summary="نتیجهٔ جدید")
        self.assertEqual(changed["status"], "updated")
        self.assertNotEqual(changed["revision"], made["revision"])
        with self.assertRaises(a.Reject) as conflict:
            self.put(expected_revision=made["revision"], summary="نسخهٔ قدیمی")
        self.assertEqual(conflict.exception.status, 409)
        self.assertIn("نتیجهٔ جدید", (self.root / "araz/safe-note.md").read_text())

    def test_isolate_owner_namespace(self):
        first = self.put()
        with self.assertRaises(a.Reject):
            self.put("hermes", expected_revision=first["revision"])
        other = self.put("hermes")
        self.assertNotEqual(other["revision"], first["revision"])

    def test_preserve_manual_pages_and_symlinks(self):
        p = self.root / "araz/safe-note.md"
        p.write_text("manual", encoding="utf-8")
        p.chmod(0o600)
        with self.assertRaises(a.Reject):
            self.put()
        self.assertEqual(p.read_text(), "manual")
        p.unlink()
        p.symlink_to(self.root / "unrelated.md")
        with self.assertRaises(a.Reject):
            self.put()

    def test_reject_other_destinations_and_expired_messages(self):
        for change in ({"slug": "../araz"}, {"slug": "x:y"}, {"timestamp": NOW-121},
                       {"operation": "delete"}, {"target": "other"}, {"schema": True}):
            with self.assertRaises(a.Reject):
                self.put(**change)

    def test_sensitive_data_and_script_rejected(self):
        for item in ("https://example.com", "192.0.2.1", "test@example.com", "123456789",
                     "opening bearer value", "before\nscript", "<script>", "[[include]]"):
            with self.assertRaises(a.Reject):
                self.put(evidence=item)

    def test_signed_actor_is_not_interchangeable(self):
        k = self.root / "signing-key"
        subprocess.run(["/usr/bin/ssh-keygen", "-q", "-t", "ed25519", "-N", "", "-f", str(k)],
                       capture_output=True, check=True, timeout=6)
        pub = (self.root / "signing-key.pub").read_text().split()[:2]
        signers = self.root / "allowed_signers"
        signers.write_text("araz " + " ".join(pub) + "\n")
        raw = a.encode_json(payload())
        sig = subprocess.run(["/usr/bin/ssh-keygen", "-Y", "sign", "-f", str(k), "-n", a.NAMESPACE],
                             input=raw, capture_output=True, check=True, timeout=6).stdout
        def b64(b):
            return base64.b64encode(b).decode()
        envelope = {"principal": "araz", "message": b64(raw), "signature": b64(sig)}
        self.assertEqual(a.authenticate(envelope, signers, NOW)[0], "araz")
        with self.assertRaises(a.Reject) as err:
            a.authenticate(envelope | {"principal": "hermes"}, signers, NOW)
        self.assertEqual(err.exception.status, 401)
        with self.assertRaises(a.Reject):
            a.authenticate(envelope | {"message": b64(a.encode_json(payload(title="تغییر")))}, signers, NOW)
