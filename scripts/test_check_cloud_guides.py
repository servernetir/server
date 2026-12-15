"""Offline regression fixtures for check_cloud_guides.py."""
import unittest

from check_cloud_guides import API, LANGS, SCALE, url, validate

BASE_URL = "https://example.invalid/api/v1"
SPEC = {"servers": [{"url": BASE_URL}], "paths": {"/cloud": {"get": {}}}}


def fixture(locale):
    alt = "".join(f'<link rel="alternate" hreflang="{lang}" href="{url(lang, API)}">'
                  for lang in LANGS)
    return (f'<html lang="{locale}"><head><link rel="canonical" href="{url(locale, API)}">'
            f'{alt}</head><body><article id="bp-article"><pre><code>{BASE_URL}</code></pre>'
            f'<code>GET /cloud?page=1</code><a href="{url(locale, SCALE)}">Guide</a>'
            f'<aside><a href="{url(locale, SCALE)}">Related</a></aside></article></body></html>')


class CloudGuideTest(unittest.TestCase):
    def test_all_prefixes_and_query_string(self):
        for lang in LANGS:
            self.assertEqual(validate(lang, API, fixture(lang), SPEC), 1)

    def test_related_card_cannot_mask_language_fallback(self):
        html = fixture("az").replace(url("az", SCALE), url("en", SCALE), 1)
        with self.assertRaisesRegex(ValueError, "guide links"):
            validate("az", API, html, SPEC)

    def test_removed_route(self):
        with self.assertRaisesRegex(ValueError, "Undocumented route"):
            validate("tr", API, fixture("tr").replace("GET /cloud", "GET /old"), SPEC)

    def test_missing_operation(self):
        spec = dict(SPEC, paths={**SPEC["paths"], "/cloud/{service}/status": {"get": {}}})
        with self.assertRaisesRegex(ValueError, "Missing documented routes"):
            validate("fr", API, fixture("fr"), spec)

    def test_unrelated_alternate(self):
        html = fixture("ru").replace(url("ar", API), url("ar", SCALE))
        with self.assertRaisesRegex(ValueError, "Wrong alternate"):
            validate("ru", API, html, SPEC)


if __name__ == "__main__":
    unittest.main()
