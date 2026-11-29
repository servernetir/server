#!/usr/bin/env python3
"""Pull a private, read-only audit rollup. No state changes on the console."""
import argparse
from collections import defaultdict
from datetime import date, datetime, timedelta, timezone
import hashlib
import json
import os
from pathlib import Path
import re
import ssl
import stat
import sys
import tempfile
from urllib.parse import urlencode
from urllib.request import HTTPRedirectHandler, HTTPSHandler, ProxyHandler, Request, build_opener

ENDPOINT_RE = re.compile(r"https://(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?/api/servernet-brain/v1/audit")
MAX_BYTES = 131072
CATEGORIES = {
    "support": "پاسخ پشتیبانی", "proxmox": "زیرساخت Proxmox",
    "application": "سرور برنامه", "other": "سایر عملیات",
}
STATES = {
    "approved": "تأییدشده، منتظر اجرا", "completed": "خاتمهٔ پردازش",
    "executing": "در حال اجرا", "pending": "منتظر تأیید",
    "unknown": "نتیجه نامشخص", "failed": "ناموفق",
    "denied": "ردشده", "expired": "منقضی",
}


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        raise ValueError("redirect not accepted")


def secret(path):
    with os.fdopen(os.open(path, os.O_RDONLY | os.O_NOFOLLOW), "rb") as f:
        st = os.fstat(f.fileno())
        if not stat.S_ISREG(st.st_mode) or st.st_mode & 0o077 or st.st_uid != os.getuid():
            raise ValueError("insecure credential")
        value = f.read(129).strip().decode("ascii")
        if not re.fullmatch(r"[0-9a-f]{64}", value):
            raise ValueError("invalid credential")
        return value


def validate(data, start, stop):
    if not isinstance(data, dict) or set(data) != {"version", "timezone", "from", "to", "counts"}:
        raise ValueError("unexpected envelope")
    if type(data["version"]) is not int or data["version"] != 1 or data["timezone"] != "UTC":
        raise ValueError("unsupported envelope")
    if (data["from"], data["to"]) != (start.isoformat(), stop.isoformat()):
        raise ValueError("date range mismatch")
    counts = data["counts"]
    if not isinstance(counts, list) or len(counts) > (stop-start).days * len(CATEGORIES) * len(STATES):
        raise ValueError("unexpected result size")
    result, seen = defaultdict(list), set()
    for row in counts:
        if not isinstance(row, dict) or set(row) != {"day", "category", "state", "count"}:
            raise ValueError("unexpected fields")
        day = date.fromisoformat(row["day"])
        cat, state, count = row["category"], row["state"], row["count"]
        key = (day, cat, state)
        if (row["day"] != day.isoformat() or not start <= day < stop or cat not in CATEGORIES
                or state not in STATES or type(count) is not int or not 1 <= count <= 10**9 or key in seen):
            raise ValueError("invalid or duplicate row")
        seen.add(key)
        result[day].append((cat, state, count))
    return result


def check_endpoint(endpoint):
    if not isinstance(endpoint, str) or len(endpoint) > 300 or not ENDPOINT_RE.fullmatch(endpoint):
        raise ValueError("use the configured HTTPS audit endpoint without query or redirect")
    return endpoint


def fetch(endpoint, token, start, stop):
    url = check_endpoint(endpoint) + "?" + urlencode({"from": start.isoformat(), "to": stop.isoformat()})
    ctx = ssl.create_default_context()
    opener = build_opener(ProxyHandler({}), HTTPSHandler(context=ctx), NoRedirect())
    req = Request(url, headers={"Accept": "application/json", "Authorization": "Bearer " + token})
    with opener.open(req, timeout=15) as response:
        if response.status != 200 or response.headers.get_content_type() != "application/json":
            raise ValueError("unexpected feed response")
        blob = response.read(MAX_BYTES + 1)
    if len(blob) > MAX_BYTES:
        raise ValueError("response limit exceeded")
    return validate(json.loads(blob), start, stop)


def page(day, rows):
    body = (
        f"# سابقهٔ پلاگین — {day.isoformat()} (UTC)\n\n"
        "منشأ: گزارش فقط‌خواندنی کنسول سرورنت، بر اساس روز ثبت عملیات.\n"
        "«خاتمهٔ پردازش» به معنی موفقیت نیست. این صفحه خودکار است؛ شرح و نتیجهٔ کار را در یادداشتی جداگانه بنویسید.\n\n"
        "| دسته | وضعیت | تعداد |\n|---|---|---:|\n"
    ) + "".join(f"| {CATEGORIES[c]} | {STATES[s]} | {n} |\n" for c, s, n in sorted(rows))
    encoded = body.encode()
    return b"<!-- servernet-brain-audit-v1 " + hashlib.sha256(encoded).hexdigest().encode() + b" -->\n" + encoded


def is_managed(blob):
    first, _, body = blob.partition(b"\n")
    return first == b"<!-- servernet-brain-audit-v1 " + hashlib.sha256(body).hexdigest().encode() + b" -->"


def safe_dir(path):
    info = path.lstat()
    if (path.resolve(strict=True) != path or not stat.S_ISDIR(info.st_mode)
            or info.st_uid != os.getuid() or info.st_mode & 0o022):
        raise ValueError("unsafe journal directory")


def write_page(root, day, data):
    name = root / (day.isoformat() + ".md")
    existing = None
    try:
        fd = os.open(name, os.O_RDONLY | os.O_NOFOLLOW)
    except FileNotFoundError:
        pass
    else:
        with os.fdopen(fd, "rb") as f:
            info = os.fstat(f.fileno())
            if (not stat.S_ISREG(info.st_mode) or info.st_uid != os.getuid()
                    or info.st_mode & 0o022 or info.st_size > MAX_BYTES):
                raise ValueError("unsafe journal page")
            existing = f.read(MAX_BYTES+1)
        if existing == data:
            return False
        if not is_managed(existing):
            raise ValueError("journal page was edited; no overwrite")
    fd, tmp = tempfile.mkstemp(prefix=".sync-", dir=root)
    try:
        with os.fdopen(fd, "wb") as f:
            f.write(data)
            f.flush()
            os.fsync(f.fileno())
        if existing is None:
            os.link(tmp, name)
        else:
            os.replace(tmp, name)
        # Persist the directory update as well as the file contents.
        dir_fd = os.open(root, os.O_RDONLY | os.O_DIRECTORY)
        try:
            os.fsync(dir_fd)
        finally:
            os.close(dir_fd)
    finally:
        Path(tmp).unlink(missing_ok=True)
    return True


def sync(credential, workspace, start, stop, dry_run=False, *, fetcher):
    token = secret(credential)
    # At most 13 requests; keep an individual backfill below the route's throttle.
    if stop <= start or (stop-start).days > 180:
        raise ValueError("choose a backfill range of at most 180 days")
    safe_dir(workspace)
    root = workspace / "Plugin Audit"
    if not dry_run:
        root.mkdir(mode=0o750, exist_ok=True)
        safe_dir(root)
    observed, changed = 0, 0
    while start < stop:
        end = min(stop, start + timedelta(days=14))
        counts = fetcher(token, start, end)
        for day, rows in sorted(counts.items()):
            observed += 1
            if not dry_run:
                changed += write_page(root, day, page(day, rows))
        start = end
    return observed, changed


def main():
    cli = argparse.ArgumentParser()
    cli.add_argument("--credential", required=True, type=Path)
    cli.add_argument("--journal-root", required=True, type=Path)
    cli.add_argument("--endpoint", required=True)
    cli.add_argument("--first-date", required=True, type=date.fromisoformat)
    cli.add_argument("--from-date", type=date.fromisoformat)
    cli.add_argument("--to-date", type=date.fromisoformat)
    cli.add_argument("--dry-run", action="store_true")
    a = cli.parse_args()
    tomorrow = datetime.now(timezone.utc).date() + timedelta(days=1)
    stop = a.to_date or tomorrow
    start = a.from_date or max(a.first_date, stop-timedelta(days=14))
    if stop > tomorrow:
        cli.error("the end date cannot be in the future")
    if start < a.first_date:
        cli.error("the start date precedes the configured source history")
    try:
        endpoint = check_endpoint(a.endpoint)
        days, changed = sync(a.credential, a.journal_root, start, stop, a.dry_run,
                             fetcher=lambda token, first, last: fetch(endpoint, token, first, last))
    except Exception as exc:
        print(f"Brain audit stopped ({type(exc).__name__}).", file=sys.stderr)
        return 1
    print(f"Verified {days} day(s); updated {changed} page(s).")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
