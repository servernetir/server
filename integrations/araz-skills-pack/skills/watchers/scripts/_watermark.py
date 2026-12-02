"""ServerNet adaptation of the NousResearch watcher helper (MIT).

Keep ordered, bounded IDs; lock each read/write cycle; reject corrupt state;
retain undisplayed events for the next poll instead of acknowledging them early.
"""
from __future__ import annotations
import fcntl
import ipaddress
import json
import os
from pathlib import Path
import re
import tempfile
import urllib.parse
import urllib.request

MAX_RESPONSE = 4 * 1024 * 1024


def _origin(url):
    value = urllib.parse.urlsplit(url)
    return value.scheme, value.hostname, value.port or (443 if value.scheme == "https" else 80)


class SameOriginRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, request, fp, code, message, headers, newurl):
        if _origin(request.full_url) != _origin(newurl):
            raise ValueError("Cross-origin redirect refused")
        return super().redirect_request(request, fp, code, message, headers, newurl)


def fetch_bytes(request, timeout):
    value = urllib.parse.urlsplit(request.full_url)
    loopback = False
    try:
        loopback = ipaddress.ip_address(value.hostname or "").is_loopback
    except ValueError:
        pass
    if value.username or value.password or (value.scheme != "https" and not (value.scheme == "http" and loopback)):
        raise ValueError("Use HTTPS; HTTP is supported only for explicit loopback fixtures")
    opener = urllib.request.build_opener(SameOriginRedirect())
    with opener.open(request, timeout=timeout) as response:
        data = response.read(MAX_RESPONSE + 1)
    if len(data) > MAX_RESPONSE:
        raise ValueError("Response exceeds the size limit")
    return data


def _state_dir():
    return Path(os.environ.get("WATCHER_STATE_DIR") or Path(os.environ.get("HERMES_HOME", str(Path.home() / ".hermes"))) / "watcher-state")


class Watermark:
    def __init__(self, name, *, max_seen=500):
        if not re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9_-]{0,80}", name) or not 1 <= max_seen <= 10000:
            raise ValueError("Invalid watcher name or history size")
        self.name, self.max_seen = name, max_seen
        self._path = _state_dir() / (name + ".json")
        self._data = {"seen_ids": [], "first_run": True}
        self._lock = None

    @classmethod
    def load(cls, name, *, max_seen=500):
        value = cls(name, max_seen=max_seen)
        parent = value._path.parent
        parent.mkdir(mode=0o700, parents=True, exist_ok=True)
        if parent.is_symlink() or parent.stat().st_uid != os.getuid():
            raise ValueError("Unsafe watcher state directory")
        fd = os.open(str(parent / (name + ".lock")), os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW, 0o600)
        value._lock = os.fdopen(fd, "r+")
        try:
            fcntl.flock(value._lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
            if value._path.exists() or value._path.is_symlink():
                fd = os.open(value._path, os.O_RDONLY | os.O_NOFOLLOW)
                with os.fdopen(fd) as stream:
                    data = json.load(stream)
                if not isinstance(data, dict) or not isinstance(data.get("seen_ids"), list) or not all(isinstance(s, str) for s in data["seen_ids"]):
                    raise ValueError("Invalid watcher state; preserve it for review")
                value._data = {"seen_ids": list(dict.fromkeys(data["seen_ids"]))[-max_seen:], "first_run": False}
        except Exception:
            value._lock.close()
            value._lock = None
            raise
        return value

    @property
    def is_first_run(self):
        return bool(self._data["first_run"])

    @property
    def seen(self):
        return list(self._data["seen_ids"])

    def filter_new(self, items, *, id_key="id", limit=None):
        batch = {}
        for item in items:
            if item.get(id_key) is None:
                continue
            ident = str(item[id_key])
            batch.setdefault(ident, item)
            if len(batch) > self.max_seen:
                if self._lock is not None:
                    self._lock.close()
                    self._lock = None
                raise ValueError("Source window exceeds bounded history; use a smaller source page")
        previous = self.seen
        existing = set(previous)
        first = self.is_first_run
        fresh = []
        for ident, item in batch.items():
            if ident in existing:
                continue
            if not first and limit is not None and len(fresh) >= limit:
                continue
            existing.add(ident)
            if not first:
                fresh.append(item)
        # A visible acknowledged ID must not be evicted while acknowledging
        # another item from the same bounded source window.
        ordered = [ident for ident in previous if ident not in batch]
        ordered += [ident for ident in batch if ident in existing]
        self._data = {"seen_ids": ordered[-self.max_seen:], "first_run": False}
        return fresh

    def save(self):
        if self._lock is None:
            raise ValueError("Load and lock the watermark before saving")
        temporary = None
        try:
            with tempfile.NamedTemporaryFile(mode="w", encoding="utf-8", dir=self._path.parent, delete=False) as stream:
                temporary = Path(stream.name)
                json.dump(self._data, stream, sort_keys=True)
                stream.flush()
                os.fsync(stream.fileno())
            os.replace(temporary, self._path)
            directory = os.open(self._path.parent, os.O_RDONLY | os.O_DIRECTORY)
            try:
                os.fsync(directory)
            finally:
                os.close(directory)
        finally:
            if temporary is not None:
                temporary.unlink(missing_ok=True)
            self._lock.close()
            self._lock = None


def format_items_as_markdown(items, *, title_key="title", url_key="url", body_key=None, max_body_chars=500):
    if not items:
        return ""
    lines = []
    for item in items:
        lines += ["## " + str(item.get(title_key) or "(no title)").strip()]
        if item.get(url_key):
            lines.append(str(item[url_key]).strip())
        if body_key and item.get(body_key):
            lines.append(str(item[body_key]).strip()[:max_body_chars])
        lines.append("")
    return "\n".join(lines).rstrip() + "\n"
