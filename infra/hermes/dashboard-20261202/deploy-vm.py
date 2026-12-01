#!/usr/bin/env python3
"""Pinned, additive installation on VM127. Does not restart Araz's gateway."""
import fcntl
import hashlib
import json
import os
from pathlib import Path
import pwd
import re
import shutil
import subprocess
import sys
import time
import urllib.request

import yaml

UPSTREAM = "d923a5eb487a17c0a68801bba9ef0f56c81040a8"
ROOT = Path("/home/hermes/.hermes/hermes-agent")
CONFIG = Path("/home/hermes/.hermes/config.yaml")
DESTINATIONS = {
    "servernet_dashboard/__init__.py": "/home/hermes/.hermes/plugins/servernet_dashboard/__init__.py",
    "servernet_dashboard/plugin.yaml": "/home/hermes/.hermes/plugins/servernet_dashboard/plugin.yaml",
    "servernet-hermes-dashboard.service": "/etc/systemd/system/servernet-hermes-dashboard.service",
}
UNIT = "servernet-hermes-dashboard.service"


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def run(args, **kw):
    return subprocess.run(args, check=True, capture_output=True, text=True, **kw)


def main():
    os.umask(0o077)
    bundle = Path(__file__).resolve().parent
    manifest = json.loads((bundle / "manifest.json").read_text())
    if os.geteuid() != 0 or manifest["upstream"] != UPSTREAM:
        raise RuntimeError("Wrong installer identity or upstream")
    expected_files = set(DESTINATIONS) | {"deploy-vm.py", "test_provider.py", "provision-oauth.php",
                                         "nginx-http.conf", "nginx-https.conf", "README.md",
                                         "servernet-araz-cert-renew.service", "servernet-araz-cert-renew.timer"}
    if set(manifest["files"]) != expected_files or not re.fullmatch(r"[a-f0-9]{40}", manifest["commit"]):
        raise RuntimeError("Unexpected release manifest scope")
    # Validate the complete bundle before touching any runtime path.
    for rel, expected in manifest["files"].items():
        if not (bundle / rel).is_file() or sha(bundle / rel) != expected:
            raise RuntimeError("Bundle hash mismatch: " + rel)
    observed = run(["runuser", "-u", "hermes", "--", "git", "-C", str(ROOT), "rev-parse", "HEAD"]).stdout.strip()
    if observed != UPSTREAM:
        raise RuntimeError("Installed Hermes changed; review compatibility first")
    lock = open("/run/lock/servernet-araz-dashboard.lock", "a")
    fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
    receipt = bundle / "receipt.json"
    if receipt.exists():
        raise RuntimeError("Attempt already recorded; reconcile its receipt")
    for dest in DESTINATIONS.values():
        if Path(dest).resolve() != Path(dest) or Path(dest).exists() or Path(dest).is_symlink():
            raise RuntimeError("Unexpected existing destination: " + dest)
    envpath = Path("/etc/servernet/hermes-dashboard.env")
    if envpath.exists() or envpath.is_symlink():
        raise RuntimeError("Unexpected existing dashboard environment")
    if sha(CONFIG) != manifest["config_preimage"]:
        raise RuntimeError("Araz config changed; rebuild the plan")
    raw_config = yaml.safe_load(CONFIG.read_text())
    dashboard = raw_config.get("dashboard") or {}
    proxies = dashboard.get("trusted_proxies") or []
    if not isinstance(proxies, list) or not all(isinstance(p, str) for p in proxies):
        raise RuntimeError("Review the existing dashboard proxy configuration")
    if "10.10.10.7" not in proxies:
        proxies = [*proxies, "10.10.10.7"]
    oauth = json.loads((bundle / "oauth-public.json").read_text())
    if not oauth["owner_id"].isdecimal() or not all(c.isalnum() or c in "-_" for c in oauth["client_id"]):
        raise RuntimeError("Unexpected public OAuth identifiers")
    backup = bundle / "backup"
    backup.mkdir(mode=0o700)
    shutil.copy2(CONFIG, backup / "config.yaml")
    state = {"status": "installing", "commit": manifest["commit"], "upstream": UPSTREAM,
             "config_before": sha(CONFIG), "gateway_restarted": False}
    receipt.write_text(json.dumps(state))
    account = pwd.getpwnam("hermes")
    for rel, dest in DESTINATIONS.items():
        target = Path(dest)
        target.parent.mkdir(parents=True, exist_ok=True)
        if "/plugins/" in dest:
            os.chown(target.parent, account.pw_uid, account.pw_gid)
            target.parent.chmod(0o700)
        with target.open("xb") as output:
            output.write((bundle / rel).read_bytes())
        target.chmod(0o644)
        if "/plugins/" in dest:
            os.chown(target, account.pw_uid, account.pw_gid)
    envpath.parent.mkdir(mode=0o755, exist_ok=True)
    with envpath.open("x") as output:
        output.write("SERVERNET_DASHBOARD_CLIENT_ID=" + oauth["client_id"] + "\n"
                     "SERVERNET_DASHBOARD_OWNER_ID=" + oauth["owner_id"] + "\n")
    envpath.chmod(0o600)
    # Use Hermes' own opt-in/save mechanism, retaining all other plugin entries.
    run(["runuser", "-u", "hermes", "--", "/home/hermes/.local/bin/hermes", "plugins", "enable", "servernet_dashboard"], timeout=120)
    run(["runuser", "-u", "hermes", "--", "/home/hermes/.local/bin/hermes", "config", "set",
         "dashboard.trusted_proxies", json.dumps(proxies)], timeout=120)
    state["config_after"] = sha(CONFIG)
    receipt.write_text(json.dumps(state))
    subprocess.run(["systemctl", "stop", "servernet-hermes-dashboard-preflight.service"], capture_output=True)
    run(["systemctl", "daemon-reload"])
    run(["systemctl", "enable", "--now", UNIT])
    deadline = time.monotonic() + 120
    while time.monotonic() < deadline:
        try:
            req = urllib.request.Request("http://10.10.10.127:9119/api/auth/providers",
                                         headers={"Host": "araz.servernet.cloud"})
            with urllib.request.urlopen(req, timeout=5) as response:
                providers = response.read().decode()
            if '"servernet"' in providers:
                state.update(status="installed_private", providers_present=True,
                             file_hashes={dest: sha(Path(dest)) for dest in DESTINATIONS.values()})
                receipt.write_text(json.dumps(state))
                print(json.dumps({k: v for k, v in state.items() if k != "file_hashes"}))
                return
        except Exception:
            time.sleep(2)
    state["status"] = "failed_closed_inspect_before_retry"
    receipt.write_text(json.dumps(state))
    run(["systemctl", "stop", UNIT])
    raise RuntimeError("Dashboard did not expose the provisioned login provider")


if __name__ == "__main__":
    main()
