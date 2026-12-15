#!/usr/bin/env python3
"""Read-only multilingual SEO release smoke test for ServerNet public pages.
Does not query Google indexing or submit URLs. Run with Python 3.9+.
"""
import argparse
import collections
import concurrent.futures
import json
import re
import sys
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET
from html.parser import HTMLParser

LANGS = ("fa", "en", "tr", "ru", "az", "fr", "ar")
SECTIONS = ("products", "orders", "blog", "docs", "tools", "hardware", "ai", "pages")
DEFAULT_PATHS = ("/gpu", "/vps/hourly", "/webtools/jalali-converter", "/hosting/python",
                 "/cloud/n8n", "/contact")
AGENT = "ServerNet-SEO-Release-QA/1.0"


def normalized(url):
    parts = urllib.parse.urlsplit(url)
    return parts._replace(path=parts.path or "/").geturl()


def lang_for(url):
    parts = urllib.parse.urlsplit(url).path.strip("/").split("/")
    return parts[0] if parts[0] in LANGS[1:] else "fa"


def target(base, lang, path):
    return base.rstrip("/") + ("" if lang == "fa" else "/" + lang) + path


class Head(HTMLParser):
    def __init__(self):
        super().__init__()
        self.lang = ""
        self.canonicals = []
        self.alternates = {}
        self.robots = []
        self.title = ""
        self.in_title = False

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "html":
            self.lang = (a.get("lang") or "").lower()
        elif tag == "title":
            self.in_title = True
        elif tag == "link":
            rel = (a.get("rel") or "").lower().split()
            if "canonical" in rel:
                self.canonicals.append(a.get("href") or "")
            if "alternate" in rel and a.get("hreflang"):
                self.alternates.setdefault(a["hreflang"].lower(), []).append(a.get("href") or "")
        elif tag == "meta" and (a.get("name") or "").lower() in ("robots", "googlebot"):
            self.robots.append(a.get("content") or "")

    def handle_endtag(self, tag):
        if tag == "title":
            self.in_title = False

    def handle_data(self, data):
        if self.in_title:
            self.title += data


class DirectOnly(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def fetch(url, timeout):
    request = urllib.request.Request(url, headers={"User-Agent": AGENT})
    with urllib.request.build_opener(DirectOnly).open(request, timeout=timeout) as response:
        return response.status, response.geturl(), response.headers, response.read(12_000_000)


def sections(base, timeout):
    index = base + "/sitemap-index.xml"
    status, final, _, data = fetch(index, timeout)
    root = ET.fromstring(data)
    listed = [e.text.strip() for e in root.findall(".//{*}sitemap/{*}loc") if e.text]
    # Orders can be empty, in which case the controller omits that map.
    allowed = {base + "/sitemaps/" + s + ".xml": s for s in SECTIONS}
    if status != 200 or final != index or len(set(listed)) != len(listed) or not set(listed) <= set(allowed):
        raise ValueError("Unexpected sitemap index")
    active = [allowed[url] for url in listed]
    if set(SECTIONS) - set(active) - {"orders"}:
        raise ValueError("Missing public section")
    return active


def sitemap(base, section, timeout):
    url = base + "/sitemaps/" + section + ".xml"
    try:
        status, final, _, data = fetch(url, timeout)
        root = ET.fromstring(data)
        urls = [e.text.strip() for e in root.findall(".//{*}url/{*}loc") if e.text]
        host = urllib.parse.urlsplit(base).netloc
        errors = []
        if status != 200 or normalized(final) != normalized(url):
            errors.append("Sitemap response is not a direct 200")
        if not urls:
            errors.append("Empty or invalid URL sitemap")
        if any(urllib.parse.urlsplit(u).netloc != host or urllib.parse.urlsplit(u).scheme != "https"
               or "#" in u for u in urls):
            errors.append("Unexpected origin or fragment in sitemap")
        if len(set(urls)) != len(urls):
            errors.append("Duplicate URLs in sitemap")
        return {"section": section, "counts": dict(collections.Counter(map(lang_for, urls))),
                "total": len(urls), "errors": errors, "_urls": urls}
    except Exception as exc:
        return {"section": section, "errors": [str(exc)]}


def inspect(url, lang, timeout):
    result = {"url": url, "lang": lang, "errors": [], "warnings": []}
    try:
        status, final, headers, data = fetch(url, timeout)
        parser = Head()
        parser.feed(data.decode("utf-8", "replace"))
        errors = result["errors"]
        if status != 200 or normalized(final) != normalized(url):
            errors.append("Not a direct 200 response")
        if parser.lang.split("-")[0] != lang:
            errors.append("HTML language mismatch")
        if len(parser.canonicals) != 1 or normalized(parser.canonicals[0]) != normalized(url):
            errors.append("Missing, duplicate or non-self canonical")
        directives = " ".join(parser.robots + headers.get_all("X-Robots-Tag", [])).lower()
        if re.search(r"(?:^|[\s,:])(?:noindex|none)(?=$|[\s,])", directives):
            errors.append("Indexing prohibited")
        if not parser.title.strip():
            errors.append("Empty title")
        self_refs = parser.alternates.get(lang, [])
        if len(self_refs) != 1 or normalized(self_refs[0]) != normalized(url):
            errors.append("Missing or invalid self hreflang")
        result["alternates"] = parser.alternates
        result["title"] = parser.title.strip()
        result["missing_languages"] = sorted(set(LANGS) - set(parser.alternates))
        if result["missing_languages"]:
            result["warnings"].append("Incomplete translation cluster: check actual publication")
    except Exception as exc:
        result["errors"].append(str(exc))
    return result


def check_cluster(results):
    by_url = {normalized(r["url"]): r for r in results}
    def path(page):
        url_path = urllib.parse.urlsplit(page["url"]).path
        if page["lang"] == "fa":
            return url_path or "/"
        return url_path.removeprefix("/" + page["lang"]) or "/"

    for result in results:
        for lang, urls in result.get("alternates", {}).items():
            if lang not in LANGS:
                continue
            if len(urls) != 1:
                result["errors"].append("Duplicate hreflang: " + lang)
                continue
            peer = by_url.get(normalized(urls[0]))
            if peer is None or peer["lang"] != lang or path(peer) != path(result):
                result["errors"].append("Unexpected alternate target: " + lang)
            elif peer.get("alternates"):
                reverse = peer["alternates"].get(result["lang"], [])
                if normalized(result["url"]) not in map(normalized, reverse):
                    result["errors"].append("Non-reciprocal hreflang: " + lang)


def check_coverage(maps, pages):
    """Consume the private URL lists. Do not emit the entire sitemap in the JSON report."""
    owners = collections.defaultdict(set)
    complete = True
    for section in maps:
        if "_urls" not in section:
            complete = False
        for url in section.pop("_urls", []):
            owners[normalized(url)].add(section["section"])
    for section in maps:
        duplicates = sum(1 for names in owners.values() if len(names) > 1 and section["section"] in names)
        if duplicates:
            section["errors"].append(f"URLs repeated across sitemap sections: {duplicates}")
    for page in pages:
        names = sorted(owners.get(normalized(page["url"]), ()))
        page["sitemap_sections"] = names
        if not names and complete and not page["errors"]:
            page["errors"].append("Indexable page missing from sitemap")
        if page.get("missing_languages"):
            page["errors"].append("Missing hreflang: " + ", ".join(page["missing_languages"]))


def main():
    arg = argparse.ArgumentParser(description=__doc__)
    arg.add_argument("--base", default="https://servernet.cloud")
    arg.add_argument("--path", action="append", help="Canonical path without language prefix; repeatable")
    arg.add_argument("--timeout", type=float, default=10)
    arg.add_argument("--workers", type=int, choices=(1, 2, 3), default=2)
    args = arg.parse_args()
    base = args.base.rstrip("/")
    parts = urllib.parse.urlsplit(base)
    if parts.scheme != "https" or not parts.netloc or parts.username or parts.password or parts.path or parts.query or parts.fragment:
        arg.error("--base must be an HTTPS origin")
    paths = args.path or DEFAULT_PATHS
    if any(any(x in (".", "..") for x in p.split("/")) or not p.startswith("/") or p.startswith("//") or "?" in p or "#" in p for p in paths):
        arg.error("--path must be an absolute site path, without query or fragment")
    with concurrent.futures.ThreadPoolExecutor(max_workers=args.workers) as pool:
        maps = list(pool.map(lambda s: sitemap(base, s, args.timeout), sections(base, args.timeout)))
        jobs = [(target(base, lang, path), lang) for path in paths for lang in LANGS]
        pages = list(pool.map(lambda x: inspect(*x, args.timeout), jobs))
    check_cluster(pages)
    check_coverage(maps, pages)
    report = {"scope": "Live technical signals only; not Google index status", "sitemaps": maps, "pages": pages}
    print(json.dumps(report, ensure_ascii=False, indent=2))
    return 1 if any(x["errors"] for x in maps + pages) else 0


if __name__ == "__main__":
    sys.exit(main())
