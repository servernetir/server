"""One private Upload-Post profile, GET only. Never return user or provider strings."""

import argparse
import datetime
import http.client
import json
import os
import re
import stat
from pathlib import Path
from urllib.parse import quote, urlencode

CHANNELS = frozenset("instagram facebook youtube linkedin tiktok x threads bluesky".split())
MAX_BODY = 2 * 1024 * 1024
POSTS = 2
LIMIT = 25


class Unavailable(Exception):
    """Only locally defined reason codes may leave the adapter."""


def settings(path):
    path = Path(path)
    if not path.is_absolute() or path.resolve(strict=True) != path:
        raise ValueError()
    parent = path.parent.stat()
    if parent.st_uid != os.geteuid() or stat.S_IMODE(parent.st_mode) != 0o700:
        raise ValueError()
    fd = os.open(path, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK)
    try:
        info = os.fstat(fd)
        if (not stat.S_ISREG(info.st_mode) or info.st_uid != os.geteuid() or
                stat.S_IMODE(info.st_mode) not in (0o400, 0o600) or info.st_nlink != 1):
            raise ValueError()
        raw = os.read(fd, 8193)
        if len(raw) > 8192:
            raise ValueError()
        cfg = json.loads(raw)
    finally:
        os.close(fd)
    if not isinstance(cfg, dict) or set(cfg) - {"api_key", "profile", "channels", "linkedin_page"}:
        raise ValueError()
    channels = cfg.get("channels")
    if (not isinstance(channels, list) or not channels or len(set(channels)) != len(channels)
            or not set(channels) <= CHANNELS or not re.fullmatch(r"[!-~]{1,2048}", cfg["api_key"])
            or not re.fullmatch(r"[a-zA-Z0-9_@-]{1,128}", cfg["profile"])
            or ("linkedin" in channels and not re.fullmatch(r"[0-9]{1,32}", cfg["linkedin_page"]))):
        raise ValueError()
    return cfg


def get(key, path, **params):
    # Fixed origin, verified TLS, no redirect following, no proxy/environment key discovery.
    client = http.client.HTTPSConnection("api.upload-post.com", timeout=8)
    try:
        query = "?" + urlencode(params) if params else ""
        client.request("GET", "/api/uploadposts/" + path + query,
                       headers={"Authorization": "Apikey " + key, "Accept": "application/json"})
        response = client.getresponse()
        if response.status != 200:
            reason = {401: "unauthorized", 403: "denied", 429: "rate_limited"}
            raise Unavailable(reason.get(response.status, "http_error"))
        raw = response.read(MAX_BODY + 1)
        if len(raw) > MAX_BODY:
            raise Unavailable("oversize")
        data = json.loads(raw)
        if not isinstance(data, dict) or data.get("success") is not True:
            raise Unavailable("bad_response")
        if data.get("from_snapshot"):
            raise Unavailable("snapshot")
        return data
    except (OSError, http.client.HTTPException, ValueError, RecursionError):
        raise Unavailable("read_failed") from None
    finally:
        client.close()


def items(data, field, limit):
    rows = data.get(field)
    if not isinstance(rows, list) or any(not isinstance(x, dict) or not x for x in rows[:limit]):
        raise Unavailable("bad_response")
    return rows[:limit]


def youtube(read):
    public = read("youtube/comments", scope="channel", moderation_status="published", max_results=LIMIT)
    rows = items(public, "items", LIMIT)
    if any(not isinstance(c.get("snippet"), dict) for c in rows):
        raise Unavailable("bad_response")
    snippets = [c["snippet"] for c in rows]
    known = [s for s in snippets if type(s.get("canReply")) is bool and
             type(s.get("totalReplyCount")) is int and s["totalReplyCount"] >= 0]
    held = read("youtube/comments", scope="channel", moderation_status="heldForReview", max_results=LIMIT)
    return {
        "published_sample": len(rows),
        "reply_status_known": len(known),
        "replyable_with_zero_replies": sum(s["canReply"] and s["totalReplyCount"] == 0 for s in known),
        "held_for_review_sample": len(items(held, "items", LIMIT)),
        "more_indicated": bool(public.get("next_page_token") or held.get("next_page_token")),
    }


def recent(read, channel, cfg):
    extra = {"page_urn": cfg["linkedin_page"]} if channel == "linkedin" else {}
    media = read("media", platform=channel, limit=POSTS, **extra)
    posts = items(media, "media", POSTS)
    ids = set()
    counts = []
    more = bool((media.get("pagination") or {}).get("has_more"))
    for post in posts:
        post_id = post.get("id")
        if type(post_id) not in (int, str) or not 1 <= len(str(post_id)) <= 512:
            raise Unavailable("bad_response")
        if str(post_id) in ids:
            continue
        ids.add(str(post_id))
        data = read("comments", platform=channel, post_id=str(post_id), limit=LIMIT)
        counts.append(len(items(data, "comments", LIMIT)))
        more |= bool((data.get("pagination") or {}).get("has_next"))
    return {"posts_sampled": len(counts), "posts_with_comments": sum(c > 0 for c in counts),
            "comments_sampled": sum(counts), "more_indicated": more}


def collect(cfg):
    name = cfg["profile"]
    data = get(cfg["api_key"], "users/" + quote(name, safe=""))
    profile = data.get("profile")
    if (not isinstance(profile, dict) or profile.get("username") != name
            or not isinstance(profile.get("social_accounts"), dict)):
        raise Unavailable("profile_mismatch")
    accounts = profile["social_accounts"]

    def read(path, **params):
        return get(cfg["api_key"], path, user=name, **params)

    channels = {}
    stopped = False
    for channel in cfg["channels"]:
        entry = channels[channel] = {}
        account = accounts.get(channel)
        if channel not in accounts:
            entry["state"] = "not_reported"
        elif account is None:
            entry["state"] = "not_linked"
        elif not isinstance(account, dict) or not account:
            entry["state"] = "bad_response"
        elif account.get("reauth_required"):
            entry["state"] = "reauth_required"
        elif channel == "tiktok" and (not isinstance(account.get("capabilities"), list)
                                      or "comments" not in account["capabilities"]):
            entry["state"] = "comments_capability_missing"
        elif stopped:
            entry["state"] = "skipped"
        else:
            try:
                sample = youtube(read) if channel == "youtube" else recent(read, channel, cfg)
                entry.update(state="sampled", **sample)
            except Unavailable as issue:
                entry["state"] = issue.args[0]
                stopped = entry["state"] in {"rate_limited", "unauthorized"}
            except (TypeError, AttributeError, ValueError):
                entry["state"] = "bad_response"
    ok = sum(c["state"] == "sampled" for c in channels.values())
    return {"state": "sampled" if ok == len(channels) else "partial",
            "checked_utc": datetime.datetime.now(datetime.timezone.utc).isoformat(timespec="seconds"),
            "channels_sampled": ok, "channels_needing_review": len(channels) - ok, "channels": channels}


def brief_for_nila(report):
    """Fixed labels and bounded sample counts only. No verbatim provider data."""
    labels = {"instagram": "اینستاگرام", "facebook": "فیسبوک", "linkedin": "صفحهٔ لینکدین",
              "youtube": "یوتیوب", "x": "ایکس", "tiktok": "تیک‌تاک", "threads": "تردز", "bluesky": "بلواسکای"}
    parts = []
    def number(row, field, limit):
        v = row[field]
        if type(v) is not int or not 0 <= v <= limit:
            raise ValueError()
        return v
    for network, row in sorted(report["channels"].items()):
        if network not in labels or row.get("state") != "sampled":
            continue
        if network == "youtube":
            held = number(row, "held_for_review_sample", LIMIT)
            empty = number(row, "replyable_with_zero_replies", LIMIT)
            if held or empty:
                parts.append(f"یوتیوب {held} در انتظار بازبینی و {empty} قابل پاسخ بدون پاسخ")
        else:
            posts = number(row, "posts_sampled", POSTS)
            total = number(row, "comments_sampled", posts * LIMIT)
            if total:
                parts.append(f"{labels[network]} {total} نظر در {posts} پست")
    if not parts:
        return None
    return ("نمونهٔ محدود دیدگاه‌ها از حساب سازمانی، " + "، ".join(parts) +
            ". از حجم نمونه، خوانده شدن یا پاسخ تیم را نتیجه نگیر. متن نظرات در دسترس نیست. "
            "یک اولویت برای بازبینی در شبکه و یک نمونه پاسخ فرضی مرتبط با خدمات پیشنهاد بده. "
            "فقط پیش‌نویس داخلی. هیچ ارسال یا تعاملی انجام نده.")


def offer(report, directory):
    """Opt-in one internal task per Tehran calendar day. Unknown results block new offers."""
    import subprocess
    import sys
    import uuid
    from zoneinfo import ZoneInfo
    brief = brief_for_nila(report)
    if not brief:
        return "no_action"
    now = datetime.datetime.now(ZoneInfo("Asia/Tehran"))
    if not 0 <= (now - datetime.datetime.fromisoformat(report["checked_utc"])).total_seconds() <= 300:
        return "stale"
    marker = directory / "nila-offer.pending"
    done = directory / ("nila-offer-" + now.date().isoformat() + ".done")
    if done.exists():
        return "already_offered"
    request = str(uuid.uuid4())
    try:
        fd = os.open(marker, os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW | os.O_WRONLY, 0o600)
    except FileExistsError:
        return "review_required"
    with os.fdopen(fd, "w") as out:
        out.write(request + "\n")
        out.flush()
        os.fsync(out.fileno())
    if done.exists():
        marker.unlink()
        return "already_offered"
    bridge = Path(__file__).resolve().parents[1] / "bridge.py"
    try:
        response = subprocess.run([sys.executable, "-IB", str(bridge), "dispatch", "social", request],
                                  input=brief.encode(), stdout=subprocess.PIPE, stderr=subprocess.DEVNULL,
                                  timeout=25, check=True)
        result = json.loads(response.stdout)
        if (not isinstance(result, dict) or result.get("request_id") != request
                or not re.fullmatch("[0-9a-f]{24}", result.get("id", ""))):
            return "review_required"
        os.replace(marker, done)
        return "queued"
    except (OSError, ValueError, TypeError, RecursionError, subprocess.SubprocessError):
        return "review_required"


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--settings", required=True, help="Absolute path of a private JSON file")
    parser.add_argument("--offer-to-nila", action="store_true", help="Submit one internal brief through the installed Araz bridge")
    args = parser.parse_args()
    try:
        result = collect(settings(args.settings))
        if args.offer_to_nila:
            try:
                result["offer"] = offer(result, Path(args.settings).parent)
            except (OSError, ValueError, TypeError, KeyError):
                result["offer"] = "review_required"
    except Unavailable as issue:
        result = {"state": "unavailable", "reason": issue.args[0]}
    except (ValueError, KeyError, TypeError, OSError, RecursionError):
        result = {"state": "unavailable", "reason": "invalid_settings"}
    print(json.dumps(result, separators=(",", ":"), sort_keys=True))
    if result.get("offer") in ("review_required", "stale"):
        return 3
    return {"sampled": 0, "partial": 2, "unavailable": 1}[result["state"]]


if __name__ == "__main__":
    raise SystemExit(main())
