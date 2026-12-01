#!/usr/bin/env python3
"""Index only public GitHub commit references in a private Brain workspace."""
import argparse
from collections import defaultdict
from datetime import datetime, time, timedelta, timezone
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

MAX_BODY = 4 * 1024 * 1024
MAX_PAGE = 128 * 1024
PER_PAGE = 100
MAX_PAGES = 16
API_ROOT = "https://api.github.com/repos/"
SHA = re.compile(r"[0-9a-f]{40}")
STAMP = re.compile(r"[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z")
REPO = re.compile(r"[A-Za-z0-9][A-Za-z0-9-]{0,38}/[A-Za-z0-9_][A-Za-z0-9_.-]{0,99}")
MARKER = b"<!-- servernet-brain-github-v1 "
BRANCH = "develop"


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        raise ValueError("redirect refused")


def public_request(repository, params):
    if not REPO.fullmatch(repository):
        raise ValueError("invalid repository")
    url = API_ROOT + repository + "/commits?" + urlencode(params)
    opener = build_opener(ProxyHandler({}), HTTPSHandler(context=ssl.create_default_context()), NoRedirect())
    headers = {
        "Accept": "application/vnd.github+json",
        "User-Agent": "ServerNet-Brain-Public-Commit-Index/1",
    }
    with opener.open(Request(url, headers=headers), timeout=10) as res:
        if res.status != 200 or res.headers.get_content_type() != "application/json":
            raise ValueError("unexpected GitHub response")
        raw = res.read(MAX_BODY + 1)
        follow = any(re.search(r';\s*rel="next"(?:\s*;|\s*$)', value)
                     for line in res.headers.get_all("Link", [])
                     for value in line.split(","))
    if len(raw) > MAX_BODY:
        raise ValueError("GitHub response exceeds limit")
    return json.loads(raw), follow


def sha(value):
    if not isinstance(value, str) or not SHA.fullmatch(value):
        raise ValueError("invalid commit reference")
    return value


def utc_timestamp(value):
    if not isinstance(value, str) or not STAMP.fullmatch(value):
        raise ValueError("invalid committer date")
    return datetime.fromisoformat(value[:-1] + "+00:00")


def stamp(value):
    return value.isoformat(timespec="seconds").replace("+00:00", "Z")


def collect(repository, start, stop, request=public_request):
    latest, _ = request(repository, {"sha": BRANCH, "per_page": 1})
    if not isinstance(latest, list) or len(latest) != 1 or not isinstance(latest[0], dict):
        raise ValueError("unexpected branch head")
    head = sha(latest[0]["sha"])
    result, seen = defaultdict(list), set()
    begin = datetime.combine(start, time.min, timezone.utc)
    end = datetime.combine(stop, time.min, timezone.utc)
    for page in range(1, MAX_PAGES + 1):
        params = {"sha": head, "per_page": PER_PAGE, "page": page,
                  "since": stamp(begin - timedelta(seconds=1)), "until": stamp(end)}
        rows, more = request(repository, params)
        if not isinstance(rows, list) or len(rows) > PER_PAGE or (not rows and more):
            raise ValueError("unexpected commit page")
        for item in rows:
            ref = sha(item["sha"])
            instant = utc_timestamp(item["commit"]["committer"]["date"])
            if ref in seen:
                raise ValueError("duplicate commit")
            seen.add(ref)
            if begin <= instant < end:
                result[instant.date()].append((instant, ref))
        if not more:
            return head, result
    raise ValueError("incomplete GitHub pagination; journal unchanged")


def page_bytes(repository, day, entries):
    body = (f"# تغییرات GitHub — {day.isoformat()} (UTC)\n\n"
            f"مخزن عمومی: `{repository}` · شاخهٔ `{BRANCH}` · تعداد کامیت: {len(entries)}\n\n"
            "این فهرست نشان‌دهندهٔ تاریخچهٔ Git است، نه تأیید انتشار روی سایت.\n\n")
    for instant, ref in sorted(entries):
        body += (f"- `{instant:%H:%M:%S}` — [`{ref[:12]}`]"
                 f"(https://github.com/{repository}/commit/{ref})\n")
    data = body.encode()
    return MARKER + hashlib.sha256(data).hexdigest().encode() + b" -->\n" + data


def safe_dir(path):
    info = path.lstat()
    if (path.resolve(strict=True) != path or not stat.S_ISDIR(info.st_mode)
            or info.st_uid != os.getuid() or info.st_mode & 0o022):
        raise ValueError("unsafe journal directory")


def read_page(path):
    try:
        fd = os.open(path, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK)
    except FileNotFoundError:
        return None
    with os.fdopen(fd, "rb") as f:
        info = os.fstat(f.fileno())
        if (not stat.S_ISREG(info.st_mode) or info.st_uid != os.getuid()
                or info.st_mode & 0o022 or info.st_size > MAX_PAGE):
            raise ValueError("unsafe journal page")
        data = f.read(MAX_PAGE + 1)
        if len(data) > MAX_PAGE:
            raise ValueError("journal page exceeds limit")
        return data


def managed(data):
    first, newline, body = data.partition(b"\n")
    return bool(newline) and first == MARKER + hashlib.sha256(body).hexdigest().encode() + b" -->"


def save_page(root, name, before, data):
    fd, tmp = tempfile.mkstemp(prefix=".github-index-", dir=root)
    try:
        with os.fdopen(fd, "wb") as f:
            f.write(data)
            f.flush()
            os.fsync(f.fileno())
        if before is None:
            os.link(tmp, name)
        else:
            if read_page(name) != before:
                raise ValueError("journal page changed during sync")
            os.replace(tmp, name)
        dir_fd = os.open(root, os.O_RDONLY | os.O_DIRECTORY)
        try:
            os.fsync(dir_fd)
        finally:
            os.close(dir_fd)
    finally:
        Path(tmp).unlink(missing_ok=True)


def sync(repository, workspace, start, stop, dry_run=False, *, request=public_request):
    if not REPO.fullmatch(repository) or not 1 <= (stop-start).days <= 14:
        raise ValueError("invalid source or date window")
    safe_dir(workspace)
    head, days = collect(repository, start, stop, request)
    count = sum(map(len, days.values()))
    if dry_run or not count:
        return head, len(days), count, 0
    root = workspace / "GitHub Develop"
    root.mkdir(mode=0o750, exist_ok=True)
    safe_dir(root)
    jobs = []
    for day, entries in sorted(days.items()):
        name = root / (day.isoformat()+".md")
        data = page_bytes(repository, day, entries)
        before = read_page(name)
        if before == data:
            continue
        if before is not None and not managed(before):
            raise ValueError("hand-edited page; no write")
        jobs.append((name, before, data))
    for job in jobs:
        save_page(root, *job)
    return head, len(days), count, len(jobs)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--repository", required=True)
    parser.add_argument("--journal-root", required=True, type=Path)
    parser.add_argument("--dry-run", action="store_true")
    args = parser.parse_args()
    tomorrow = datetime.now(timezone.utc).date()+timedelta(days=1)
    try:
        head, days, count, written = sync(args.repository, args.journal_root,
                                         tomorrow-timedelta(days=14), tomorrow, args.dry_run)
    except Exception as exc:
        # Never log a remote URL, response body, identity, or commit message.
        print(f"GitHub index stopped ({type(exc).__name__}).", file=sys.stderr)
        return 1
    print(f"Verified {days} day(s), {count} commit(s); updated {written} page(s); head {head}.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
