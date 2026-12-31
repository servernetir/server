<?php

namespace Tests\Feature;

use App\Support\SitemapCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SitemapCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_cached_maps_are_identical_and_sections_share_one_build(): void
    {
        $plain = $this->get('/sitemap.xml')->assertOk()->getContent();
        $tools = $this->get('/sitemaps/tools.xml')->assertOk()->getContent();

        config(['pagecache.enabled' => true]);
        $this->assertSame($plain, $this->get('/sitemap.xml')->assertOk()->getContent());
        $this->assertSame($plain, $this->get('/sitemap.xml')->getContent());
        $this->assertSame($tools, $this->get('/sitemaps/tools.xml')->getContent());
        $this->assertMatchesRegularExpression('~^[A-Za-z0-9+/=]+$~', Cache::get('sitemap:v1:entries'));
        Cache::forget('sitemap:v1:entries');
        $this->get('http://alias.example/sitemap.xml')->assertOk();
        $this->assertNull(Cache::get('sitemap:v1:entries'), 'another host never fills the shared list');
        $this->assertSame($plain, $this->get('http://localhost/sitemap.xml')->getContent());
        $this->get('/sitemap-index.xml')->assertOk()->assertSee('/sitemaps/products.xml', false);
    }

    public function test_noindex_comparison_and_foreign_iran_pages_stay_out(): void
    {
        foreach (['/parts/compare', '/ru/parts/compare', '/ar/parts/compare?parts=a', '/fr/vps/iran'] as $path) {
            $this->assertTrue(\App\Http\Controllers\SiteController::staysOutOfSitemap('https://servernet.cloud'.$path), $path);
        }
        foreach (['/vps/iran', '/ru/parts', '/ru/parts/cpu', '/parts/cpu/compare-kit', '/en/vps/germany', '/ru/ai/compare'] as $path) {
            $this->assertFalse(\App\Http\Controllers\SiteController::staysOutOfSitemap('https://servernet.cloud'.$path), $path);
        }
        $this->assertStringNotContainsString('/parts/compare<', $this->get('/sitemap.xml')->assertOk()->getContent());
    }

    public function test_the_list_is_rebuilt_after_ten_minutes_and_survives_bad_storage(): void
    {
        $builds = 0;
        $build = function () use (&$builds) { return [['loc' => 'https://example.test/'.(++$builds), 'lastmod' => null]]; };
        SitemapCache::remember('t', $build);
        SitemapCache::remember('t', $build);
        $this->assertSame(2, $builds, 'the page-cache switch also turns this off');

        config(['pagecache.enabled' => true]);
        $first = SitemapCache::remember('t', $build);
        $this->assertSame($first, SitemapCache::remember('t', $build));
        $this->assertSame(3, $builds);
        $this->travel(11)->minutes();
        $this->assertSame($first, SitemapCache::remember('t', $build), 'an old copy answers at once');
        $this->assertSame($first, SitemapCache::remember('t', $build));
        $this->assertSame(3, $builds);
        app()->terminate();
        app()->terminate();
        $this->assertSame(4, $builds, 'one rebuild after the response');
        $this->assertNotSame($first, SitemapCache::remember('t', $build));

        Cache::put('sitemap:v1:t', 'broken');
        SitemapCache::remember('t', $build);
        $this->assertSame(5, $builds);
        $empty = 0;
        SitemapCache::remember('e', function () use (&$empty) { $empty++; return []; });
        SitemapCache::remember('e', function () use (&$empty) { $empty++; return []; });
        $this->assertSame(2, $empty, 'an empty list is never served from storage');
    }

    public function test_server_and_parts_pages_have_a_breadcrumb_that_matches_the_page(): void
    {
        \App\Models\PhysicalServer::query()->firstOrCreate(['slug' => 'dell-poweredge-r740'], ['brand' => 'dell', 'active' => true,
            ...array_fill_keys(['name', 'tag', 'hero_d', 'description'], ['fa' => 'Dell R740', 'en' => 'Dell R740', 'tr' => 'Dell R740']), 'specs' => []]);
        foreach (['' => 3, '/en' => 3, '/tr' => 3] as $prefix => $steps) {
            foreach (['/servers/dell-poweredge-r740', '/parts'] as $path) {
                $html = $this->get($prefix.$path)->assertOk()->getContent();
                preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m);
                $crumbs = array_values(array_filter(array_map(fn ($j) => json_decode($j, true, 32, JSON_THROW_ON_ERROR), $m[1]),
                    fn ($row) => $row['@type'] === 'BreadcrumbList'));
                $this->assertCount(1, $crumbs, $prefix.$path);
                $this->assertCount($steps, $crumbs[0]['itemListElement']);
                $this->assertStringEndsWith($prefix.$path, end($crumbs[0]['itemListElement'])['item']);
            }
        }
    }
}
