"""Offline regression fixtures for check_blog_locales.py."""
import unittest

from check_blog_locales import CACHE, DNS, LANGS, RUM, SLOW, url, validate


def fixture(lang):
    links = "".join(f'<link rel="alternate" hreflang="{other}" href="{url(other, SLOW)}">' for other in LANGS)
    body = "".join(f'<a href="{url(lang, item)}">Read</a>' for item in (DNS, CACHE, RUM))
    return (f'<html lang="{lang}"><head><link rel="canonical" href="{url(lang, SLOW)}">'
            f'{links}</head><body><article id="bp-article">{body}</article></body></html>')


class BlogLocalesTest(unittest.TestCase):
    def test_root_and_prefixed_links(self):
        for lang in LANGS:
            html = fixture(lang).replace('a href="https://servernet.cloud/', 'a href="/')
            self.assertEqual(validate(lang, SLOW, html), 3)

    def test_navigation_cannot_mask_an_english_fallback(self):
        original = url("fr", DNS)
        html = fixture("fr").replace(original, url("en", DNS)) + f'<a href="{original}">Card</a>'
        with self.assertRaisesRegex(ValueError, "article links"):
            validate("fr", SLOW, html)

    def test_alternate_must_match_the_article(self):
        html = fixture("ar").replace(url("az", SLOW), url("az", DNS))
        with self.assertRaisesRegex(ValueError, "hreflang az"):
            validate("ar", SLOW, html)

    def test_reject_duplicate_canonical(self):
        html = fixture("ru") + f'<link rel="canonical" href="{url("ru", SLOW)}">'
        with self.assertRaisesRegex(ValueError, "canonical"):
            validate("ru", SLOW, html)


if __name__ == "__main__":
    unittest.main()
