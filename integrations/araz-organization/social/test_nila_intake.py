"""Offline contract tests. Replace the HTTP transport in every test."""
import contextlib
import io
import json
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch
from urllib.parse import parse_qs, urlsplit

import nila_intake as nila


class Reply:
    def __init__(self, value, status=200):
        self.body = value if isinstance(value, bytes) else json.dumps(value).encode()
        self.status = status

    def read(self, n):
        return self.body[:n]


def linked(**accounts):
    return Reply({"success": True, "profile": {"username": "demo-brand",
                  "social_accounts": accounts, "display_name": "PRIVATE_LABEL"}})


def ok(**fields):
    return Reply({"success": True, **fields})


class IntakeTest(unittest.TestCase):
    def setUp(self):
        mocked = patch.object(nila.http.client, "HTTPSConnection")
        self.addCleanup(mocked.stop)
        self.transport = mocked.start()
        self.http = self.transport.return_value
        self.cfg = {"profile": "demo-brand", "api_key": "fixture-only-key", "channels": ["instagram"]}

    def run_sample(self, *replies):
        self.http.getresponse.side_effect = replies
        result = nila.collect(self.cfg)
        self.assertEqual(self.http.close.call_count, len(replies))
        for connection in self.transport.call_args_list:
            self.assertEqual(connection.args[0], "api.upload-post.com")
        for call in self.http.request.call_args_list:
            self.assertEqual(call.args[0], "GET")
            self.assertTrue(call.args[1].startswith("/api/uploadposts/"))
            self.assertNotIn("fixture-only-key", call.args[1])
            self.assertEqual(call.kwargs["headers"]["Authorization"], "Apikey fixture-only-key")
        serialized = json.dumps(result)
        for word in ("PRIVATE", "fixture-only-key", "demo-brand", "17890455123456789", "QVFI"):
            self.assertNotIn(word, serialized)
        return result

    def test_selected_accounts_only_and_no_content_is_exported(self):
        self.cfg["channels"] += ["youtube"]
        out = self.run_sample(
            linked(instagram={"username": "PRIVATE_ID"}, youtube={"handle": "PRIVATE_USER"},
                   facebook={"username": "PRIVATE_OTHER"}),
            ok(media=[{"id": "17890455123456789", "caption": "PRIVATE_CAPTION"},
                      {"id": "17890455123456789"}], pagination={"has_more": True}),
            ok(comments=[{"text": "PRIVATE_TEXT", "user": {"username": "PRIVATE_NAME"}, "id": "PRIVATE_ID"}],
               pagination={"has_next": True, "next_cursor": "QVFI"}),
            ok(items=[{"id": "PRIVATE_ID", "snippet": {"canReply": True, "totalReplyCount": 0}},
                      {"snippet": {"canReply": False, "totalReplyCount": 0}}, {"snippet": {}}]),
            ok(items=[{"snippet": {"topLevelComment": {"textDisplay": "PRIVATE_TEXT"}}}], next_page_token="QVFI"))
        self.assertEqual(out["state"], "sampled")
        self.assertEqual(out["channels_sampled"], 2)
        self.assertEqual(out["channels"]["instagram"], {
            "state": "sampled", "posts_sampled": 1, "posts_with_comments": 1,
            "comments_sampled": 1, "more_indicated": True})
        yt = out["channels"]["youtube"]
        self.assertEqual((yt["reply_status_known"], yt["replyable_with_zero_replies"],
                          yt["held_for_review_sample"]), (2, 1, 1))
        paths = [urlsplit(c.args[1]) for c in self.http.request.call_args_list]
        self.assertEqual([u.path for u in paths], ["/api/uploadposts/" + p for p in
            ["users/demo-brand", "media", "comments", "youtube/comments", "youtube/comments"]])
        self.assertEqual(parse_qs(paths[2].query)["post_id"], ["17890455123456789"])
        self.assertEqual(parse_qs(paths[4].query)["moderation_status"], ["heldForReview"])
        self.assertEqual(parse_qs(paths[4].query)["scope"], ["channel"])

    def test_skips_disconnected_unconfirmed_and_unsupported_accounts(self):
        self.cfg["channels"] = ["instagram", "facebook", "tiktok", "threads"]
        out = self.run_sample(linked(instagram=None, facebook={"reauth_required": True},
                                    tiktok={"capabilities": ["location"]}))
        self.assertEqual(out["channels_needing_review"], 4)
        self.assertEqual([c["state"] for c in out["channels"].values()],
            ["not_linked", "reauth_required", "comments_capability_missing", "not_reported"])

    def test_linkedin_targets_one_page_and_encodes_urn(self):
        self.cfg.update(channels=["linkedin"], linkedin_page="501")
        out = self.run_sample(linked(linkedin={"username": "PRIVATE_USER"}),
                              ok(media=[{"id": "urn:li:ugcPost:923456"}]), ok(comments=[]))
        self.assertEqual(out["channels"]["linkedin"]["comments_sampled"], 0)
        self.assertIn("page_urn=501", self.http.request.call_args_list[1].args[1])
        self.assertIn("post_id=urn%3Ali%3AugcPost%3A923456", self.http.request.call_args_list[2].args[1])

    def test_no_false_zero_when_older_snapshot_or_throttle(self):
        self.cfg["channels"] = ["x", "facebook", "bluesky"]
        out = self.run_sample(linked(x={"username":"1"}, facebook={"username":"2"}, bluesky={"username":"3"}),
                              ok(media=[{"id":"777"}]), ok(comments=[], from_snapshot=True),
                              Reply({"error":"PRIVATE_PROVIDER"}, 429))
        self.assertEqual(out["channels"], {"x":{"state":"snapshot"}, "facebook":{"state":"rate_limited"},
                                           "bluesky":{"state":"skipped"}})
        self.assertEqual(out["state"], "partial")

    def test_does_not_follow_redirects_or_return_raw_errors(self):
        self.http.getresponse.side_effect = [Reply(b"PRIVATE", 302), Reply(b"PRIVATE"),
            Reply(b"X"*(nila.MAX_BODY+1)), ok(profile={"username":"PRIVATE", "social_accounts":{}}),
            TimeoutError("PRIVATE"), Reply(b"PRIVATE", 401)]
        for reason in ("http_error","read_failed","oversize","profile_mismatch","read_failed","unauthorized"):
            with self.assertRaises(nila.Unavailable) as error:
                nila.collect(self.cfg)
            self.assertEqual(str(error.exception), reason)
        self.assertEqual(self.http.request.call_count, 6)

    def test_invalid_or_partial_payload_is_unknown(self):
        self.cfg["channels"] = ["threads", "instagram", "youtube"]
        out = self.run_sample(linked(threads={"username":"1"}, instagram={"username":"2"}, youtube={"username":"3"}),
            ok(media=[{}]), ok(media=[{"id":"12"}]), ok(comments={"error": "PRIVATE"}),
            ok(items=[{"snippet":{}}]), Reply({"error":"PRIVATE"},403))
        self.assertEqual(out["channels"], {"threads":{"state":"bad_response"},
            "instagram":{"state":"bad_response"}, "youtube":{"state":"denied"}})

    def test_only_owner_controlled_file_and_valid_settings(self):
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory).resolve()/"settings.json"
            path.write_text(json.dumps(self.cfg))
            path.chmod(0o600)
            self.assertEqual(nila.settings(path),self.cfg)
            path.chmod(0o640)
            with self.assertRaises(ValueError):
                nila.settings(path)
            path.chmod(0o400)
            link = path.with_suffix(".link")
            link.symlink_to(path)
            with self.assertRaises(ValueError):
                nila.settings(link)
            path.chmod(0o600)
            for changed in ({"channels":["linkedin"]}, {"channels":["untrusted"]},
                            {"profile":"../outside"}, {"api_key":"bad\nheader"}, {"host":"invalid"}):
                path.write_text(json.dumps({**self.cfg, **changed}))
                with self.assertRaises((ValueError, KeyError)):
                    nila.settings(path)
        self.transport.assert_not_called()

    def test_cli_prints_only_sanitized_failure_state(self):
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory).resolve()/"settings.json"
            path.write_text(json.dumps(self.cfg))
            path.chmod(0o600)
            self.http.getresponse.return_value=Reply({"error":"PRIVATE_EMAIL"},403)
            stdout=io.StringIO()
            with patch("sys.argv",["nila_intake.py","--settings",str(path)]), contextlib.redirect_stdout(stdout):
                self.assertEqual(nila.main(),1)
            self.assertEqual(json.loads(stdout.getvalue()),{"state":"unavailable","reason":"denied"})


if __name__ == "__main__":
    unittest.main()
