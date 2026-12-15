"""Offline regression tests. Run from website/tools with python3 -m unittest test_seo_language_audit."""
import unittest
from email.message import Message
from unittest.mock import patch
import seo_language_audit as qa


class SeoLanguageTest(unittest.TestCase):
    def test_self_and_indexability(self):
        for lang in qa.LANGS:
            url = qa.target("https://servernet.cloud", lang, "/gpu")
            html = f'<html lang="{lang}"><title>GPU</title><link rel="canonical" href="{url}"><link rel="alternate" hreflang="{lang}" href="{url}">'
            headers = Message()
            with patch.object(qa, "fetch", return_value=(200, url, headers, html.encode())):
                self.assertEqual([], qa.inspect(url, lang, 1)["errors"])
                headers["X-Robots-Tag"] = "Googlebot: none, noarchive"
                self.assertIn("Indexing prohibited", qa.inspect(url, lang, 1)["errors"])

    def test_wrong_cluster_and_reverse(self):
        pages = [dict(url="https://servernet.cloud/gpu", lang="fa", errors=[],
                      alternates={"en": ["https://servernet.cloud/en/gpu"], "fr": ["https://servernet.cloud/fr"]}),
                 dict(url="https://servernet.cloud/en/gpu", lang="en", errors=[],
                      alternates={"en": ["https://servernet.cloud/en/gpu"]})]
        qa.check_cluster(pages)
        self.assertEqual(pages[0]["errors"], ["Non-reciprocal hreflang: en", "Unexpected alternate target: fr"])

    def test_distinct_paths_and_root(self):
        self.assertEqual(qa.normalized("https://servernet.cloud"), "https://servernet.cloud/")
        self.assertNotEqual(qa.normalized("https://servernet.cloud/fr/"), "https://servernet.cloud/fr")

    def test_wrong_path_even_when_reciprocal(self):
        pages = [dict(url="https://servernet.cloud/gpu", lang="fa", errors=[],
                      alternates={"en": ["https://servernet.cloud/en/vps"]}),
                 dict(url="https://servernet.cloud/en/vps", lang="en", errors=[],
                      alternates={"fa": ["https://servernet.cloud/gpu"]})]
        qa.check_cluster(pages)
        self.assertTrue(all(x["errors"] for x in pages))

    def test_optional_orders_and_required_public_maps(self):
        base = "https://servernet.cloud"
        for excluded in ("orders", "products"):
            xml = "<sitemapindex>" + "".join(
                f"<sitemap><loc>{base}/sitemaps/{section}.xml</loc></sitemap>"
                for section in qa.SECTIONS if section != excluded) + "</sitemapindex>"
            with patch.object(qa, "fetch", return_value=(200, base + "/sitemap-index.xml", Message(), xml.encode())):
                if excluded == "orders":
                    self.assertNotIn("orders", qa.sections(base, 1))
                else:
                    with self.assertRaises(ValueError):
                        qa.sections(base, 1)

    def test_sections_must_be_disjoint_and_report_omissions(self):
        url = "https://servernet.cloud/fr/hosting/python"
        maps = [dict(section=s, errors=[], _urls=[url]) for s in ("products", "pages")]
        pages = [dict(url=url, errors=[]), dict(url=url.replace("/fr/", "/ar/"), errors=[])]
        qa.check_coverage(maps, pages)
        self.assertEqual(pages[0]["sitemap_sections"], ["pages", "products"])
        self.assertEqual(pages[1]["errors"], ["Indexable page missing from sitemap"])
        self.assertTrue(all(section["errors"] and "_urls" not in section for section in maps))

    def test_no_false_omissions_on_partial_fetch_or_noindex(self):
        page = dict(url="https://servernet.cloud/fr/vps/sweden", errors=[])
        qa.check_coverage([dict(section="products", errors=["Timeout"])], [page])
        self.assertEqual(page["errors"], [])
        page["errors"].append("Indexing prohibited")
        qa.check_coverage([dict(section="products", errors=[], _urls=[])], [page])
        self.assertEqual(page["errors"], ["Indexing prohibited"])

    def test_missing_language_fails_even_for_listed_pages(self):
        url = "https://servernet.cloud"
        page = dict(url=url, errors=[], missing_languages=["fr"])
        qa.check_coverage([dict(section="pages", errors=[], _urls=[url + "/"])], [page])
        self.assertEqual(page["errors"], ["Missing hreflang: fr"])
        self.assertEqual(page["sitemap_sections"], ["pages"])

    def test_sitemap(self):
        data = b'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://servernet.cloud/az/gpu</loc></url></urlset>'
        url = "https://servernet.cloud/sitemaps/products.xml"
        with patch.object(qa, "fetch", return_value=(200, url, Message(), data)):
            self.assertEqual(qa.sitemap("https://servernet.cloud", "products", 1)["counts"], {"az": 1})


if __name__ == "__main__":
    unittest.main()
