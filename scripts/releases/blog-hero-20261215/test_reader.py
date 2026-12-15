"""Run with python3 -m unittest discover -s scripts/releases/blog-hero-20261215."""
import unittest
from pathlib import Path

VIEWS = Path(__file__).resolve().parents[3] / 'website/resources/views'
POST = (VIEWS / 'pages/blog-post.blade.php').read_text()
SITE = (VIEWS / 'layouts/site.blade.php').read_text()


class ReaderTest(unittest.TestCase):
    def test_title_and_cover_share_the_intro(self):
        intro = POST.split('<div class="bp-intro">', 1)[1].split('</header>', 1)[0]
        self.assertEqual(POST.count('<h1 '), 1)
        self.assertEqual(POST.count('class="blog-post-cat"'), 1)
        self.assertLess(intro.index('<h1 '), intro.index('<figure '))
        self.assertEqual(POST.count('<figure '), 1)
        self.assertIn('grid-template-columns:minmax(0,1.42fr) minmax(0,1fr)', POST)
        self.assertIn('@media(max-width:760px)', POST)
        self.assertIn('object-fit:contain', POST)
        self.assertNotIn('blog-prose reveal', POST)

    def test_image_and_identity(self):
        self.assertIn("@yield('ogType', 'website')", SITE)
        self.assertIn("@section('ogType', 'article')", POST)
        self.assertIn("@if($img)\n@section('image', url($img))", POST)
        self.assertIn("'image' => $img ? url($img) : null", POST)
        self.assertIn("'@type' => 'BreadcrumbList'", POST)
        self.assertIn("'@type' => 'BlogPosting'", POST)
        self.assertIn("@if(!empty($post['untranslated']))\n@section('noindex', '1')", POST)
        self.assertIn("@if(empty($post['untranslated']))\n<meta name=\"robots\"", POST)
        self.assertIn('JSON_HEX_TAG', POST)

    def test_outline(self):
        self.assertIn('aria-labelledby="bp-title"', POST)
        self.assertIn('class="bp-outline" hidden', POST)
        self.assertIn('heads.length >= 2', POST)
        self.assertIn('prefers-reduced-motion', POST)
