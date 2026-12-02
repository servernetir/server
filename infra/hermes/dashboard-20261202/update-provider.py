#!/usr/bin/env python3
"""One-file, preimage-guarded update on the existing VM127 dashboard only."""
import fcntl
import hashlib
import json
import os
from pathlib import Path
import pwd
import re
import subprocess
import sys

UPSTREAM = "d923a5eb487a17c0a68801bba9ef0f56c81040a8"
BEFORE = "bdc639fd6d3430a6095be8c10a66e1e5c990bae78702b0bf685c060af229dc11"
TARGET = Path("/home/hermes/.hermes/plugins/servernet_dashboard/__init__.py")
UNIT = "servernet-hermes-dashboard.service"
GATEWAYS = ("servernet-hermes.service", "servernet-hermes-owner.service", "servernet-hermes-ops.service")
FILES = {"servernet_dashboard/__init__.py", "test_provider.py", "update-provider.py"}


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def run(args):
    return subprocess.run(args, check=True, capture_output=True, text=True, timeout=15).stdout.strip()


def pids():
    return {unit: run(["systemctl", "show", "-p", "MainPID", "--value", unit]) for unit in GATEWAYS}


def main():
    os.umask(0o077)
    bundle = Path(__file__).resolve().parent
    manifest = json.loads((bundle / "update-manifest.json").read_text())
    if os.geteuid() != 0 or sys.argv[1:] not in (["apply"], ["rollback"]):
        raise RuntimeError("Root and an explicit apply/rollback action required")
    if (manifest["upstream"] != UPSTREAM or manifest["before"] != BEFORE
            or set(manifest["files"]) != FILES
            or not re.fullmatch(r"[a-f0-9]{40}", manifest["commit"])):
        raise RuntimeError("Unexpected provider update scope")
    for rel, expected in manifest["files"].items():
        path = bundle / rel
        if path.resolve() != path or not path.is_file() or sha(path) != expected:
            raise RuntimeError("Bundle hash mismatch")
    installed = run(["runuser", "-u", "hermes", "--", "git", "-C",
                     "/home/hermes/.hermes/hermes-agent", "rev-parse", "HEAD"])
    if installed != UPSTREAM or TARGET.resolve() != TARGET or not TARGET.is_file():
        raise RuntimeError("Installed Hermes or provider path changed")
    with open("/run/lock/servernet-araz-dashboard.lock", "a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        receipt = bundle / "update-receipt.json"
        backup = bundle / "provider-before.py"
        after = manifest["files"]["servernet_dashboard/__init__.py"]
        before_pids = pids()
        if sys.argv[1] == "apply":
            if receipt.exists() or backup.exists() or sha(TARGET) != BEFORE:
                raise RuntimeError("Preimage mismatch or prior attempt; reconcile first")
            payload = (bundle / "servernet_dashboard/__init__.py").read_bytes()
            compile(payload, str(TARGET), "exec")
            with backup.open("xb") as output:
                output.write(TARGET.read_bytes())
            if sha(backup) != BEFORE:
                raise RuntimeError("Backup verification failed")
            state = {"status": "installing", "commit": manifest["commit"],
                     "before": BEFORE, "after": after, "gateway_pids_before": before_pids}
            receipt.write_text(json.dumps(state))
            expected, result_status = BEFORE, "installed_pending_browser_acceptance"
        else:
            state = json.loads(receipt.read_text())
            if (state["commit"] != manifest["commit"] or state["after"] != after
                    or sha(backup) != BEFORE or sha(TARGET) != after):
                raise RuntimeError("Rollback preimage mismatch; reconcile first")
            payload = backup.read_bytes()
            expected, result_status = after, "rolled_back"
        temporary = TARGET.with_name(".servernet-dashboard-provider-update.new")
        account = pwd.getpwnam("hermes")
        with temporary.open("xb") as output:
            output.write(payload)
            output.flush()
            os.fsync(output.fileno())
        temporary.chmod(0o644)
        os.chown(temporary, account.pw_uid, account.pw_gid)
        if sha(TARGET) != expected:
            raise RuntimeError("Concurrent provider modification; no overwrite")
        os.replace(temporary, TARGET)
        # A recorded installing state is deliberately not auto-replayed on failure.
        run(["systemctl", "restart", UNIT])
        state.update(status=result_status, installed_sha256=sha(TARGET),
                     gateway_pids_after=pids())
        if state["gateway_pids_after"] != before_pids:
            state["status"] = "installed_inspect_gateway_change"
        receipt.write_text(json.dumps(state))
        print(json.dumps(state))


if __name__ == "__main__":
    main()
