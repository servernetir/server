<?php

namespace Tests\Feature;

use App\Support\InternationalMarket;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Exercise the real middleware, view composers, header, drawer and footer together. */
final class AuctionLanguageParityTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'https://servernet.cloud';
    private const LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
    private const OFFER = 'ac093deb9934d171ace24af1234b5678';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => self::SITE,
            'cache.default' => 'array',
            'session.driver' => 'array',
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_home_locales' => ['ru', 'az', 'fr', 'ar'],
            'international-market.home_only_locales' => ['fr', 'ar'],
        ]);
        Http::preventStrayRequests();
        Http::fake();
    }

    private function path(string $code): string
    {
        return ($code === 'fa' ? '' : '/'.$code).'/dedicated/auction';
    }

    public function test_all_auction_languages_have_reciprocal_switchers_and_clean_seo_links(): void
    {
        foreach (self::LOCALES as $code) {
            $this->checkPage($code, [], []);
        }
        Http::assertNothingSent();
    }

    public function test_only_validated_public_auction_filters_survive_language_switching(): void
    {
        foreach (['price', 'soon', 'new', 'drop'] as $i => $sort) {
            $keep = ['country' => $i % 2 ? 'fi' : 'de', 'sort' => $sort, 'offer' => self::OFFER];
            $this->checkPage(['fa', 'en', 'ru', 'ar'][$i], $keep + [
                'token' => 'do-not-copy', 'panel_lang' => 'fr', 'redirect' => 'https://example.test/', 'feed' => '0',
            ], $keep);
        }
        $this->checkPage('fr', ['country' => 'us', 'sort' => 'invalid', 'offer' => strtoupper(self::OFFER)], []);
        $this->checkPage('az', ['country' => ['fi'], 'sort' => ['soon'], 'offer' => substr(self::OFFER, 1)], []);
        Http::assertNothingSent();
    }

    private function checkPage(string $language, array $query, array $expected): void
    {
        $this->flushSession();
        $canonical = self::SITE.$this->path($language);
        $url = $canonical.($query ? '?'.http_build_query($query) : '');
        $html = $this->get($url)->assertOk()->assertViewIs('dedicated-auction')->getContent();
        $doc = new DOMDocument();
        self::assertTrue($doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $xpath = new DOMXPath($doc);
        $dir = in_array($language, ['fa', 'ar'], true) ? 'rtl' : 'ltr';
        self::assertSame($language, $xpath->evaluate('string(/html/@lang)'), $url);
        self::assertSame($dir, $xpath->evaluate('string(/html/@dir)'), $url);
        self::assertSame(1, $xpath->query('//head/link[@rel="canonical"]')->length, $url);
        self::assertSame($canonical, $xpath->evaluate('string(//head/link[@rel="canonical"]/@href)'), $url);

        $alternates = [];
        foreach ($xpath->query('//head/link[@rel="alternate" and @hreflang]') as $link) {
            $code = $link->getAttribute('hreflang');
            self::assertArrayNotHasKey($code, $alternates, $url);
            $alternates[$code] = $link->getAttribute('href');
        }
        self::assertCount(8, $alternates, $url);
        $paths = [];
        foreach (self::LOCALES as $code) {
            $paths[$this->path($code)] = $code;
            self::assertSame(self::SITE.$this->path($code), $alternates[$code] ?? null, $url);
        }
        self::assertSame(self::SITE.$this->path('fa'), $alternates['x-default'] ?? null, $url);

        $selector = '//nav[contains(concat(" ", normalize-space(@class), " "), " lang-links ")]';
        self::assertGreaterThanOrEqual(2, $xpath->query($selector.'[not(ancestor::footer)]')->length, $url);
        self::assertSame(1, $xpath->query('//footer//nav[@data-sn-footer-languages]')->length, $url);
        ksort($expected);
        $preview = '';
        foreach ($xpath->query($selector.' | //footer//nav[@data-sn-footer-languages]') as $nav) {
            $seen = [];
            $isFooter = $nav->hasAttribute('data-sn-footer-languages');
            if ($isFooter) {
                // The visitor language preference listener is attached to nav.lang-links.
                self::assertContains('lang-links', preg_split('/\s+/', trim($nav->getAttribute('class'))));
            }
            $preview .= $isFooter ? '<footer><nav class="lang-links" data-sn-footer-languages>' : '<nav class="lang-links">';
            foreach ($xpath->query('.//a', $nav) as $anchor) {
                $href = $anchor->getAttribute('href');
                $path = (string) parse_url($href, PHP_URL_PATH);
                self::assertArrayHasKey($path, $paths, $url.' → '.$href);
                $code = $paths[$path];
                self::assertArrayNotHasKey($code, $seen, $url);
                $seen[$code] = true;
                $base = explode('?', $href, 2)[0];
                self::assertContains($base, [$path, self::SITE.$path], $url);
                self::assertNull(parse_url($href, PHP_URL_FRAGMENT), $url);
                parse_str((string) parse_url($href, PHP_URL_QUERY), $params);
                ksort($params);
                self::assertSame($expected, $params, $url.' → '.$href);
                $current = $code === $language;
                self::assertSame($current, $anchor->getAttribute('aria-current') === 'page', $url.' → '.$href);
                self::assertSame(InternationalMarket::LANGUAGES[$code]['label'], trim($anchor->textContent), $url);
                $preview .= '<a lang="'.$code.'" href="'.e($href).'"'.($current ? ' aria-current="page"' : '').'>'
                    .e(trim($anchor->textContent)).'</a>';
            }
            self::assertCount(7, $seen, $url);
            $preview .= $isFooter ? '</nav></footer>' : '</nav>';
        }
        // Export only checked links and escaped labels, with no cookies, scripts or form fields.
        if ($query === [] && ($dirPath = getenv('AUCTION_LANGUAGE_HTML_DIR'))) {
            self::assertDirectoryExists($dirPath);
            $output = $dirPath.'/'.$language.'.html';
            self::assertFalse(is_link($output));
            self::assertNotFalse(file_put_contents($output, '<!doctype html><html lang="'.$language.'" dir="'.$dir.'">'
                .'<meta charset="utf-8"><body>'.$preview.'</body></html>', LOCK_EX));
        }
    }
}
