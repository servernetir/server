"""Read-only public smoke test. Run with python3 scripts/check_blog_locales.py."""
from concurrent.futures import ThreadPoolExecutor
from html.parser import HTMLParser
from urllib.parse import urljoin, urlsplit
from urllib.request import urlopen
from xml.etree import ElementTree

BASE = "https://servernet.cloud"
LANGS = ("fa", "en", "tr", "ru", "az", "fr", "ar")
SLOW = "diagnosing-slow-website"
DNS = "configuring-dns-for-new-site"
CACHE = "browser-caching-headers"
RUM = "measuring-real-user-performance"
LINKS = {SLOW: (DNS, CACHE, RUM), DNS: (SLOW, CACHE), CACHE: (SLOW, RUM), RUM: (SLOW, CACHE)}


def url(lang, slug):
    prefix = "" if lang == "fa" else "/" + lang
    return BASE + prefix + "/blog/" + slug


def fetch(target):
    with urlopen(target, timeout=20) as response:
        if response.status != 200 or response.geturl() != target:
            raise ValueError(f"Unexpected status or redirect for {target}")
        return response.read()


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.lang = None
        self.canonicals = []
        self.alternates = {}
        self.body = False
        self.links = set()

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        href = a.get("href") or ""
        rel = (a.get("rel") or "").split()
        if tag == "html":
            self.lang = a.get("lang")
        if tag == "link" and "canonical" in rel:
            self.canonicals.append(href)
        if tag == "link" and "alternate" in rel and a.get("hreflang"):
            self.alternates.setdefault(a["hreflang"], []).append(href)
        if tag == "article" and a.get("id") == "bp-article":
            self.body = True
        if self.body and tag == "a" and href:
            self.links.add(href)

    def handle_endtag(self, tag):
        if tag == "article":
            self.body = False


def validate(lang, slug, html):
    target = url(lang, slug)
    page = Page()
    page.feed(html)
    page.close()
    if page.lang != lang or page.canonicals != [target]:
        raise ValueError(f"Language or canonical mismatch on {target}")
    for other in LANGS:
        if page.alternates.get(other) != [url(other, slug)]:
            raise ValueError(f"Incorrect hreflang {other} on {target}")
    actual = set()
    for href in page.links:
        link = urlsplit(urljoin(target, href))
        if "/blog/" in link.path and link.path.rstrip("/").split("/")[-1] in LINKS:
            actual.add(link._replace(query="", fragment="").geturl().rstrip("/"))
    expected = {url(lang, item) for item in LINKS[slug]}
    if not expected <= actual or not actual <= {url(lang, item) for item in LINKS}:
        raise ValueError(f"Missing or mislocalized article links on {target}")
    return len(expected)


def check(pair):
    return validate(*pair, fetch(url(*pair)).decode("utf-8"))


def main():
    pages = [(lang, slug) for lang in LANGS for slug in LINKS]
    root = ElementTree.fromstring(fetch(BASE + "/sitemaps/blog.xml"))
    indexed = {node.text for node in root.findall(".//{*}url/{*}loc")}
    missing = {url(*pair) for pair in pages} - indexed
    if missing:
        raise ValueError(f"Missing sitemap entries: {sorted(missing)}")
    with ThreadPoolExecutor(max_workers=4) as pool:
        count = sum(pool.map(check, pages))
    print(f"Verified {len(pages)} pages and {count} in-article links")


if __name__ == "__main__":
    main()
