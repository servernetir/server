<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SearchOpportunityNovemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_public_pages_and_discovery_documents_use_only_the_primary_host(): void
    {
        Http::preventStrayRequests();
        foreach (['', '/en', '/tr'] as $prefix) {
            foreach (['webdesign', 'status', 'transactional-email', 'developers', 'crypto-hosting'] as $path) {
                $uri = $prefix.'/'.$path.'?source=old%20link';
                foreach (['GET', 'HEAD'] as $method) {
                    $this->call($method, 'https://mail.servernet.cloud'.$uri)
                        ->assertStatus(301)->assertRedirect('https://servernet.cloud'.$uri);
                }
            }
        }

        foreach (['sitemap.xml', 'sitemap-index.xml', 'hardware-sitemap.xml', 'llms.txt',
            'sitemaps/products.xml', 'sitemaps/blog.xml', 'sitemaps/docs.xml',
            'sitemaps/tools.xml', 'sitemaps/hardware.xml', 'sitemaps/ai.xml', 'sitemaps/pages.xml'] as $path) {
            foreach (['GET', 'HEAD'] as $method) {
                $this->call($method, 'https://mail.servernet.cloud/'.$path)
                    ->assertStatus(301)->assertRedirect('https://servernet.cloud/'.$path);
            }
        }

        // Exercise the middleware with a synthetic next handler, without
        // invoking mail, API, account or write endpoints.
        $middleware = new \App\Http\Middleware\ConsoleHost();
        $next = fn () => response('', 204);
        foreach (['/webmail', '/autodiscover/autodiscover.xml', '/autoconfig/mail/config-v1.1.xml',
            '/robots.txt', '/developers/private', '/status-api', '/transactional-email/admin',
            '/sitemaps/unrecognized.xml', '/en/sitemap.xml'] as $path) {
            $request = \Illuminate\Http\Request::create('https://mail.servernet.cloud'.$path, 'GET');
            $this->assertSame(204, $middleware->handle($request, $next)->getStatusCode(), $path);
        }
        foreach (['POST', 'PUT', 'DELETE', 'OPTIONS'] as $method) {
            $request = \Illuminate\Http\Request::create('https://mail.servernet.cloud/webdesign', $method);
            $this->assertSame(204, $middleware->handle($request, $next)->getStatusCode(), $method);
        }
        Http::assertNothingSent();
    }

    public function test_crypto_hosting_is_indexable_in_each_storefront_locale(): void
    {
        Http::preventStrayRequests();

        $urls = [
            'fa' => '/crypto-hosting',
            'en' => '/en/crypto-hosting',
            'tr' => '/tr/crypto-hosting',
        ];
        foreach ($urls as $locale => $path) {
            $page = $this->get($path)->assertOk()
                ->assertSee(trans('crypto-hosting.title', [], $locale))
                ->assertSee('rel="canonical" href="'.url($path).'"', false)
                ->assertSee('"@type":"BreadcrumbList"', false)
                ->assertSee('BEP20')
                ->assertSee('TRC20')
                ->assertDontSee('name="robots" content="noindex', false);
            foreach ($urls as $alternateLocale => $alternatePath) {
                $page->assertSee('hreflang="'.$alternateLocale.'" href="'.url($alternatePath).'"', false);
            }
        }

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        $discovery = $this->get('/llms.txt')->assertOk();
        foreach ($urls as $path) {
            $sitemap->assertSee('<loc>'.url($path).'</loc>', false);
            $discovery->assertSee('('.url($path).')', false);
        }
        Http::assertNothingSent();
    }

    public function test_llms_lists_published_market_pages_and_real_guide_translations_only(): void
    {
        Http::preventStrayRequests();
        // This fixture tests only compact pilots and editorial translations.
        // Shared-home and shared-product publication have their own test below.
        config([
            'international-market.enabled_locales' => '',
            'international-market.shared_home_locales' => [],
            'international-market.home_only_locales' => [],
            'international-market.shared_hourly_locales' => [],
            'international-market.shared_gpu_locales' => [],
        ]);
        $section = array_key_first((array) config('docs.sections'));
        $this->assertIsString($section);

        foreach ([
            ['php-version-upgrade-guide', 'blog', 'tutorial', 'published', ['en']],
            ['transferring-data-between-servers', 'kb', $section, 'published', ['fa', 'tr', 'en']],
            ['cpanel-vs-directadmin', 'blog', 'tutorial', 'draft', ['en']],
            ['using-rustdesk-remote', 'blog', 'tutorial', 'published', ['en']],
        ] as [$slug, $type, $category, $status, $locales]) {
            $post = Post::create(['slug' => $slug, 'type' => $type, 'category' => $category,
                'status' => $status, 'published_at' => '2026-09-01 00:00:00']);
            foreach ($locales as $locale) {
                PostTranslation::create(['post_id' => $post->id, 'locale' => $locale,
                    'title' => 'Synthetic guide '.$locale, 'excerpt' => 'Guide excerpt',
                    'content' => $slug === 'transferring-data-between-servers' && $locale === 'en'
                        ? '' : '<p>Guide content.</p>']);
            }
        }

        $body = $this->get('/llms.txt')->assertOk()->getContent();
        foreach (['/en/blog/php-version-upgrade-guide', '/docs/transferring-data-between-servers',
            '/tr/docs/transferring-data-between-servers', '/en/tools/domain-ideas', '/tr/tools/speedtest'] as $path) {
            $this->assertStringContainsString('('.url($path).')', $body);
        }
        foreach (['/blog/php-version-upgrade-guide', '/tr/blog/php-version-upgrade-guide',
            '/en/docs/transferring-data-between-servers', '/en/blog/cpanel-vs-directadmin',
            '/en/docs/using-rustdesk-remote', '/ru/gpu', '/az/gpu'] as $path) {
            $this->assertStringNotContainsString('('.url($path).')', $body);
        }

        config(['international-market.enabled_locales' => 'ru,az,fr,ar']);
        $body = $this->get('/llms.txt')->assertOk()->getContent();
        $this->assertSame(['ru', 'az'], \App\Support\InternationalMarket::publishedLocales());
        foreach (['ru', 'az'] as $locale) {
            foreach (array_keys(\App\Support\InternationalMarket::PAGES) as $page) {
                $url = \App\Support\InternationalMarket::url($locale, $page);
                $this->assertStringContainsString('('.$url.')', $body);
            }
        }
        foreach (['/fr', '/ar', '/fr/gpu', '/ar/gpu'] as $path) {
            $this->assertStringNotContainsString('('.url($path).')', $body);
        }
        Http::assertNothingSent();
    }

    public function test_llms_shared_pages_use_their_own_publication_gate_without_duplicate_pilots(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_home_locales' => ['ru', 'az', 'fr', 'ar'],
            'international-market.home_only_locales' => ['fr', 'ar'],
            'international-market.shared_hourly_locales' => ['ru', 'az', 'fr', 'ar'],
            'international-market.shared_gpu_locales' => ['ru', 'az', 'fr', 'ar'],
        ]);

        $body = $this->get('/llms.txt')->assertOk()->getContent();
        $sections = explode('## Published localized service introductions', $body, 2);
        $this->assertCount(2, $sections);
        $this->assertStringContainsString('## Published localized shared site pages', $sections[0]);
        foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
            foreach (['', '/gpu', '/vps/hourly'] as $suffix) {
                $link = '('.url('/'.$locale.$suffix).')';
                $this->assertSame(1, substr_count($body, $link), $link);
                $this->assertStringContainsString($link, $sections[0]);
            }
        }
        foreach (['ru', 'az'] as $locale) {
            $this->assertStringContainsString('('.url('/'.$locale.'/cloud/n8n').')', $sections[1]);
        }
        foreach (['fr', 'ar'] as $locale) {
            foreach (['/cloud/n8n', '/ai', '/account/cloud-store'] as $suffix) {
                $this->assertStringNotContainsString('('.url('/'.$locale.$suffix).')', $body);
            }
        }

        // A shared page becoming disabled must not remove the compact pilot,
        // nor invent product links for a home-only language.
        config([
            'international-market.shared_hourly_locales' => [],
            'international-market.shared_gpu_locales' => ['ru', 'az'],
            'international-market.shared_home_locales' => ['ru', 'az', 'fr'],
        ]);
        $body = $this->get('/llms.txt')->assertOk()->getContent();
        foreach (['/ru/gpu', '/az/gpu', '/ru/vps/hourly', '/az/vps/hourly', '/fr'] as $path) {
            $this->assertSame(1, substr_count($body, '('.url($path).')'), $path);
        }
        foreach (['/fr/gpu', '/fr/vps/hourly', '/ar', '/ar/gpu', '/ar/vps/hourly'] as $path) {
            $this->assertStringNotContainsString('('.url($path).')', $body);
        }
        Http::assertNothingSent();
    }

    public function test_domain_generator_metadata_and_copy_are_native_and_linked_from_domain_search(): void
    {
        Http::preventStrayRequests();
        $content = require resource_path('content/tools-seo.php');
        $entries = $content['domain-ideas'];
        $this->assertSame(['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'], array_keys($entries));
        $this->assertCount(7, array_unique(array_column($entries, 'meta_title')));
        $this->assertCount(7, array_unique(array_column($entries, 'meta_description')));
        foreach ($entries as $locale => $entry) {
            $this->assertNotEmpty($entry['intro'], $locale);
            $this->assertCount(5, $entry['steps'], $locale);
            $this->assertCount(7, $entry['faq'], $locale);
            foreach ($entry['faq'] as $row) {
                $this->assertNotEmpty($row['q'], $locale);
                $this->assertNotEmpty($row['a'], $locale);
            }
        }

        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            $tool = $this->xpath($this->get($prefix.'/tools/domain-ideas')->assertOk()->getContent());
            $this->assertStringContainsString($entries[$locale]['meta_title'], $tool->evaluate('string(//title)'));
            $this->assertSame($entries[$locale]['meta_description'], $tool->evaluate('string(//meta[@name="description"]/@content)'));
            $search = $this->xpath($this->get($prefix.'/domains')->assertOk()->getContent());
            $this->assertSame(1, $search->query('//a[@data-domain-ideas-link]')->length);
            $this->assertSame(url($prefix.'/tools/domain-ideas'), $search->evaluate('string(//a[@data-domain-ideas-link]/@href)'));
        }
        Http::assertNothingSent();
    }

    public function test_crawler_rules_include_new_locale_private_and_duplicate_paths_but_not_public_pages(): void
    {
        $policy = (array) config('seo.crawler_policy');
        $robots = \App\Support\RobotsPolicy::render($policy);
        $this->assertSame(file_get_contents(public_path('robots.txt')), $robots);
        foreach (['OAI-SearchBot', 'PerplexityBot', 'Claude-SearchBot', 'Googlebot', 'Bingbot', '*'] as $agent) {
            preg_match('~User-agent: '.preg_quote($agent, '~')."\n.*?(?=\n\n|\z)~s", $robots, $group);
            $lines = explode("\n", $group[0] ?? '');
            $this->assertContains('Allow: /', $lines, $agent);
            foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
                foreach (['api/', 'go/', 'account', 'login', 'register', 'admin', 'system/', 'payment/', 'parts/*?'] as $path) {
                    $this->assertContains('Disallow: /'.$locale.'/'.$path, $lines, $agent);
                }
                foreach (['', 'gpu', 'vps/hourly', 'cloud/n8n'] as $path) {
                    $this->assertNotContains('Disallow: /'.$locale.'/'.$path, $lines, $agent);
                }
            }
        }
    }

    public function test_domain_and_latency_tools_explain_the_result_and_link_to_the_right_product(): void
    {
        Http::preventStrayRequests();
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            foreach (['/tools/domain-ideas' => '/domains', '/lookup/ping' => '/vps/hourly', '/lookup/global-ping' => '/vps/hourly', '/tools/speedtest' => '/vps/hourly'] as $path => $target) {
                $html = $this->get($prefix.$path)->assertOk()->getContent();
                $dom = $this->xpath($html);
                $this->assertSame(1, $dom->query('//h1')->length, $locale.$path);
                $this->assertSame(url($prefix.$path), $dom->evaluate('string(//link[@rel="canonical"]/@href)'));
                $this->assertSame(url($prefix.$target), $dom->evaluate('string(//a[@data-tool-product]/@href)'));
                $this->assertSame(basename($path), $dom->evaluate('string(//a[@data-tool-product]/@data-tool-slug)'));
                $this->assertNotEmpty($dom->evaluate('string(//meta[@name="description"]/@content)'));
                if ($path === '/tools/domain-ideas') {
                    $this->assertGreaterThanOrEqual(7, $dom->query('//div[contains(@class,"tl-faq")]//details')->length);
                }
                if ($path === '/lookup/ping') {
                    $this->assertStringContainsString('TCP', $dom->evaluate('string(//meta[@name="description"]/@content)'));
                    $this->assertStringContainsString('ICMP', $dom->evaluate('string(//meta[@name="description"]/@content)'));
                    $label = trans('ui.lk_ping_loss', [], $locale);
                    $this->assertTrue(str_contains($html, $label) || str_contains($html, json_encode($label)));
                }
            }
            $this->get($prefix.'/webtools/image-cropper')->assertOk();
            $this->get($prefix.'/webtools/svg-to-png')->assertOk();
        }
        Http::assertNothingSent();
    }

    public function test_commercial_metadata_is_localized_and_does_not_replace_the_verified_purchase_rules(): void
    {
        $hourly = $this->get('/en/vps/hourly')->assertOk()->getContent();
        $this->assertStringContainsString('Pay-as-You-Go', $this->xpath($hourly)->evaluate('string(//title)'));
        $this->assertStringContainsString('Cost Calculator', $this->xpath($hourly)->evaluate('string(//title)'));
        $gpu = $this->get('/tr/gpu')->assertOk()->getContent();
        $this->assertStringContainsString('Ekran Kartı Kiralama', $this->xpath($gpu)->evaluate('string(//title)'));
        $this->assertStringContainsString('Ekran Kartı Kiralama', $this->xpath($gpu)->evaluate('string(//h1)'));
        // Do not change the current locale-specific Iran visibility policy to seek more traffic.
        $this->get('/en/vps/iran')->assertNotFound();
    }

    public function test_recover_only_known_legacy_routes_and_keep_unknown_urls_missing(): void
    {
        foreach ([
            '/host' => '/hosting/linux',
            '/9-روش-برای-افزایش-سرعت-وردپرس' => '/blog/wordpress-speed-optimization',
            '/طراحی-وب-سایت-حرفه-ای-ساخت-وب-سایت-اختص' => '/solutions/web-design',
        ] as $old => $new) {
            $this->get($old)->assertStatus(301)->assertRedirect($new);
        }
        $this->get('/19332-2')->assertNotFound();
        $this->get('/tr/urmia/web-design')->assertStatus(410);
    }

    public function test_editorial_links_do_not_change_published_articles(): void
    {
        $posts = ['php-version-upgrade-guide' => '/vps/hourly', 'iranian-discord-servers' => '/vps/discord', 'wordpress-speed-optimization' => '/hosting/linux'];
        foreach ($posts as $slug => $target) {
            $post = Post::create(['slug' => $slug, 'type' => 'blog', 'category' => 'tutorial', 'status' => 'published', 'published_at' => '2026-09-01 00:00:00']);
            foreach (['fa', 'en', 'tr'] as $locale) {
                PostTranslation::create(['post_id' => $post->id, 'locale' => $locale, 'title' => 'Original title '.$locale, 'excerpt' => 'Original excerpt', 'content' => '<p>Editorial content remains unchanged.</p>']);
            }
            foreach (['', '/en', '/tr'] as $prefix) {
                $html = $this->get($prefix.'/blog/'.$slug)->assertOk()->getContent();
                $this->assertStringContainsString('Editorial content remains unchanged.', $html);
                $this->assertSame(1, $this->xpath($html)->query('//aside[contains(@class,"growth-guides")]//a[@href="'.url($prefix.$target).'"]')->length);
            }
            $this->assertSame(['<p>Editorial content remains unchanged.</p>'], $post->translations()->pluck('content')->unique()->values()->all());
        }
    }

    private function xpath(string $html): \DOMXPath
    {
        $doc = new \DOMDocument();
        @$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        return new \DOMXPath($doc);
    }
}
