<?php

namespace Tests\Feature;

use App\Http\Middleware\PageCache;
use App\Models\ServerPart;
use App\Services\Shop\PartsCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class HardwareSitemapSpeedTest extends TestCase
{
    use RefreshDatabase;

    private const MAP = 'https://servernet.cloud/hardware-sitemap.xml';

    public function test_xml_cache_is_versioned_and_keeps_real_routes_and_conditional_responses(): void
    {
        Http::preventStrayRequests();
        $part = ServerPart::create(['slug'=>'test-speed-items-1', 'category'=>'ram', 'brand'=>'HPE',
            'active'=>true, 'price_contact'=>true, 'condition'=>'catalog', 'name'=>['en'=>'test']]);
        app(PartsCatalog::class)->flush();
        $first = $this->get(self::MAP)->assertOk();
        $bytes = $first->getContent();
        self::assertStringContainsString('https://servernet.cloud/parts/ram/test-speed-items-1</loc>', $bytes);
        self::assertStringContainsString('https://servernet.cloud/en/parts/ram/test-speed-items-1</loc>', $bytes);
        self::assertStringNotContainsString('snslugtoken', $bytes);
        self::assertNotFalse(simplexml_load_string($bytes));
        self::assertNotNull($first->headers->get('ETag'));
        self::assertSame($bytes, $this->get(self::MAP)->assertOk()->getContent());
        $this->get(self::MAP, ['If-None-Match'=>$first->headers->get('ETag')])->assertStatus(304);
        $part->update(['active'=>false]);
        app(PartsCatalog::class)->flush();
        $new = $this->get(self::MAP)->assertOk();
        self::assertStringNotContainsString('test-speed-items-1', $new->getContent());
        self::assertNotSame($first->headers->get('ETag'), $new->headers->get('ETag'));
        $this->get(self::MAP.'?ignore=1')->assertOk();
    }

    public function test_bounded_snapshot_reuses_the_builder_and_ignores_noncanonical_input(): void
    {
        Http::preventStrayRequests();
        $this->get(self::MAP)->assertOk();
        app(PartsCatalog::class)->flush();
        $count = 0;
        $builder = static function () use (&$count): string {
            return '<urlset>'.(++$count).'</urlset>';
        };
        self::assertSame('<urlset>1</urlset>', PartsCatalog::sitemapXml($builder));
        self::assertSame('<urlset>1</urlset>', PartsCatalog::sitemapXml($builder));
        PageCache::purge();
        self::assertSame('<urlset>2</urlset>', PartsCatalog::sitemapXml($builder));
        app(PartsCatalog::class)->flush();
        self::assertSame('<urlset>3</urlset>', PartsCatalog::sitemapXml($builder));
        Cache::put('parts:public-xml:v1', ['gzip'=>'damaged'], 300);
        self::assertSame('<urlset>4</urlset>', PartsCatalog::sitemapXml($builder));
        $this->get(self::MAP.'?notcached=1')->assertOk();
        self::assertSame('<urlset>5</urlset>', PartsCatalog::sitemapXml($builder));
        self::assertSame('<urlset>6</urlset>', PartsCatalog::sitemapXml($builder));
    }
}
