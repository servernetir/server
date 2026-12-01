#!/usr/bin/env python3
"""Write a minimized support snapshot or an explicit private project receipt."""
import argparse
import base64
from datetime import date, datetime, timedelta, timezone
import hashlib
import json
import os
from pathlib import Path
import re
import stat
import sys
import tempfile
import unicodedata

TOPICS = {
    "account_and_identity": ("حساب و هویت", "وضعیت احراز را از نتیجهٔ ثبت‌شده بررسی کن؛ اطلاعات هویتی را بازنشر نکن."),
    "application": ("برنامه و میزبانی", "سلامت میزبان، listener و رفتار برنامه را جدا بررسی کن."),
    "billing_and_documents": ("صورتحساب و اسناد", "پرداخت، صدور فاکتور و ثبت مالیاتی را جدا تطبیق بده."),
    "dns": ("DNS", "delegation، رکورد authoritative و کش را جدا بررسی کن؛ زمان تغییر را ثبت کن."),
    "mail": ("ایمیل", "پذیرش SMTP و تحویل نهایی را با رخداد همان پیام جدا بسنج."),
    "network": ("شبکه", "فایروال زیرساخت، فایروال مهمان و مسیر واقعی مشتری را جدا بررسی کن."),
    "php_runtime": ("اجرای PHP", "نسخهٔ واقعی و تنظیم مؤثر همان SAPI را بررسی کن؛ نصب قبلی کافی نیست."),
    "sales_and_selection": ("انتخاب سرویس", "نیاز مشتری را با قیمت و ظرفیت امروز تطبیق بده؛ قیمت تاریخی ملاک سفارش نیست."),
    "wallet_and_suspension": ("اعتبار و تعلیق", "مانده، ذخیره و اعتبار آزاد را جدا کن؛ علت را از رویداد همان سرویس بخوان."),
}
OUTCOMES = {
    "awaiting_customer_confirmation": "منتظر تأیید مشتری",
    "customer_reports_continuing": "مشتری ادامهٔ مشکل را گزارش کرد",
    "customer_confirmed_report": "مشتری رفع را تأیید کرد",
    "no_explicit_outcome": "نتیجهٔ صریح ثبت نشده",
    "staff_closed_unconfirmed": "کارشناس بست؛ تأیید مشتری ندارد",
}
TECHNIQUES = {
    "total_reserved_available_credit_distinguished": "تفکیک کل مانده از ذخیره و اعتبار قابل‌مصرف",
    "topup_does_not_clear_recorded_hold": "شارژ لزوماً نگهداشت ثبت‌شده را رفع نمی‌کند",
    "staff_reported_infrastructure_permission": "کارشناس مجاز بودن مسیر زیرساخت را گزارش کرده است",
    "guest_verification_remains_separate": "تست مهمان جدا از قواعد شبکه لازم است",
    "staff_reported_dns_change": "کارشناس تغییر DNS را گزارش کرده است",
    "staff_reported_php_change_requires_current_runtime_check": "تغییر PHP گزارش شده؛ Runtime جاری جدا بررسی شود",
}
PREFIX = b"<!-- servernet-brain-knowledge-v1 "
STAMP = re.compile(r"[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z")
PRIVATE = re.compile(r"https?[:/]|www\.|[\w.+-]+@[\w.-]+\.[a-z]{2,}|(?:\d{1,3}\.){3}\d{1,3}|"
                     r"\b[a-f0-9]{0,4}::[a-f0-9:]*\b|\d(?:[ -]?\d){8,}|"
                     r"password|passwd|authorization|bearer|private[ _-]?key|api[ _-]?key|secret|"
                     r"رمز\s*(?:عبور|ورود)|کلید\s*خصوصی|توکن\s*دسترسی", re.I)


def exact(value, keys):
    if not isinstance(value, dict) or set(value) != set(keys):
        raise ValueError("unexpected envelope")


def validate_stamp(t, now):
    if not isinstance(t, str) or not STAMP.fullmatch(t):
        raise ValueError("invalid timestamp")
    parsed = datetime.fromisoformat(t[:-1] + "+00:00")
    if not now - timedelta(hours=48) <= parsed <= now + timedelta(minutes=5):
        raise ValueError("snapshot is stale")
    return parsed


def counts(values, allowed, limit):
    if not isinstance(values, dict) or any(k not in allowed or type(n) is not int or not 1 <= n <= limit
                                          for k, n in values.items()):
        raise ValueError("unapproved dimension or count")
    return values


def support_page(obj, now):
    exact(obj, ("schema", "as_of", "cases", "topics", "outcomes", "techniques"))
    if type(obj["schema"]) is not int or obj["schema"] != 1 or type(obj["cases"]) is not int or not 1 <= obj["cases"] <= 100000:
        raise ValueError("unexpected snapshot scope")
    stamp = validate_stamp(obj["as_of"], now)
    topic = counts(obj["topics"], TOPICS, obj["cases"])
    outcome = counts(obj["outcomes"], OUTCOMES, obj["cases"])
    techniques = counts(obj["techniques"], TECHNIQUES, obj["cases"])
    if sum(outcome.values()) != obj["cases"]:
        raise ValueError("incorrect coverage")
    body = (f"# درس‌های پشتیبانی — {stamp.date()} (UTC)\n\n"
            f"منشأ: حافظهٔ طبقه‌بندی‌شدهٔ آراز · زمان منبع: {obj['as_of']} · نمونه‌ها: {obj['cases']}\n\n"
            "نمونه یعنی تبادل بررسی‌شده، نه مشتری یا تیکت یکتا. موضوع‌ها می‌توانند هم‌پوشانی داشته باشند.\n\n"
            "## نتیجهٔ گزارش‌شده\n\n")
    body += "".join(f"- {label}: {outcome.get(k, 0)}\n" for k, label in OUTCOMES.items())
    body += "\n## موضوع و روش بررسی\n\n"
    body += "".join(f"- **{TOPICS[k][0]} ({n}):** {TOPICS[k][1]}\n" for k, n in sorted(topic.items()))
    body += "\n## روش‌های پرتکرار در پاسخ‌ها\n\n"
    body += "".join(f"- {TECHNIQUES[k]}: {n}\n" for k, n in sorted(techniques.items()))
    body += "\nاین مرجع آموزشی است؛ علت جاری را اثبات نمی‌کند و مجوز اجرا یا ارسال پاسخ نیست.\n"
    return "Support Lessons", f"{stamp.date()}.md", obj["as_of"], body


def clean(value, size):
    if (not isinstance(value, str) or not 1 <= len(value) <= size or value != value.strip()
            or any(ch != "\u200c" and unicodedata.category(ch)[0] == "C" for ch in value)
            or any(ch in value for ch in "\\<>[]{}\x60|!#$%") or PRIVATE.search(value)):
        raise ValueError("receipt requires manual sanitization")
    return value


def work_page(obj, now):
    exact(obj, ("schema", "date", "slug", "title", "decision", "evidence", "next_step"))
    if type(obj["schema"]) is not int or obj["schema"] != 1 or not isinstance(obj["date"], str):
        raise ValueError("invalid receipt")
    d = date.fromisoformat(obj["date"])
    if d.isoformat() != obj["date"] or not now.date()-timedelta(days=30) <= d <= now.date()+timedelta(days=1):
        raise ValueError("invalid receipt date")
    name = obj["slug"]
    if not isinstance(name, str) or not re.fullmatch(r"[a-z0-9]+(?:-[a-z0-9]+){0,7}", name) or len(name) > 60:
        raise ValueError("invalid receipt slug")
    title = clean(obj["title"], 110)
    parts = [(label, clean(obj[key], 400)) for key, label in
             (("decision", "تصمیم یا تغییر"), ("evidence", "شاهد و نتیجه"), ("next_step", "قدم بعد"))]
    body = f"# {title}\n\nمنشأ: گزارش منتخب یک نشست کاری ServerNet · {d}\n\n"
    body += "".join(f"- **{label}:** {value}\n" for label, value in parts)
    return "Work Receipts", f"{d} - {name}.md", d.isoformat()+"T00:00:00Z", body


def safe_dir(path):
    s = path.lstat()
    if (path.resolve(strict=True) != path or not stat.S_ISDIR(s.st_mode)
            or s.st_uid != os.getuid() or s.st_mode & 0o022):
        raise ValueError("unsafe journal directory")


def read(path):
    try:
        fd = os.open(path, os.O_RDONLY | os.O_NONBLOCK | os.O_NOFOLLOW)
    except FileNotFoundError:
        return None
    with os.fdopen(fd, "rb") as f:
        s = os.fstat(f.fileno())
        if not stat.S_ISREG(s.st_mode) or s.st_uid != os.getuid() or s.st_mode & 0o077 or s.st_size > 16384:
            raise ValueError("unsafe journal page")
        return f.read(16385)


def valid_marker(data):
    first, end, body = data.partition(b"\n")
    m = re.fullmatch(re.escape(PREFIX)+rb"([a-f0-9]{64}) ([0-9TZ:-]{20}) -->", first)
    return (m.group(2).decode() if end and m and
            m.group(1).decode() == hashlib.sha256(body).hexdigest() else None)


def publish(kind, obj, workspace, now, dry=False):
    folder, name, stamp, body = (support_page if kind == "support" else work_page)(obj, now)
    raw = body.encode()
    data = PREFIX + hashlib.sha256(raw).hexdigest().encode() + b" " + stamp.encode() + b" -->\n" + raw
    safe_dir(workspace)
    if dry:
        return "validated"
    dest = workspace / folder
    dest.mkdir(mode=0o750, exist_ok=True)
    safe_dir(dest)
    name = dest / name
    before = read(name)
    if before == data:
        return "unchanged"
    if before is not None:
        old = valid_marker(before)
        if kind != "support" or not old or old >= stamp:
            raise ValueError("existing or newer page preserved")
    fd, path = tempfile.mkstemp(prefix=".knowledge-", dir=dest)
    try:
        with os.fdopen(fd, "wb") as w:
            w.write(data)
            w.flush()
            os.fsync(w.fileno())
        if before is None:
            os.link(path, name)
        else:
            if read(name) != before:
                raise ValueError("page changed while writing")
            os.replace(path, name)
        dd = os.open(dest, os.O_RDONLY | os.O_DIRECTORY)
        try:
            os.fsync(dd)
        finally:
            os.close(dd)
    finally:
        Path(path).unlink(missing_ok=True)
    return "written"


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--journal-root", required=True, type=Path)
    parser.add_argument("--kind", required=True, choices=["work", "support"])
    parser.add_argument("--data-base64", required=True)
    parser.add_argument("--dry-run", action="store_true")
    args = parser.parse_args()
    try:
        if len(args.data_base64) > 10924:
            raise ValueError("input too large")
        data = base64.b64decode(args.data_base64, validate=True)
        if len(data) > 8192:
            raise ValueError("input too large")
        print("brain_knowledge=" + publish(args.kind, json.loads(data), args.journal_root,
                                           datetime.now(timezone.utc), args.dry_run))
    except Exception as e:
        print("brain_knowledge_rejected=" + type(e).__name__, file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
