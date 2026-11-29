#!/usr/bin/env python3
"""Daily disk-only recovery points. Local config; no credentials or customer data."""
import argparse
import datetime as dt
import fcntl
import json
import os
import re
import subprocess
from pathlib import Path

PREFIX = re.compile(r"sn_daily_\d{8}_\d{6}\Z")
MARKER = "ServerNet daily disk recovery v1"


def complete(config):
    return bool(re.search(r"^description: " + re.escape(MARKER) + r"$", config, re.M)) and not re.search(r"^(?:snapstate|vmstate):", config, re.M)


def run(*args):
    return subprocess.check_output(args, text=True, timeout=600)


def candidates(config):
    found = []
    for line in config.splitlines():
        match = re.fullmatch(r"\[(sn_daily_\d{8}_\d{6})\]", line)
        if match:
            found.append(match.group(1))
    return sorted(set(found))


def retention(names, keep=7):
    # Keep one latest point for each of the most recent seven successful days.
    ordered = sorted(set(n for n in names if PREFIX.fullmatch(n)), reverse=True)
    retained, days = [], set()
    for name in ordered:
        day = name[9:17]
        if day not in days and len(days) < keep:
            retained.append(name)
            days.add(day)
    return [name for name in ordered if name not in retained]


def execute(vmid, storage, min_free_gib, now=None, command=run):
    if not isinstance(vmid, int) or not 100 <= vmid <= 999999999:
        raise ValueError("invalid_vm")
    if not re.fullmatch(r"[A-Za-z][A-Za-z0-9_-]*", storage):
        raise ValueError("invalid_storage")
    current = command("qm", "config", str(vmid), "--current")
    if re.search(r"^lock:", current, re.M):
        raise RuntimeError("vm_busy")
    disks = re.findall(r"^(?:scsi|virtio|sata)\d+: ([^\n]+)", current, re.M)
    if not disks or any(not disk.startswith(storage + ":") or not re.search(r"\.qcow2(?:,|$)", disk) for disk in disks):
        raise RuntimeError("storage_migration_not_complete")
    node = os.uname().nodename.split(".")[0]
    if not re.fullmatch(r"[A-Za-z0-9_-]+", node):
        raise RuntimeError("invalid_node")
    target = json.loads(command("pvesh", "get", f"/nodes/{node}/storage/{storage}/status", "--output-format", "json"))
    if not target or target.get("type") != "dir" or not target.get("active") or int(target.get("avail", 0)) < min_free_gib * 1024**3:
        raise RuntimeError("insufficient_storage_headroom")
    old = candidates(command("cat", f"/etc/pve/qemu-server/{vmid}.conf"))
    clock = now or dt.datetime.now(dt.timezone.utc)
    day = clock.strftime("%Y%m%d")
    today = [name for name in old if name.startswith("sn_daily_" + day + "_")]
    if today:
        checked = command("qm", "config", str(vmid), "--snapshot", today[-1])
        if not complete(checked):
            raise RuntimeError("existing_point_not_completed")
    else:
        name = clock.strftime("sn_daily_%Y%m%d_%H%M%S")
        command("qm", "snapshot", str(vmid), name, "--vmstate", "0", "--description", MARKER)
        checked = command("qm", "config", str(vmid), "--snapshot", name)
        if not complete(checked):
            raise RuntimeError("snapshot_not_completed")
        old.append(name)
    # Never prune before a new point is confirmed. Never delete manual snapshots.
    for name in retention(old):
        config = command("qm", "config", str(vmid), "--snapshot", name)
        if complete(config):
            command("qm", "delsnapshot", str(vmid), name)
    return {"ok": True, "day_utc": day, "retained": min(7, len(set(n[9:17] for n in old)))}


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("config")
    args = parser.parse_args()
    path = Path(args.config)
    info = path.stat()
    if info.st_uid != 0 or info.st_mode & 0o022:
        raise RuntimeError("unsafe_config_permissions")
    config = json.loads(path.read_text())
    vmid = int(config["vmid"])
    with open(f"/run/lock/servernet-recovery-{vmid}.lock", "w") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        result = execute(vmid, config["storage"], int(config.get("min_free_gib", 128)))
    print(json.dumps(result))


if __name__ == "__main__":
    main()
