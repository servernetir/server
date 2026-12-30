import datetime
import json
import subprocess
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

import nila_intake as nila


class NilaOffer(unittest.TestCase):
    def setUp(self):
        folder = tempfile.TemporaryDirectory()
        self.addCleanup(folder.cleanup)
        self.directory = Path(folder.name)
        self.data = {"checked_utc": datetime.datetime.now(datetime.timezone.utc).isoformat(),
                     "channels": {"instagram": {"state":"sampled", "posts_sampled":1, "comments_sampled":7,
                                                "username":"PRIVATE", "text":"PRIVATE"},
                                  "linkedin":{"state":"reauth_required"},
                                  "youtube":{"state":"sampled","held_for_review_sample":1,
                                             "replyable_with_zero_replies":3}}}

    @patch("subprocess.run")
    def test_daily_redacted_role_specific_dispatch(self, run):
        def answer(cmd, **kwargs):
            self.assertEqual(["dispatch","social"],cmd[-3:-1])
            text = kwargs["input"].decode()
            self.assertNotIn("PRIVATE",text)
            self.assertNotIn("لینکدین",text)
            self.assertIn("یوتیوب",text)
            self.assertIn("7 نظر",text)
            self.assertLess(len(text),800)
            return subprocess.CompletedProcess(cmd,0,json.dumps({"request_id":cmd[-1],"id":"a"*24}))
        run.side_effect = answer
        self.assertEqual("queued",nila.offer(self.data,self.directory))
        self.assertEqual("already_offered",nila.offer(self.data,self.directory))
        run.assert_called_once()

    @patch("subprocess.run")
    def test_unknown_remains_quarantined(self, run):
        run.side_effect = subprocess.TimeoutExpired("private",10)
        self.assertEqual("review_required",nila.offer(self.data,self.directory))
        self.assertEqual("review_required",nila.offer(self.data,self.directory))
        run.assert_called_once()

    @patch("subprocess.run")
    def test_no_action_and_old_observations(self, run):
        self.data["checked_utc"] = "2021-01-01T00:00:00+00:00"
        self.assertEqual("stale",nila.offer(self.data,self.directory))
        self.data["channels"]={"x":{"state":"sampled","posts_sampled":1,"comments_sampled":0}}
        self.assertEqual("no_action",nila.offer(self.data,self.directory))
        run.assert_not_called()

    @patch("subprocess.run")
    def test_invalid_count_is_rejected(self, run):
        self.data["channels"]["instagram"]["comments_sampled"]="FAKE"
        with self.assertRaises(ValueError):
            nila.offer(self.data,self.directory)
        run.assert_not_called()
