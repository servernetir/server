import hashlib
import json
import os
import pathlib
import shutil
import stat
import sys
import tempfile

OLD_REF = "5b69c756d59c3f6ec6f647c231b0ce003f75444c"
FIX_REF = "8643c99844ceb2e041d0084b7716515a0f5a747d"
OLD_MANIFEST = "a36194f33f674e2c91170a7b1fc46ee0cd0a4518adfb0c85121a0b6f1adf8d34"
OLD_LOCK = "c9b4158a96aa38b89e3fe48434b39e681b92f869bd01b6d7dfa4397e0892899b"
PACKAGE = "laravel/framework"
OLD_VERSION = "v13.43.0"
NEW_VERSION = "v13.44.1"
NEW_REFERENCE = "8a8c4a84852869e13190d89f9da873cd9a70f14c"


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def read(path):
    return json.loads(path.read_text(encoding="utf-8"))


def write(path, obj):
    path.write_text(json.dumps(obj, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")


def packages(lock):
    entries = lock["packages"]
    result = {p["name"]: p for p in entries}
    assert len(result) == len(entries), "duplicate package"
    return result


def make_candidate(old, fixed, work):
    assert sha(old / "composer.json") == OLD_MANIFEST, "live manifest preimage mismatch"
    assert sha(old / "composer.lock") == OLD_LOCK, "live lock preimage mismatch"
    old_lock, fixed_lock = read(old / "composer.lock"), read(fixed / "composer.lock")
    a, b = packages(old_lock), packages(fixed_lock)
    assert len(a) == 90 and len(b) == 97
    assert a[PACKAGE]["version"] == OLD_VERSION
    assert b[PACKAGE]["version"] == NEW_VERSION
    assert b[PACKAGE]["dist"]["reference"] == NEW_REFERENCE
    assert b[PACKAGE]["source"]["reference"] == NEW_REFERENCE
    assert "minishlink/web-push" not in a
    # Carry exactly the framework record from the independently tested lock.
    # Retain the old manifest, package graph, dev records and platform settings.
    candidate = dict(old_lock)
    candidate["packages"] = [b[PACKAGE] if p["name"] == PACKAGE else p for p in old_lock["packages"]]
    assert set(packages(candidate)) == set(a)
    assert [k for k in a if a[k] != packages(candidate)[k]] == [PACKAGE]
    assert all(candidate[k] == old_lock[k] for k in old_lock if k != "packages")
    for folder in ("before", "after"):
        dst = work / folder
        dst.mkdir(parents=True, exist_ok=False)
        shutil.copyfile(old / "composer.json", dst / "composer.json")
        if folder == "before":
            shutil.copyfile(old / "composer.lock", dst / "composer.lock")
        else:
            write(dst / "composer.lock", candidate)
    print("Validated exact live lock and isolated single-package candidate (90 packages)")


def inventory(root):
    result = {}
    for folder, dirs, files in os.walk(root / "vendor", followlinks=False):
        for name in dirs + files:
            p = pathlib.Path(folder) / name
            mode = p.lstat().st_mode
            assert stat.S_ISDIR(mode) or stat.S_ISREG(mode), f"nonregular entry: {p.relative_to(root)}"
            if stat.S_ISREG(mode):
                result[p.relative_to(root).as_posix()] = sha(p)
    for name in ("composer.json", "composer.lock"):
        result[name] = sha(root / name)
    return result


def verify_installed(root):
    actual = read(root / "vendor/composer/installed.json")["packages"]
    expected = packages(read(root / "composer.lock"))
    assert len(actual) == len(expected) == 90
    assert {p["name"]: (p["version"], p.get("source", {}).get("reference")) for p in actual} == {
        name: (p["version"], p.get("source", {}).get("reference")) for name, p in expected.items()
    }, "installed package identity mismatch"


def rehearsal(before, after, changes):
    # This fixture has no host paths, credentials, or deployment entrypoint.
    # A conflict check covers the entire synthetic delta before any fixture write.
    with tempfile.TemporaryDirectory(prefix="framework-delta-fixture-") as work:
        root = pathlib.Path(work)
        def current(path):
            p = root / path
            return sha(p) if p.is_file() else None
        def put(path, source, expected):
            p = root / path
            if expected is None:
                p.unlink(missing_ok=True)
            else:
                p.parent.mkdir(parents=True, exist_ok=True)
                shutil.copyfile(source / path, p)
        def guarded_transition(source, pre, post):
            if any(current(row["path"]) != row[pre] for row in changes):
                return False
            for row in changes:
                put(row["path"], source, row[post])
            assert all(current(row["path"]) == row[post] for row in changes)
            return True
        for row in changes:
            put(row["path"], before, row["before_sha256"])
        sentinel = root / "unrelated-synthetic-state"
        sentinel.write_text("unchanged")
        assert guarded_transition(after, "before_sha256", "after_sha256")
        changed = next(row for row in changes if row["after_sha256"] is not None)
        target = root / changed["path"]
        target.write_bytes(b"synthetic subsequent edit")
        prior = {row["path"]: current(row["path"]) for row in changes}
        assert not guarded_transition(before, "after_sha256", "before_sha256")
        assert prior == {row["path"]: current(row["path"]) for row in changes}
        put(changed["path"], after, changed["after_sha256"])
        assert guarded_transition(before, "after_sha256", "before_sha256")
        assert sentinel.read_text() == "unchanged"
        # Deliberately wrong preimage must also stop the forward fixture.
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_bytes(b"synthetic preimage conflict")
        prior = {row["path"]: current(row["path"]) for row in changes}
        assert not guarded_transition(after, "before_sha256", "after_sha256")
        assert prior == {row["path"]: current(row["path"]) for row in changes}
    print("Fixture forward, exact rollback, forward conflict and rollback conflict passed")


def delta(before, after, out):
    verify_installed(before)
    verify_installed(after)
    a, b = inventory(before), inventory(after)
    assert a["composer.json"] == b["composer.json"] == OLD_MANIFEST
    assert a["composer.lock"] == OLD_LOCK
    framework = {k: v for k, v in a.items() if k.startswith("vendor/laravel/framework/")}
    preimage_digest = hashlib.sha256(json.dumps(framework, sort_keys=True, separators=(",", ":")).encode()).hexdigest()
    assert len(framework) == 1953 and preimage_digest == "0efcb66bb5764f5e2aec917792933ecfd518a67e6d7e8f29142a143c56999483", "framework tree differs from observed production preimage"
    print("All 1953 framework file hashes match the observed production tree digest")
    changes = []
    out.mkdir(parents=True, exist_ok=False)
    for path in sorted(a.keys() | b.keys()):
        if a.get(path) == b.get(path):
            continue
        assert path == "composer.lock" or path == "vendor/autoload.php" or path.startswith(
            ("vendor/laravel/framework/", "vendor/composer/")
        ), f"unrelated package changed: {path}"
        changes.append({"path": path, "before_sha256": a.get(path), "after_sha256": b.get(path)})
        if path in b:
            dst = out / "payload" / path
            dst.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(after / path, dst)
            assert sha(dst) == b[path]
    assert any(r["path"].startswith("vendor/laravel/framework/") for r in changes)
    assert any(r["path"] == "composer.lock" for r in changes)
    rehearsal(before, after, changes)
    write(out / "delta.json", {
        "schema": 1, "production_install_authorized": False,
        "scope": "isolated build candidate; not an enrolled release",
        "old_ref": OLD_REF, "fixed_ref": FIX_REF, "package": PACKAGE,
        "before": OLD_VERSION, "after": NEW_VERSION,
        "before_lock_sha256": a["composer.lock"], "after_lock_sha256": b["composer.lock"],
        "run_id": os.environ.get("GITHUB_RUN_ID"), "changes": changes,
        "observed_framework_preimage_sha256": preimage_digest,
        "fixture_rollback_rehearsed": True,
        "preimage_note": "Build-derived hashes must be reconciled with fresh live files. Missing/new/deleted paths require explicit guards.",
    })
    write(out / "before-inventory.json", a)
    write(out / "after-inventory.json", b)
    print(f"Verified bounded delta: {len(changes)} files; candidate payload excludes unrelated vendor packages")


if __name__ == "__main__":
    action, *args = sys.argv[1:]
    paths = [pathlib.Path(x) for x in args]
    if action == "prepare":
        make_candidate(*paths)
    elif action == "delta":
        delta(*paths)
    else:
        raise SystemExit("unknown action")
