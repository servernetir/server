import datetime as dt
import importlib.util
import json
import unittest
from pathlib import Path

spec = importlib.util.spec_from_file_location("daily_recovery", Path(__file__).with_name("daily_recovery.py"))
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)


class RecoveryTests(unittest.TestCase):
    def test_retention_keeps_seven_distinct_days_and_ignores_manual_points(self):
        names = [f"sn_daily_202611{day:02}_000000" for day in range(10, 20)]
        names += ["sn_daily_20261119_120000", "manual", "sn_daily_bad"]
        deleted = module.retention(names)
        self.assertEqual(4, len(deleted))
        self.assertNotIn("manual", deleted)
        self.assertNotIn("sn_daily_20261119_120000", deleted)
        self.assertIn("sn_daily_20261119_000000", deleted)

    def fake(self, *, busy=False, migrated=True, low=False, failed=False, names=()):
        calls = []

        def command(*args):
            calls.append(args)
            if args[:2] == ("qm", "config"):
                if "--snapshot" in args:
                    return ("snapstate: prepare\n" if failed else "") + "description: " + module.MARKER
                return ("lock: migrate\n" if busy else "") + "scsi0: " + ("hdd" if migrated else "ssd") + ":disk,size=200G\n"
            if args[0] == "pvesh":
                return json.dumps({"active": 1, "avail": (1 if low else 800) * 1024**3})
            if args[0] == "cat":
                return "\n".join("[" + name + "]" for name in names)
            return ""

        return calls, command

    def test_new_completed_point_precedes_pruning_and_never_saves_ram(self):
        names = [f"sn_daily_202611{day:02}_000000" for day in range(10, 19)]
        calls, command = self.fake(names=names)
        module.execute(999, "hdd", 128, dt.datetime(2026, 11, 19, tzinfo=dt.timezone.utc), command)
        create = next(i for i, c in enumerate(calls) if c[:2] == ("qm", "snapshot"))
        delete = next(i for i, c in enumerate(calls) if c[:2] == ("qm", "delsnapshot"))
        self.assertLess(create, delete)
        self.assertIn("0", calls[create])

    def test_same_day_is_not_created_twice(self):
        calls, command = self.fake(names=["sn_daily_20261119_000000"])
        module.execute(999, "hdd", 128, dt.datetime(2026, 11, 19, tzinfo=dt.timezone.utc), command)
        self.assertFalse(any(c[:2] == ("qm", "snapshot") for c in calls))

    def test_locked_vm_wrong_storage_or_low_headroom_never_mutates(self):
        for kwargs in ({"busy": True}, {"migrated": False}, {"low": True}):
            calls, command = self.fake(**kwargs)
            with self.assertRaises(RuntimeError):
                module.execute(999, "hdd", 128, command=command)
            self.assertFalse(any(c[:2] in [("qm", "snapshot"), ("qm", "delsnapshot")] for c in calls))

    def test_incomplete_snapshot_never_prunes(self):
        calls, command = self.fake(failed=True, names=[f"sn_daily_202611{x:02}_000000" for x in range(1, 10)])
        with self.assertRaises(RuntimeError):
            module.execute(999, "hdd", 128, command=command)
        self.assertFalse(any(c[:2] == ("qm", "delsnapshot") for c in calls))


if __name__ == "__main__":
    unittest.main()
