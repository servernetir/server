#!/usr/bin/env python3
"""Initialize one dedicated guest. Read the control-plane request on stdin."""
import fcntl
import http.client
import ipaddress
import json
import os
from pathlib import Path
import re
import secrets
import socket
import subprocess
import sys
import tempfile
import time
from urllib.parse import parse_qs, urlsplit

CONFIG = Path("/etc/servernet-community")
STATE = Path("/var/lib/servernet-community")
PUBLIC = Path("/usr/share/servernet-community")
CONTAINER = "servernet-community"
KEYS = {"hostname", "service_id", "nonce", "admin_password", "private_ip",
        "media_public_ip", "media_port"}


def require(condition, reason):
    if not condition:
        raise ValueError(reason)


def validate(req):
    require(isinstance(req, dict) and req.keys() == KEYS, "request_fields")
    require(type(req["service_id"]) is int and req["service_id"] > 0, "service_id")
    require(re.fullmatch(r"[a-zA-Z0-9_-]{20,128}", req["nonce"]), "nonce")
    host = req["hostname"]
    label = r"[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?"
    require(len(host) <= 253 and re.fullmatch(rf"{label}(?:\.{label})+", host), "hostname")
    private = ipaddress.IPv4Address(req["private_ip"])
    require(any(private in ipaddress.ip_network(net) for net in
                ("10.0.0.0/8", "172.16.0.0/12", "192.168.0.0/16")), "private_ip")
    media = ipaddress.IPv4Address(req["media_public_ip"])
    require(media.is_global and not media.is_multicast, "media_public_ip")
    require(type(req["media_port"]) is int and 1024 <= req["media_port"] <= 65535, "media_port")
    password = req["admin_password"]
    require(isinstance(password, str) and 20 <= len(password) <= 128 and password.isascii()
            and password.isprintable(), "admin_password")
    return {k: v for k, v in req.items() if k != "admin_password"}


def run(args, timeout=60):
    return subprocess.run(args, stdin=subprocess.DEVNULL, capture_output=True,
                          timeout=timeout, check=True).stdout.decode().strip()


def atomic(path, content, mode=0o600):
    fd, tmp = tempfile.mkstemp(dir=path.parent, prefix=".new-")
    try:
        with os.fdopen(fd, "w") as out:
            os.fchmod(out.fileno(), mode)
            out.write(content)
            out.flush()
            os.fsync(out.fileno())
        os.replace(tmp, path)
        dfd = os.open(path.parent, os.O_RDONLY)
        try:
            os.fsync(dfd)
        finally:
            os.close(dfd)
    finally:
        Path(tmp).unlink(missing_ok=True)


class Operator(http.client.HTTPConnection):
    """The upstream operator listener only runs on a private container socket."""
    def connect(self):
        pid = int(run(["docker", "inspect", "-f", "{{.State.Pid}}", CONTAINER]))
        require(pid > 1, "container_not_started")
        self.sock = socket.socket(socket.AF_UNIX)
        self.sock.settimeout(self.timeout)
        self.sock.connect(f"/proc/{pid}/root/run/fluxer/operator.sock")


def api(host, method, path, body=None, token=None, operator=False):
    conn = Operator("operator", timeout=12) if operator else http.client.HTTPConnection("127.0.0.1", 8080, timeout=12)
    headers = {"Host": "operator" if operator else host, "Content-Type": "application/json"}
    if token:
        headers["Authorization"] = token
    if operator:
        headers["X-Fluxer-Operator-Client"] = "fluxerd"
    try:
        conn.request(method, path, None if body is None else json.dumps(body), headers)
        res = conn.getresponse()
        data = res.read(2**20)
        require(200 <= res.status < 300, "api_call_failed")
        return json.loads(data) if data else {}
    finally:
        conn.close()


def start_app(req, owner):
    pins = dict(line.split("=", 1) for line in (CONFIG / "image.env").read_text().splitlines()
                if line.startswith("COMMUNITY_"))
    image = (CONFIG / "image-reference").read_text().strip()
    image_ids = {pins["COMMUNITY_AMD64_IMAGE_ID"], pins["COMMUNITY_IMAGE"].split("@")[1]}
    require(image in {pins["COMMUNITY_IMAGE"], pins["COMMUNITY_AMD64_IMAGE_ID"]}, "image_pin")
    require(run(["docker", "image", "inspect", "-f", "{{.Id}}", image]) in image_ids, "image_mismatch")
    current = run(["docker", "ps", "-aq", "--filter", "name=^/" + CONTAINER + "$"])
    if current:
        info = json.loads(run(["docker", "inspect", CONTAINER]))[0]
        require(info["Config"]["Labels"].get("servernet.allocation") == owner and
                info["Image"] in image_ids and info["Config"]["Image"] == image, "container_owner_mismatch")
        if not info["State"]["Running"]:
            run(["docker", "start", CONTAINER])
    else:
        volume = CONTAINER + "-data"
        volumes = run(["docker", "volume", "ls", "-q", "--filter", "name=^" + volume + "$"]).splitlines()
        if volume not in volumes:
            run(["docker", "volume", "create", "--label", "servernet.allocation=" + owner, volume])
        labels = json.loads(run(["docker", "volume", "inspect", volume]))[0].get("Labels") or {}
        require(labels.get("servernet.allocation") == owner, "volume_owner_mismatch")
        host, port = req["hostname"], str(req["media_port"])
        config = "\n".join([
            "FLUXER_DOMAIN=" + host, "FLUXER_INSTALL_METHOD=docker", "FLUXER_EDGE_MODE=proxy",
            "FLUXER_ACCOUNT_IDENTITY=username", "FLUXER_LIVEKIT_USE_EXTERNAL_IP=false",
            "FLUXER_LIVEKIT_NODE_IP=" + req["media_public_ip"],
            "FLUXER_LIVEKIT_TCP_PORT=" + port, "FLUXER_LIVEKIT_UDP_PORT=" + port,
            "FLUXER_SETUP_TOKEN=" + secrets.token_hex(32),
            (CONFIG / "branding.env").read_text().replace("__COMMUNITY_ORIGIN__", "https://" + host), ""])
        atomic(STATE / "container.env", config)
        media_bind = req["private_ip"] + ":" + port + ":" + port
        run(["docker", "run", "--pull=never", "-d", "--name", CONTAINER,
             "--label", "servernet.allocation=" + owner,
             "--restart", "unless-stopped", "--stop-timeout", "130",
             "--log-opt", "max-size=20m", "--log-opt", "max-file=3",
             "--env-file", str(STATE / "container.env"),
             "-v", volume + ":/var/lib/fluxer", "-p", "127.0.0.1:8080:8080",
             "-p", media_bind + "/tcp", "-p", media_bind + "/udp", image])
    for attempt in range(45):
        try:
            run(["docker", "exec", CONTAINER, "fluxerd", "health"], timeout=8)
            return
        except subprocess.CalledProcessError:
            if attempt < 44:
                time.sleep(2)
    raise RuntimeError("guest_not_healthy")


def configure_owner(req, password):
    host = req["hostname"]
    users = api(host, "GET", "/admin/users?q=owner&limit=100", operator=True)["users"]
    users = [user for user in users if user["username"] == "owner"]
    require(len(users) <= 1, "ambiguous_owner")
    if users:
        user = users[0]
        require("*" in user.get("acls", []), "owner_acl")
        link = api(host, "POST", "/admin/users/" + str(int(user["id"])) + "/password-reset-link",
                   {}, operator=True)
    else:
        result = api(host, "POST", "/admin/users", {"username": "owner", "admin": True}, operator=True)
        user, link = result["user"], result["password_reset"]
    require(user["username"] == "owner" and "*" in user.get("acls", []), "owner_acl")
    url = urlsplit(link["url"])
    require(url.scheme == "https" and url.netloc == host and url.path == "/reset", "reset_origin")
    value = parse_qs(url.fragment)["token"][0]
    require(len(value) == 64, "reset_token")
    session = api(host, "POST", "/api/v1/auth/reset", {"token": value, "password": password})
    token = session["token"]
    try:
        me = api(host, "GET", "/api/v1/users/@me", token=token)
        require(me["username"] == "owner" and str(me["id"]) == str(user["id"]), "owner_identity")
        brand = (CONFIG / "branding.env").read_text().splitlines()
        name = next(line.split("=", 1)[1] for line in brand if line.startswith("FLUXER_APP_PRODUCT_NAME="))
        settings = {"registration": {"mode": "closed", "admin_registration_urls_enabled": True},
                    "app_public": {"setup": {"configured": True}, "branding": {"product_name": name}}}
        conf = api(host, "PATCH", "/api/v1/admin/instance/config", settings, token=token)
        require(conf["app_public"]["setup"]["configured"] is True and
                conf["app_public"]["branding"]["product_name"] == name and
                conf["registration"]["mode"] == "closed", "owner_setup")
    finally:
        api(host, "POST", "/api/v1/auth/logout", {}, token=token)


def verify_origin(req):
    # A successful nginx reload signal can still fail while binding the new socket.
    # Inspect the actual private vhost and the live application's discovery data.
    expected = next(line.split("=", 1)[1] for line in (CONFIG / "branding.env").read_text().splitlines()
                    if line.startswith("FLUXER_APP_PRODUCT_NAME="))
    for _ in range(10):
        conn = http.client.HTTPConnection(req["private_ip"], 80, timeout=5, source_address=("127.0.0.1", 0))
        try:
            conn.request("GET", "/.well-known/fluxer", headers={"Host": req["hostname"]})
            response = conn.getresponse()
            raw = response.read(2**20)
            if response.status == 200:
                public = json.loads(raw)["app_public"]
                if (public["setup"]["configured"] is True and public["branding"]["product_name"] == expected
                        and public["branding"]["logo_url"] == "https://" + req["hostname"] + "/brand/wordmark.svg"):
                    return
        except (OSError, KeyError, ValueError, http.client.HTTPException):
            pass
        finally:
            conn.close()
        time.sleep(1)
    raise RuntimeError("origin_not_ready")


def initialize(req):
    allocation = validate(req)
    STATE.mkdir(mode=0o700, exist_ok=True)
    host = req["hostname"]
    with (STATE / "lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX)
        journal = STATE / "allocation.json"
        if journal.exists():
            require(json.loads(journal.read_text()) == allocation, "allocation_mismatch")
        else:
            atomic(journal, json.dumps(allocation))
        owner = str(req["service_id"]) + ":" + req["nonce"]
        start_app(req, owner)
        verified = STATE / "owner-verified"
        if not verified.exists():
            # Only loopback ingress exists until the admin is proven. A retry in
            # this phase may mint a fresh, short-lived reset link for the same owner.
            configure_owner(req, req["admin_password"])
            atomic(verified, owner)
        require(verified.read_text() == owner, "verified_owner_mismatch")
        marker = {"service_id": req["service_id"], "nonce": req["nonce"]}
        source = (CONFIG / "origin.nginx").read_text()
        proxy_ip = str(ipaddress.IPv4Address((CONFIG / "npm-ip").read_text().strip()))
        conf = source.replace("PRIVATE_IP", req["private_ip"]).replace("TENANT_DOMAIN", host).replace("NPM_IP", proxy_ip)
        atomic(Path("/etc/nginx/conf.d/servernet-community.conf"), conf, 0o644)
        run(["nginx", "-t"])
        operation = "reload" if (PUBLIC / "ready.json").is_file() else "restart"
        run(["systemctl", operation, "nginx"])
        verify_origin(req)
        atomic(PUBLIC / "ready.json", json.dumps(marker), 0o644)
        return marker


if __name__ == "__main__":
    try:
        require(os.geteuid() == 0, "root_required")
        data = sys.stdin.buffer.read(8193)
        require(0 < len(data) <= 8192, "request_length")
        print(json.dumps(initialize(json.loads(data))))
    except Exception:
        # App, sudo and cloud logs must not receive generated credentials or URLs.
        print("community initialization incomplete", file=sys.stderr)
        sys.exit(1)
