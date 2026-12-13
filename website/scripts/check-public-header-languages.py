"""Read-only public navigation acceptance. Run manually after the approved release."""
from html.parser import HTMLParser
from urllib.request import urlopen


class Header(HTMLParser):
    def __init__(self):
        super().__init__()
        self.layout = None
        self.links = {"desktop": {}, "mobile": {}}
        self.anchor = None
        self.language = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        ident = attrs.get("id")
        classes = attrs.get("class", "").split()
        if tag == "html":
            self.language = attrs.get("lang"), attrs.get("dir")
        if ident in ("desktop-nav", "menu-products"):
            self.layout = "desktop"
        elif ident == "drawer-backdrop" or "drawer-foot" in classes:
            self.layout = None
        elif "drawer-body" in classes:
            self.layout = "mobile"
        if tag == "a" and self.layout:
            href = attrs.get("href", "")
            self.anchor = [] if href.startswith("https://servernet.cloud/") else None
            if self.anchor is not None:
                self.links[self.layout].setdefault(href, []).append(self.anchor)

    def handle_data(self, data):
        if self.anchor is not None:
            self.anchor.append(data)

    def handle_endtag(self, tag):
        if tag == "a":
            self.anchor = None
        if tag == "nav" and self.layout == "desktop":
            self.layout = None


def verify(locale, gateway):
    base = "https://servernet.cloud" + ("" if locale == "fa" else "/" + locale)
    target = base + "/solutions"
    page = Header()
    with urlopen(target, timeout=15) as result:
        if result.status != 200 or result.geturl() != target:
            raise ValueError(target)
        page.feed(result.read().decode("utf-8"))
    if page.language != (locale, "rtl" if locale in ("fa", "ar") else "ltr"):
        raise ValueError((locale, page.language))
    for layout, links in page.links.items():
        labels = ["".join(parts).strip() for parts in links.get(base + "/ai", [])]
        if labels != [gateway] or len(links.get(target, [])) != 1:
            raise ValueError((locale, layout, "gateway or solutions link"))
        if any(not url.startswith(base + "/") for url in links):
            raise ValueError((locale, layout, "foreign destination"))
    if page.links["desktop"].keys() != page.links["mobile"].keys():
        raise ValueError((locale, "different menu destinations"))
    print(locale, len(page.links["desktop"]), "shared destinations")


if __name__ == "__main__":
    for language, label in {"fa":"درگاه هوش مصنوعی","en":"AI Gateway","tr":"Yapay zekâ geçidi","ru":"ИИ-шлюз","az":"Süni intellekt şlüzü","fr":"Passerelle IA","ar":"بوابة الذكاء الاصطناعي"}.items():
        verify(language, label)
