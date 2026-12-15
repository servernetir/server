"""Read-only check of the public cloud guides. Run python3 scripts/check_cloud_guides.py."""
import json
from concurrent.futures import ThreadPoolExecutor
from urllib.parse import urljoin, urlsplit
from xml.etree import ElementTree

from check_blog_locales import BASE, LANGS, Page, fetch

API = "cloud-api-overview"
SCALE = "scaling-cloud-resources"
DELETE = "deleting-cloud-server-safely"
SSH = "ssh-keys-in-cloud-panel"
TARGETS = {API: (SCALE,), SCALE: (API,), DELETE: (API, SCALE), SSH: (API,)}
SPEC = BASE + "/en/developers/platform/openapi.json"


def url(locale, slug):
    prefix = "" if locale == "fa" else "/" + locale
    return BASE + prefix + "/docs/" + slug


class Guide(Page):
    def __init__(self):
        super().__init__()
        self.text = []
        self.asides = 0
        self.code = False
        self.samples = []

    def handle_starttag(self, tag, attrs):
        if tag == "aside":
            self.asides += 1
        if self.asides:
            return
        super().handle_starttag(tag, attrs)
        if self.body and tag == "code":
            self.samples.append("")
            self.code = True

    def handle_endtag(self, tag):
        if tag == "aside" and self.asides:
            self.asides -= 1
            return
        if self.asides:
            return
        if tag == "code":
            self.code = False
        super().handle_endtag(tag)

    def handle_data(self, data):
        if self.body and not self.asides:
            self.text.append(data)
            if self.code:
                self.samples[-1] += data


def validate(locale, slug, html, spec):
    target = url(locale, slug)
    doc = Guide()
    doc.feed(html)
    doc.close()
    if doc.lang != locale or doc.canonicals != [target]:
        raise ValueError(f"Incorrect locale or canonical on {target}")
    for lang in LANGS:
        if doc.alternates.get(lang) != [url(lang, slug)]:
            raise ValueError(f"Wrong alternate {lang} on {target}")
    actual = set()
    for href in doc.links:
        link = urlsplit(urljoin(target, href))
        if "/docs/" in link.path and link.path.rstrip("/").split("/")[-1] in TARGETS:
            actual.add(link._replace(query="", fragment="").geturl().rstrip("/"))
    expected = {url(locale, item) for item in TARGETS[slug]}
    if not expected <= actual or not actual <= {url(locale, item) for item in TARGETS}:
        raise ValueError(f"Missing or mislocalized guide links on {target}")
    text = " ".join(doc.text)
    if slug in (API, DELETE):
        if "/v1/instances" in text or "/v1/servers" in text:
            raise ValueError(f"Stale inventory example on {target}")
        if spec["servers"][0]["url"] not in text:
            raise ValueError(f"Missing documented base URL on {target}")
    if slug == API:
        routes = set()
        for item in doc.samples:
            if item.startswith(("GET /", "POST /")):
                method, path = item.split(" ", 1)
                path = path.split("?", 1)[0]
                if method.lower() not in spec["paths"].get(path, {}):
                    raise ValueError(f"Undocumented route {item} on {target}")
                routes.add((method, path))
        required = {(method.upper(), path) for path, operations in spec["paths"].items()
                    if path == "/cloud" or path.startswith(("/cloud/", "/operations/"))
                    for method in operations if method in ("get", "post")}
        if not required or not required <= routes:
            raise ValueError(f"Missing documented routes on {target}")
    return len(expected)


def main():
    spec = json.loads(fetch(SPEC))
    tree = ElementTree.fromstring(fetch(BASE + "/sitemaps/docs.xml"))
    sitemap = {entry.text for entry in tree.findall(".//{*}url/{*}loc")}
    pairs = [(locale, slug) for locale in LANGS for slug in TARGETS]
    missing = {url(*pair) for pair in pairs} - sitemap
    if missing:
        raise ValueError(f"Missing pages from sitemap: {sorted(missing)}")

    def check(pair):
        return validate(*pair, fetch(url(*pair)).decode("utf-8"), spec)

    with ThreadPoolExecutor(max_workers=4) as pool:
        count = sum(pool.map(check, pairs))
    print(f"Verified {len(pairs)} guides and {count} in-article links against the public contract")


if __name__ == "__main__":
    main()
