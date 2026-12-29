#!/usr/bin/env python3
"""Offline comparison of private Hetzner readbacks for an existing relay VM."""

import argparse
import ipaddress
import json
import sys
import time
from pathlib import Path


def obj(value):
    return value if isinstance(value, dict) else {}


def pos(value):
    return type(value) is int and value > 0


def ipv4(value):
    try:
        return str(ipaddress.IPv4Address(value)) if isinstance(value, str) else None
    except ValueError:
        return None


def v6_network(value):
    try:
        return str(ipaddress.IPv6Network(value, strict=True)) if isinstance(value, str) else None
    except ValueError:
        return None


def valid_identity(pin):
    pin = obj(pin)
    v6 = pin.get("ipv6")
    return (
        pos(pin.get("service_id")) and pos(pin.get("server_id"))
        and pos(pin.get("ipv4_id")) and ipv4(pin.get("ipv4")) == pin.get("ipv4")
        and pin.get("ipv4") is not None and "ipv6" in pin
        and (
            v6 is None or (
                isinstance(v6, dict) and pos(v6.get("id"))
                and v6_network(v6.get("ip")) is not None
            )
        )
    )


def matches(server, pin):
    net = obj(server.get("public_net"))
    v4 = obj(net.get("ipv4"))
    v6 = net.get("ipv6", {})
    expected_v6 = pin["ipv6"]
    return (
        type(server.get("id")) is int and server["id"] == pin["server_id"]
        and type(v4.get("id")) is int and v4["id"] == pin["ipv4_id"]
        and v4.get("ip") == pin["ipv4"]
        and (
            (expected_v6 is None and v6 is None)
            or (expected_v6 is not None and isinstance(v6, dict)
                and type(v6.get("id")) is int and v6["id"] == expected_v6["id"]
                and v6_network(v6.get("ip")) == v6_network(expected_v6["ip"]))
        )
    )


def disk(server):
    value = obj(server.get("server_type")).get("disk")
    return value if pos(value) else 0


def quarantined(server, firewall, firewall_id, admin_ipv4):
    # No unverified additional attached firewall may broaden the rule set.
    attachments = obj(server.get("public_net")).get("firewalls")
    if not isinstance(attachments, list) or len(attachments) != 1:
        return False
    link = obj(attachments[0])
    if not pos(link.get("id")) or link["id"] != firewall_id or link.get("status") != "applied":
        return False
    # Refuse a shared or selector-based rule, even if the current target matches.
    targets = firewall.get("applied_to")
    if not isinstance(targets, list) or len(targets) != 1:
        return False
    target = obj(targets[0])
    target_id = obj(target.get("server")).get("id")
    if target.get("type") != "server" or not pos(target_id) or target_id != server["id"]:
        return False
    rules = firewall.get("rules")
    if not pos(firewall.get("id")) or firewall["id"] != firewall_id or not isinstance(rules, list) or len(rules) != 2:
        return False
    expected = {
        ("in", "tcp", "22", (admin_ipv4 + "/32",), ()),
        ("out", "tcp", "9", (), ("192.0.2.1/32",)),
    }
    actual = set()
    for rule in rules:
        rule = obj(rule)
        fields = (rule.get("direction"), rule.get("protocol"), rule.get("port"))
        if not all(isinstance(field, str) for field in fields):
            return False
        ranges = []
        for key in ("source_ips", "destination_ips"):
            value = rule.get(key, [])
            if not isinstance(value, list) or not all(isinstance(ip, str) for ip in value):
                return False
            ranges.append(tuple(sorted(value)))
        actual.add((*fields, *ranges))
    return actual == expected


def evaluate(plan, data, now):
    plan, data = obj(plan), obj(data)
    src, dst = plan.get("source"), plan.get("candidate")
    admin, fw_id = ipv4(plan.get("management_ipv4")), plan.get("firewall_id")
    blockers = []
    result = {"read_only": True, "authorizes_effects": False, "comparison_matches": False, "blockers": blockers}

    if not (
        plan.get("schema") == "servernet.relay-restore-preflight.v1"
        and valid_identity(src) and valid_identity(dst) and admin is not None and pos(fw_id)
        and all(src[k] != dst[k] for k in ("service_id", "server_id", "ipv4_id", "ipv4"))
        and (src["ipv6"] is None or dst["ipv6"] is None or (
            src["ipv6"]["id"] != dst["ipv6"]["id"]
            and v6_network(src["ipv6"]["ip"]) != v6_network(dst["ipv6"]["ip"])
        ))
    ):
        blockers.append("INVALID_OR_OVERLAPPING_PLAN")
        return result

    when = data.get("observed_at")
    if type(when) is not int or not 0 <= now - when <= 300:
        blockers.append("PROVIDER_READBACK_MISSING_OR_STALE")
    source = obj(obj(data.get("source")).get("server"))
    candidate = obj(obj(data.get("candidate")).get("server"))
    if not matches(source, src):
        blockers.append("SOURCE_IDENTITY_NOT_PROVEN")
    if not matches(candidate, dst):
        blockers.append("CANDIDATE_IDENTITY_NOT_PROVEN")
    if source.get("status") not in ("running", "off") or source.get("locked") is not False:
        blockers.append("SOURCE_PROVIDER_STATE_UNCERTAIN")
    if candidate.get("status") != "running" or candidate.get("locked") is not False:
        blockers.append("CANDIDATE_NOT_READY_FOR_MANAGEMENT_TEST")
    if any(r.get(key) != [] for r in (source, candidate) for key in ("volumes", "private_net")):
        blockers.append("ATTACHED_OR_UNVERIFIED_STORAGE_OR_NETWORK")
    if any(obj(r.get("server_type")).get("architecture") != "x86" for r in (source, candidate)):
        blockers.append("ARCHITECTURE_NOT_VERIFIED")
    if not disk(source) or disk(candidate) < disk(source):
        blockers.append("TARGET_DISK_SIZE_NOT_VERIFIED")
    if not matches(candidate, dst) or not quarantined(candidate, obj(obj(data.get("firewall")).get("firewall")), fw_id, admin):
        blockers.append("DEDICATED_CANDIDATE_QUARANTINE_NOT_VERIFIED")
    result["comparison_matches"] = not blockers
    # Intentionally not a source-fence, a rebuild permit, or a signed evidence producer.
    return result


def read_json(path):
    def unique(pairs):
        result = {}
        for key, value in pairs:
            if key in result:
                raise ValueError("duplicate key")
            result[key] = value
        return result

    with path.open("rb") as handle:
        data = handle.read(1024 * 1024 + 1)
    if len(data) > 1024 * 1024:
        raise ValueError("input too large")
    return json.loads(data, object_pairs_hook=unique)


def cli():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--plan", required=True, type=Path)
    parser.add_argument("--readback", required=True, type=Path)
    args = parser.parse_args()
    try:
        result = evaluate(read_json(args.plan), read_json(args.readback), int(time.time()))
    except (OSError, ValueError, RecursionError):
        result = {"read_only": True, "authorizes_effects": False, "comparison_matches": False,
                  "blockers": ["INPUT_UNREADABLE"]}
    print(json.dumps(result, sort_keys=True))
    return 2 if result["blockers"] else 0


if __name__ == "__main__":
    sys.exit(cli())
