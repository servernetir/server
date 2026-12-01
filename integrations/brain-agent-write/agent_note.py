#!/usr/bin/python3 -B
"""A narrowly scoped, signed write channel for private Brain agent notes."""
import argparse
import base64
import hashlib
from http.server import BaseHTTPRequestHandler
import json
import os
from pathlib import Path
import pwd
import re
import secrets
import socketserver
import stat
import subprocess
import sys
import tempfile
import time
import unicodedata

ACTORS = {"araz", "hermes"}
NAMESPACE = "servernet-brain-agent-note-v1"
SOCKET = "/run/servernet-brain-agent-write/api.sock"
LIMIT = 16384
MARKER = b"<!-- servernet-agent-note-v1 "
HEX = re.compile(r"[a-f0-9]{32}")
SLUG = re.compile(r"[a-z0-9]+(?:-[a-z0-9]+){0,7}")
FIELDS = ("title", "summary", "evidence", "next_step")
SENSITIVE = re.compile(r"https?[:/]|www\.|[\w.+-]+@[\w.-]+\.[a-z]{2,}|(?:\d{1,3}\.){3}\d{1,3}|"
                       r"\b[a-f0-9]{0,4}::[a-f0-9:]*\b|\d(?:[ -]?\d){8,}|"
                       r"password|passwd|authorization|bearer|private[ _-]?key|api[ _-]?key|secret|"
                       r"رمز\s*(?:عبور|ورود)|کلید\s*خصوصی|توکن\s*دسترسی", re.I)


class Reject(Exception):
    def __init__(self, status, code):
        self.status, self.code = status, code


def check(ok, status=400, code="invalid_request"):
    if not ok:
        raise Reject(status, code)


def exact(value, *keys):
    check(isinstance(value, dict) and set(value) == set(keys))


def encode_json(value):
    return json.dumps(value, ensure_ascii=False, separators=(",", ":"), sort_keys=True).encode("utf-8")


def safe_text(v, limit):
    check(isinstance(v, str) and 1 <= len(v) <= limit and v == v.strip())
    check(not any(c in v for c in "\\<>[]{}\x60|!#$%"))
    check(not any(c != "\u200c" and unicodedata.category(c)[0] == "C" for c in v))
    check(not SENSITIVE.search(v), 400, "requires_sanitization")
    return v


def validate(payload, now):
    check(isinstance(payload, dict))
    op = payload.get("operation")
    if op == "get":
        exact(payload, "schema", "operation", "timestamp", "slug")
    else:
        check(op == "put")
        exact(payload, "schema", "operation", "timestamp", "slug", "expected_revision", *FIELDS)
        rev = payload["expected_revision"]
        check(rev is None or isinstance(rev, str) and bool(HEX.fullmatch(rev)))
        for key in FIELDS:
            safe_text(payload[key], 110 if key == "title" else 600)
    check(type(payload["schema"]) is int and payload["schema"] == 1)
    stamp = payload["timestamp"]
    check(type(stamp) is int and abs(stamp - now) <= 120, 400, "stale_request")
    slug = payload["slug"]
    check(isinstance(slug, str) and len(slug) <= 60 and bool(SLUG.fullmatch(slug)))
    return payload


def b64_bytes(text, limit):
    check(isinstance(text, str) and len(text) <= limit * 2)
    try:
        out = base64.b64decode(text, validate=True)
    except ValueError:
        raise Reject(400, "invalid_encoding") from None
    check(0 < len(out) <= limit)
    return out


def verify(signers, principal, data, signature):
    with tempfile.NamedTemporaryFile() as f:
        f.write(signature)
        f.flush()
        run = subprocess.run(["/usr/bin/ssh-keygen", "-Y", "verify", "-I", principal, "-n", NAMESPACE,
                              "-s", f.name, "-f", str(signers)], input=data, capture_output=True, timeout=3)
    return run.returncode == 0


def authenticate(envelope, signers, now):
    exact(envelope, "principal", "message", "signature")
    actor = envelope["principal"]
    check(isinstance(actor, str) and actor in ACTORS, 401, "unauthorized")
    raw = b64_bytes(envelope["message"], 6000)
    sig = b64_bytes(envelope["signature"], 4096)
    check(verify(signers, actor, raw, sig), 401, "unauthorized")
    return actor, validate(json.loads(raw), now)


def secure_dir(path):
    s = path.lstat()
    check(path.resolve(strict=True) == path and stat.S_ISDIR(s.st_mode)
          and s.st_uid == os.getuid() and not s.st_mode & 0o022, 503, "directory_unavailable")


def read(path):
    try:
        fd = os.open(path, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK)
    except FileNotFoundError:
        return None
    except OSError:
        raise Reject(409, "unmanaged_note") from None
    with os.fdopen(fd, "rb") as f:
        s = os.fstat(f.fileno())
        check(stat.S_ISREG(s.st_mode) and s.st_uid == os.getuid()
              and not s.st_mode & 0o077 and s.st_size <= 10000, 409, "unmanaged_note")
        return f.read(10001)


def revision(blob):
    if blob is None:
        return None
    header, sep, body = blob.partition(b"\n")
    m = re.fullmatch(re.escape(MARKER) + rb"([a-f0-9]{32}) ([a-f0-9]{64}) -->", header)
    check(bool(sep and m and hashlib.sha256(body).hexdigest().encode() == m[2]), 409, "unmanaged_note")
    return m[1].decode()


def write(folder, filename, data, before):
    fd, temporary = tempfile.mkstemp(prefix=".agent-note-", dir=folder)
    try:
        with os.fdopen(fd, "wb") as f:
            f.write(data)
            f.flush()
            os.fsync(f.fileno())
        if before is None:
            try:
                os.link(temporary, filename)
            except FileExistsError:
                raise Reject(409, "revision_conflict") from None
        else:
            check(read(filename) == before, 409, "revision_conflict")
            os.replace(temporary, filename)
        d = os.open(folder, os.O_RDONLY | os.O_DIRECTORY)
        try:
            os.fsync(d)
        finally:
            os.close(d)
    finally:
        Path(temporary).unlink(missing_ok=True)


def apply(root, actor, payload):
    check(actor in ACTORS)
    secure_dir(root)
    folder = root / actor
    secure_dir(folder)
    path = folder / (payload["slug"] + ".md")
    prev = read(path)
    rev = revision(prev)
    if payload["operation"] == "get":
        check(rev is not None, 404, "not_found")
        return {"status": "exists", "revision": rev}
    check(payload["expected_revision"] == rev, 409, "revision_conflict")
    body = (f"# {payload['title']}\n\n"
            f"منشأ: {actor} · یادداشت کاری، بدون مجوز اجرایی مستقل\n\n"
            f"- **خلاصه:** {payload['summary']}\n"
            f"- **شاهد:** {payload['evidence']}\n"
            f"- **قدم بعد:** {payload['next_step']}\n").encode()
    new = secrets.token_hex(16)
    data = MARKER + new.encode() + b" " + hashlib.sha256(body).hexdigest().encode() + b" -->\n" + body
    write(folder, path, data, prev)
    return {"status": "created" if rev is None else "updated", "revision": new}


class Handler(BaseHTTPRequestHandler):
    def setup(self):
        super().setup()
        self.connection.settimeout(4)

    def log_message(self, *args):
        return

    def send_json(self, status, value):
        data = encode_json(value)
        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.send_header("Cache-Control", "no-store")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    def do_POST(self):
        try:
            check(self.path == "/v1/note", 404, "not_found")
            lengths = self.headers.get_all("Content-Length", [])
            check(len(lengths) == 1 and lengths[0].isdigit() and 0 < int(lengths[0]) <= LIMIT)
            check(not self.headers.get("Transfer-Encoding") and self.headers.get_content_type() == "application/json")
            envelope = json.loads(self.rfile.read(int(lengths[0])))
            actor, payload = authenticate(envelope, self.server.signers, int(time.time()))
            result = apply(self.server.notes, actor, payload)
        except Reject as err:
            self.send_json(err.status, {"status": err.code})
        except (ValueError, UnicodeError):
            self.send_json(400, {"status": "invalid_request"})
        except Exception:
            self.send_json(503, {"status": "temporarily_unavailable"})
        else:
            self.send_json(201 if result["status"] == "created" else 200, result)


def server(notes, signers):
    os.umask(0o077)
    secure_dir(notes)
    secure_dir(notes / "araz")
    secure_dir(notes / "hermes")
    path = Path(SOCKET)
    # RuntimeDirectory is owned by systemd and removed when this service stops.
    with socketserver.UnixStreamServer(str(path), Handler) as srv:
        path.chmod(0o660)
        srv.notes = notes
        srv.signers = signers
        srv.serve_forever()


def client(args):
    with open("/etc/servernet-brain-agent-write/client.json", "rb") as f:
        config = json.load(f)
    actor, home = config["actors"][pwd.getpwuid(os.getuid()).pw_name]
    check(actor in ACTORS)
    obj = {"schema": 1, "slug": args.slug, "operation": args.command, "timestamp": int(time.time())}
    if args.command == "put":
        obj.update({k: getattr(args, k) for k in FIELDS})
        obj["expected_revision"] = args.revision
    validate(obj, int(time.time()))
    raw = encode_json(obj)
    key = Path(home) / "identity"
    s = key.lstat()
    check(stat.S_ISREG(s.st_mode) and s.st_uid == os.getuid() and not s.st_mode & 0o077)
    sig = subprocess.run(["/usr/bin/ssh-keygen", "-Y", "sign", "-f", str(key), "-n", NAMESPACE],
                         input=raw, capture_output=True, timeout=4, check=True).stdout
    envelope = encode_json({"principal": actor, "message": base64.b64encode(raw).decode(),
                            "signature": base64.b64encode(sig).decode()})
    host, ip = config["host"], config["ip"]
    result = subprocess.run(["/usr/bin/curl", "--noproxy", "*", "--proto", "=https",
                             "--resolve", f"{host}:443:{ip}", "--cacert", config["ca"], "--max-time", "12",
                             "--max-filesize", "1024", "-sS", "-H", "Content-Type: application/json",
                             "--data-binary", "@-", f"https://{host}/_servernet/agent-notes/v1"],
                            input=envelope, capture_output=True, timeout=14, check=True)
    parsed = json.loads(result.stdout)
    check(isinstance(parsed, dict) and parsed.get("status") in {
        "exists", "created", "updated", "not_found", "revision_conflict", "unauthorized",
        "invalid_request", "requires_sanitization", "temporarily_unavailable", "stale_request",
        "unmanaged_note", "directory_unavailable", "invalid_encoding"})
    if parsed["status"] in {"exists", "created", "updated"}:
        exact(parsed, "status", "revision")
        check(isinstance(parsed["revision"], str) and bool(HEX.fullmatch(parsed["revision"])))
        print(encode_json(parsed).decode())
        return 0
    print(encode_json({"status": parsed["status"]}).decode())
    return 3


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    sp = parser.add_subparsers(dest="command", required=True)
    for cmd in ("get", "put"):
        p = sp.add_parser(cmd)
        p.add_argument("slug")
        if cmd == "put":
            p.add_argument("--revision")
            for key in FIELDS:
                p.add_argument("--" + key.replace("_", "-"), required=True)
    p = sp.add_parser("serve")
    p.add_argument("--notes", required=True, type=Path)
    p.add_argument("--signers", required=True, type=Path)
    args = parser.parse_args()
    if args.command == "serve":
        server(args.notes, args.signers)
        return 0
    try:
        return client(args)
    except Exception:
        print('{"status":"client_rejected"}', file=sys.stderr)
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
