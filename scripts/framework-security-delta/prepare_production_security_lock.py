"""Offline-only production lock candidate. No host paths or installation authorization."""
import hashlib
import json
from pathlib import Path
import shutil
import sys
import unittest

OLD_MANIFEST = "a36194f33f674e2c91170a7b1fc46ee0cd0a4518adfb0c85121a0b6f1adf8d34"
OLD_LOCK = "c9b4158a96aa38b89e3fe48434b39e681b92f869bd01b6d7dfa4397e0892899b"
REVIEWED_LOCK = "7f1d9e84cb119765766023a5be593583d741c453257e27d1fb25a81d152c9156"
UPDATES = {"laravel/framework": ("v13.43.0", "v13.44.1"), "nesbot/carbon": ("3.13.1", "3.15.2")}
ADDITIONS = {"symfony/polyfill-time": "v1.42.0"}


def require(ok, message):
    if not ok:
        raise ValueError(message)


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def index(lock):
    entries = lock["packages"]
    by_name = {p["name"]: p for p in entries}
    require(len(entries) == len(by_name), "duplicate package")
    return by_name


def candidate(old, reviewed):
    a, b = index(old), index(reviewed)
    require(len(a) == 90, "unexpected production package count")
    for name, (before, after) in UPDATES.items():
        require(a.get(name, {}).get("version") == before, "wrong old version: " + name)
        require(b.get(name, {}).get("version") == after, "wrong reviewed version: " + name)
    for name, version in ADDITIONS.items():
        require(name not in a, "addition already exists: " + name)
        require(b.get(name, {}).get("version") == version, "wrong new version: " + name)
    out = dict(old)
    rows = dict(a)
    for name in UPDATES.keys() | ADDITIONS.keys():
        rows[name] = b[name]
    out["packages"] = [rows[name] for name in sorted(rows)]
    c = index(out)
    require(set(c) - set(a) == set(ADDITIONS) and not set(a) - set(c), "package set drift")
    require({n for n in a if a[n] != c[n]} == set(UPDATES), "unrelated package drift")
    require(all(out[k] == old[k] for k in old if k != "packages"), "lock metadata drift")
    return out


def prepare(old, reviewed, output):
    require(sha(old / "composer.json") == OLD_MANIFEST, "manifest preimage mismatch")
    require(sha(old / "composer.lock") == OLD_LOCK, "lock preimage mismatch")
    require(sha(reviewed / "composer.lock") == REVIEWED_LOCK, "reviewed lock hash mismatch")
    result = candidate(json.loads((old / "composer.lock").read_text()),
                       json.loads((reviewed / "composer.lock").read_text()))
    for variant in ("before", "after"):
        dst = output / variant
        dst.mkdir(parents=True, exist_ok=False)
        shutil.copyfile(old / "composer.json", dst / "composer.json")
        if variant == "before":
            shutil.copyfile(old / "composer.lock", dst / "composer.lock")
        else:
            (dst / "composer.lock").write_text(json.dumps(result, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print("Candidate 91 packages; lock SHA256=" + sha(output / "after" / "composer.lock"))


# Fresh read-only live observation, 2026-12-10; aggregate digests only.
# These pins are NOT locked transaction preimages or installation authorization.
OBSERVED_TREES = {
    "vendor/laravel/framework/": (1953, "0efcb66bb5764f5e2aec917792933ecfd518a67e6d7e8f29142a143c56999483"),
    "vendor/nesbot/carbon/": (928, "654f4d55d37db734f74f689d7cf2b0063ff29530c31274b6ecf0d8a42252e67c"),
    "vendor/symfony/polyfill-time/": (0, None),
    "vendor/composer/": (12, "e0054735e843113c5adb96aed22173c09670250486e455d03d2069bad3d43e5f"),
}
OBSERVED_AUTOLOAD = "f7bdb06b0380cec2cb5b051b15c31f60beb4768d325a4a81fc509a8ac63f4439"


def tree_summary(entries, prefix):
    subset = {p: v for p, v in entries.items() if p.startswith(prefix)}
    digest = hashlib.sha256(json.dumps(subset, sort_keys=True, separators=(",", ":")).encode()).hexdigest() if subset else None
    return len(subset), digest


def reconcile_observation(entries, observed=OBSERVED_TREES, autoload=OBSERVED_AUTOLOAD):
    result = {prefix: tree_summary(entries, prefix) == expected
              for prefix, expected in observed.items()}
    result["vendor/autoload.php"] = entries.get("vendor/autoload.php") == autoload
    # Code package mismatch invalidates the isolated baseline. Generated
    # metadata mismatch instead requires live-aware reconciliation, not copying.
    require(all(result[p] for p in observed if p != "vendor/composer/"),
            "observed package tree differs from isolated baseline")
    return result


def verify_installed(root):
    lock = index(json.loads((root / "composer.lock").read_text()))
    installed = index(json.loads((root / "vendor/composer/installed.json").read_text()))
    def identity(p):
        return (p["version"], p.get("source", {}).get("reference"), p.get("dist", {}).get("reference"))
    require({n: identity(p) for n, p in lock.items()} ==
            {n: identity(p) for n, p in installed.items()}, "installed identity mismatch")


def delta(before, after):
    from build import inventory, rehearsal
    verify_installed(before)
    verify_installed(after)
    a, b = inventory(before), inventory(after)
    observation = reconcile_observation(a)
    print(json.dumps({"read_only_preimage_comparison": observation,
                      "locked_preimages_verified": False,
                      "production_install_authorized": False}, sort_keys=True))
    changes = []
    counts = {}
    prefixes = ("vendor/laravel/framework/", "vendor/nesbot/carbon/", "vendor/symfony/polyfill-time/", "vendor/composer/")
    for path in sorted(a.keys() | b.keys()):
        if a.get(path) == b.get(path):
            continue
        category = next((p for p in prefixes if path.startswith(p)), path)
        require(category in prefixes or path in ("composer.lock", "vendor/autoload.php"), "unrelated file delta: " + path)
        counts[category] = counts.get(category, 0) + 1
        changes.append({"path": path, "before_sha256": a.get(path), "after_sha256": b.get(path)})
    require(all(p in counts for p in prefixes), "incomplete candidate scope")
    rehearsal(before, after, changes)
    print(json.dumps({"files": len(changes), "groups": counts,
                      "added": sum(r["before_sha256"] is None for r in changes),
                      "removed": sum(r["after_sha256"] is None for r in changes),
                      "production_install_authorized": False}, sort_keys=True))


class ScopeTests(unittest.TestCase):
    def setUp(self):
        self.old = {"packages": [{"name": n, "version": v[0]} for n,v in UPDATES.items()] +
                    [{"name": "fixture/p" + str(i), "version": "1"} for i in range(88)],
                    "packages-dev": [{"name": "fixture/dev", "version": "1"}], "content-hash": "fixture"}
        self.reviewed = {"packages": [{"name": n, "version": v[1]} for n,v in UPDATES.items()] +
                         [{"name": n, "version": v} for n,v in ADDITIONS.items()] +
                         [{"name": "fixture/p1", "version": "2"}, {"name": "unrelated/new", "version": "1"}]}
    def test_observation_exact_and_metadata_drift(self):
        entries = {"vendor/laravel/framework/a": "a", "vendor/nesbot/carbon/a": "b",
                   "vendor/composer/map": "c", "vendor/autoload.php": "d"}
        observed = {p: tree_summary(entries, p) for p in OBSERVED_TREES}
        self.assertTrue(all(reconcile_observation(entries, observed, "d").values()))
        entries["vendor/composer/map"] = "changed"
        entries["vendor/autoload.php"] = "changed"
        result = reconcile_observation(entries, observed, "d")
        self.assertFalse(result["vendor/composer/"])
        self.assertFalse(result["vendor/autoload.php"])
        self.assertTrue(result["vendor/nesbot/carbon/"])

    def test_observation_package_drift_and_unexpected_addition(self):
        entries = {"vendor/laravel/framework/a": "a", "vendor/nesbot/carbon/a": "b"}
        observed = {p: tree_summary(entries, p) for p in OBSERVED_TREES}
        for path in ("vendor/nesbot/carbon/a", "vendor/symfony/polyfill-time/bootstrap.php"):
            changed = dict(entries, **{path: "unexpected"})
            with self.assertRaises(ValueError):
                reconcile_observation(changed, observed, "d")

    def test_exact_scope(self):
        out = candidate(self.old, self.reviewed)
        self.assertEqual(len(index(out)), 91)
        self.assertEqual(index(out)["fixture/p1"]["version"], "1")
        self.assertNotIn("unrelated/new", index(out))
        self.assertEqual(out["packages-dev"], self.old["packages-dev"])
        self.assertEqual(out["content-hash"], self.old["content-hash"])
    def test_duplicate(self):
        self.reviewed["packages"].append(self.reviewed["packages"][0])
        with self.assertRaises(ValueError):
            candidate(self.old, self.reviewed)
    def test_wrong_version(self):
        self.reviewed["packages"][0]["version"] = "unexpected"
        with self.assertRaises(ValueError):
            candidate(self.old, self.reviewed)
    def test_missing_addition(self):
        self.reviewed["packages"] = [p for p in self.reviewed["packages"] if p["name"] not in ADDITIONS]
        with self.assertRaises(ValueError):
            candidate(self.old, self.reviewed)
    def test_wrong_count(self):
        self.old["packages"].pop()
        with self.assertRaises(ValueError):
            candidate(self.old, self.reviewed)
    def test_existing_addition(self):
        self.old["packages"][-1] = {"name": "symfony/polyfill-time", "version": "old"}
        with self.assertRaises(ValueError):
            candidate(self.old, self.reviewed)


if __name__ == "__main__":
    action, *args = sys.argv[1:]
    if action == "test":
        unittest.main(argv=[sys.argv[0]], verbosity=2)
    elif action == "prepare":
        prepare(*map(Path, args))
    elif action == "delta":
        delta(*map(Path, args))
    else:
        raise SystemExit("unknown action")
