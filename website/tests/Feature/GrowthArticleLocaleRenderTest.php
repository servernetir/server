<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\BlogController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\LookupController;
use App\Models\Post;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Render real public templates in fixture locales without production data. */
class GrowthArticleLocaleRenderTest extends TestCase
{
    use RefreshDatabase;

    private const DIRECTIONS = [
        'fa' => 'rtl', 'en' => 'ltr', 'tr' => 'ltr', 'ru' => 'ltr',
        'az' => 'ltr', 'fr' => 'ltr', 'ar' => 'rtl',
    ];

    private const LEGACY = ['fa', 'en', 'tr'];

    private const REVIEW = ['ru', 'az', 'fr', 'ar'];

    private const FIXTURE_PREFIX = '/__test-growth-render';

    /** Check before RefreshDatabase runs even a single migration. */
    protected function beforeRefreshingDatabase(): void
    {
        self::assertTrue($this->app->environment('testing'));
        self::assertSame('sqlite', config('database.default'));
        self::assertSame('sqlite', config('database.connections.sqlite.driver'));
        self::assertSame(':memory:', config('database.connections.sqlite.database'));
        self::assertEmpty(config('database.connections.sqlite.url'));
        self::assertSame('array', config('cache.default'));
        self::assertSame('array', config('session.driver'));
        self::assertSame('array', config('mail.default'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();

        foreach (self::REVIEW as $locale) {
            // These disposable GET routes use the production controller and
            // locale middleware, but must never imply that the live URL exists.
            Route::prefix(self::FIXTURE_PREFIX.'/'.$locale)
                ->name('growth-render-fixture.'.$locale.'.')
                ->middleware(['web', 'locale:'.$locale])
                ->group(function (): void {
                    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
                    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog');
                    Route::get('/docs', [DocsController::class, 'index'])->name('docs.index');
                    Route::get('/dns-lookup', [LookupController::class, 'hub'])->name('hub.dns')->defaults('hub', 'dns');
                    Route::get('/network-scan', [LookupController::class, 'hub'])->name('hub.network')->defaults('hub', 'network');
                    Route::get('/lookup/{type}', [LookupController::class, 'show'])->name('lookup');
                });
        }
    }

    public function test_reviewed_articles_render_native_content_in_the_same_blog_template(): void
    {
        $this->withoutExceptionHandling();
        $articles = $this->seedReviewedArticles();

        foreach ($articles as $slug => $translations) {
            foreach (self::DIRECTIONS as $locale => $dir) {
                $label = $slug.'/'.$locale;
                $copy = $translations[$locale];
                $response = $this->get($this->listingPath($locale).'/'.$slug)
                    ->assertOk()->assertViewIs('pages.blog-post');
                $post = $response->viewData('post');
                self::assertFalse($post['untranslated'], $label.' must select its own CMS row.');
                foreach (['title', 'excerpt', 'content', 'tags'] as $field) {
                    self::assertSame($copy[$field], $post[$field], $label.'/'.$field);
                }

                $html = $response->getContent();
                $dom = $this->xpath($html);
                $this->assertDirection($dom, $locale, $dir, $label);
                self::assertSame($copy['title'], $dom->evaluate('string(//h1)'), $label.'/H1');
                self::assertSame($copy['excerpt'], $dom->evaluate('string(//meta[@name="description"]/@content)'), $label.'/description');
                self::assertSame(1.0, $dom->evaluate('count(//article[@id="bp-article"])'), $label.'/article');
                self::assertSame(1.0, $dom->evaluate('count(//div[@id="comments"])'), $label.'/existing comments section');
                self::assertStringContainsString('class="bp-layout"', $html, $label.'/existing layout');
                self::assertStringContainsString($copy['content'], $html, $label.'/rendered reviewed body');
                $category = config('blog.categories.'.$post['category'].'.'.$locale);
                self::assertIsString($category, $label.'/direct locale category');
                self::assertSame($category, $dom->evaluate('normalize-space(//a[contains(@class,"blog-post-cat")])'), $label.'/rendered category');
                self::assertSame('', $dom->evaluate('string(//meta[@name="robots" and contains(@content,"noindex")]/@content)'), $label.'/not a fallback');

                if (in_array($locale, self::REVIEW, true)) {
                    foreach ($dom->query('//article[@id="bp-article"]//pre') as $pre) {
                        self::assertSame('ltr', $pre->getAttribute('dir'), $label.'/copyable code direction');
                    }
                }
            }
        }
    }

    public function test_python_related_vps_links_render_native_background_process_labels(): void
    {
        $expected = [
            'fa' => ['VPS ساعتی برای پردازش‌های پس‌زمینه و کنترل سیستم‌عامل', 'VPS ساعتی برای WebSocket و پردازش‌های پس‌زمینهٔ دائمی'],
            'en' => ['Hourly VPS for background workers and OS control', 'Hourly VPS for WebSockets and persistent background workers'],
            'tr' => ['Arka plan süreçleri ve işletim sistemi kontrolü için saatlik VPS', 'WebSocket ve sürekli çalışan arka plan süreçleri için saatlik VPS'],
            'ru' => ['Почасовой VPS для фоновых процессов и управления ОС', 'Почасовой VPS для WebSocket и постоянно работающих фоновых процессов'],
            'az' => ['Fon prosesləri və əməliyyat sisteminə nəzarət üçün saatlıq VPS', 'WebSocket və fasiləsiz işləyən fon prosesləri üçün saatlıq VPS'],
            'fr' => ['VPS à l’heure pour les processus en arrière-plan et le contrôle du système d’exploitation', 'VPS à l’heure pour les connexions WebSocket et les processus en arrière-plan persistants'],
            'ar' => ['VPS بالساعة لتشغيل العمليات في الخلفية والتحكم في نظام التشغيل', 'VPS بالساعة لاتصالات WebSocket والعمليات المستمرة في الخلفية'],
        ];

        foreach ($expected as $locale => $labels) {
            app()->setLocale($locale);
            foreach (['python', 'article-python-hosting-django-flask-deployment'] as $index => $page) {
                $html = view('partials.growth-guides', ['growthPage' => $page])->render();
                $links = $this->xpath($html)->query('//aside[@class="growth-guides"]//a');
                $matched = array_values(array_filter(iterator_to_array($links), static fn ($link) =>
                    $link->getAttribute('href') === lroute('vps.hourly')));
                self::assertCount(1, $matched, $locale.'/'.$page);
                self::assertSame($labels[$index], trim($matched[0]->textContent), $locale.'/'.$page);
            }
        }
    }

    public function test_the_real_listing_uses_native_article_metadata_in_all_seven_fixture_locales(): void
    {
        $this->withoutExceptionHandling();
        $articles = $this->seedReviewedArticles();

        foreach (self::DIRECTIONS as $locale => $dir) {
            $path = $this->listingPath($locale);
            $seen = [];
            $page = 1;
            do {
                $response = $this->get($path.'?page='.$page)->assertOk()->assertViewIs('pages.blog');
                $dom = $this->xpath($response->getContent());
                $this->assertDirection($dom, $locale, $dir, $path);
                $usedCategories = array_column($response->viewData('paged')['items'], 'category');
                foreach (config('blog.categories') as $key => $category) {
                    self::assertArrayHasKey($locale, $category, $key);
                    if (in_array($key, $usedCategories, true)) {
                        $response->assertSeeText($category[$locale]);
                    }
                }
                $paged = $response->viewData('paged');
                self::assertSame(count($articles), $paged['total'], $locale.'/listing total');
                foreach ($paged['items'] as $row) {
                    $slug = $row['slug'];
                    self::assertArrayHasKey($slug, $articles, $locale);
                    self::assertArrayNotHasKey($slug, $seen, $locale.'/duplicate listing entry');
                    self::assertFalse($row['untranslated'], $slug.'/'.$locale);
                    self::assertSame($articles[$slug][$locale]['title'], $row['title'], $slug.'/'.$locale);
                    self::assertSame($articles[$slug][$locale]['excerpt'], $row['excerpt'], $slug.'/'.$locale);
                    $response->assertSeeText($row['title']);
                    $seen[$slug] = true;
                }
                $page++;
            } while ($page <= $paged['pages']);
            self::assertCount(count($articles), $seen, $locale.'/coverage across pages');
        }
    }

    public function test_a_missing_locale_is_not_counted_as_a_native_render(): void
    {
        $this->withoutExceptionHandling();
        $slug = 'untranslated-review-fixture';
        $title = 'نمونهٔ ساختگیِ بازگشت زبانی';
        $post = Post::create(['slug' => $slug, 'type' => 'blog', 'category' => 'hosting',
            'status' => 'published', 'published_at' => now()]);
        $post->translations()->create([
            'locale' => 'fa', 'title' => $title, 'excerpt' => $title, 'content' => '<p>'.$title.'</p>', 'tags' => [],
        ]);

        $path = $this->listingPath('ar');
        $listing = $this->get($path)->assertOk()->assertViewIs('pages.blog');
        self::assertSame(0, $listing->viewData('paged')['total']);
        $listing->assertDontSeeText($title);

        // Preserve the existing compatibility behaviour for now. A successful
        // HTTP status is not a sufficient acceptance criterion for locale copy.
        $response = $this->get($path.'/'.$slug)->assertOk()->assertViewIs('pages.blog-post');
        self::assertTrue($response->viewData('post')['untranslated']);
        $dom = $this->xpath($response->getContent());
        $this->assertDirection($dom, 'ar', 'rtl', $slug);
        self::assertSame($title, $dom->evaluate('string(//h1)'));
        self::assertSame('noindex,follow', $dom->evaluate('string(//meta[@name="robots"]/@content)'));
    }

    public function test_documentation_cards_show_direct_locale_section_copy(): void
    {
        $this->withoutExceptionHandling();
        $sections = config('docs.sections');
        self::assertNotEmpty($sections);
        foreach ($sections as $key => $section) {
            $post = Post::create(['slug' => 'docs-fixture-'.$key, 'type' => 'kb',
                'category' => $key, 'status' => 'published', 'published_at' => now()]);
            foreach (self::DIRECTIONS as $locale => $dir) {
                $post->translations()->create([
                    'locale' => $locale, 'title' => $section[$locale]['t'],
                    'excerpt' => '', 'content' => '<p>Fixture</p>', 'tags' => [],
                ]);
            }
        }

        foreach (self::DIRECTIONS as $locale => $dir) {
            $path = in_array($locale, self::REVIEW, true)
                ? self::FIXTURE_PREFIX.'/'.$locale.'/docs'
                : ($locale === 'fa' ? '/docs' : '/'.$locale.'/docs');
            $response = $this->get($path)->assertOk()->assertViewIs('pages.docs');
            $dom = $this->xpath($response->getContent());
            $this->assertDirection($dom, $locale, $dir, $path);
            self::assertSame((float) count($sections), $dom->evaluate('count(//*[@id="docs-cards"]/*[@data-sec])'));
            foreach ($sections as $key => $section) {
                $card = '//*[@id="docs-cards"]/*[@data-sec="'.$key.'"]';
                self::assertSame($section[$locale]['t'], $dom->evaluate('string('.$card.'//h2)'), $locale.'/'.$key.'/title');
                self::assertSame($section[$locale]['d'], $dom->evaluate('string('.$card.'//p)'), $locale.'/'.$key.'/description');
            }
        }
    }

    public function test_lookup_hubs_render_their_native_copy_and_faq_in_the_shared_template(): void
    {
        $this->withoutExceptionHandling();
        $paths = ['dns' => 'dns-lookup', 'network' => 'network-scan'];
        foreach (self::DIRECTIONS as $locale => $dir) {
            $prefix = in_array($locale, self::REVIEW, true)
                ? self::FIXTURE_PREFIX.'/'.$locale
                : ($locale === 'fa' ? '' : '/'.$locale);
            foreach ($paths as $hub => $slug) {
                $path = $prefix.'/'.$slug;
                $copy = config('toolhub.'.$hub.'.'.$locale);
                self::assertIsArray($copy, $path.'/direct locale map');
                $response = $this->get($path)->assertOk()->assertViewIs('pages.toolhub');
                $dom = $this->xpath($response->getContent());
                $this->assertDirection($dom, $locale, $dir, $path);
                self::assertSame($copy['h1a'].' '.$copy['h1b'], $dom->evaluate('normalize-space(//h1)'), $path.'/heading');
                self::assertSame($copy['meta_d'], $dom->evaluate('string(//meta[@name="description"]/@content)'), $path.'/description');
                self::assertSame('example.com', $dom->evaluate('string(//input[@id="hub-input"]/@placeholder)'), $path.'/example');
                self::assertSame('ltr', $dom->evaluate('string(//input[@id="hub-input"]/@dir)'), $path.'/technical input direction');
                foreach ($copy['faq'] as $i => $faq) {
                    $item = '(//details[contains(@class,"lk-faq-item")])['.($i + 1).']';
                    self::assertSame($faq['q'], $dom->evaluate('string('.$item.'/summary)'), $path.'/FAQ question');
                    self::assertSame($faq['a'], $dom->evaluate('string('.$item.'/p)'), $path.'/FAQ answer');
                }
                $other = $hub === 'dns' ? 'network' : 'dns';
                $response->assertSeeText(config('toolhub.'.$other.'.'.$locale.'.t'));
                $tabCount = $hub === 'network' ? count(config('toolhub.network.checks')) : 0;
                self::assertSame((float) $tabCount, $dom->evaluate('count(//*[@id="hub-tabs"]/button)'), $path.'/existing tab controls');
                if ($hub === 'network') {
                    foreach (config('toolhub.network.checks') as $i => $key) {
                        $tab = '(//*[@id="hub-tabs"]/button)['.($i + 1).']';
                        self::assertSame($key, $dom->evaluate('string('.$tab.'/@data-check)'), $path.'/tab identity and order');
                        self::assertSame($this->expectedLookupLabel($key, $locale),
                            $dom->evaluate('normalize-space('.$tab.')'), $path.'/tab label '.$key);
                    }
                }
                $group = $hub === 'dns' ? 'records' : 'network';
                foreach (config('lookup.types') as $key => $tool) {
                    if ($tool['group'] === $group) {
                        $this->assertLookupCard($dom, $key, $this->expectedLookupLabel($key, $locale), $path);
                    }
                }
            }
        }
        Http::assertNothingSent();
    }

    public function test_lookup_selector_and_related_cards_use_native_navigation_labels(): void
    {
        $this->withoutExceptionHandling();
        foreach (self::DIRECTIONS as $locale => $dir) {
            $review = in_array($locale, self::REVIEW, true);
            $prefix = $review ? self::FIXTURE_PREFIX.'/'.$locale : ($locale === 'fa' ? '' : '/'.$locale);
            $path = $prefix.'/lookup/a';
            $response = $this->get($path)->assertOk()->assertViewIs('pages.lookup');
            $dom = $this->xpath($response->getContent());
            $this->assertDirection($dom, $locale, $dir, $path);
            $row = 0;
            $types = config('lookup.types');
            foreach (config('lookup.groups') as $group => $names) {
                $optgroup = '(//*[@id="lk-type"]/optgroup)['.(++$row).']';
                $groupLabel = $review ? config('lookup-navigation.groups.'.$group.'.'.$locale) : $names[$locale];
                self::assertSame($groupLabel, $dom->evaluate('string('.$optgroup.'/@label)'), $path.'/'.$group);
                $column = 0;
                foreach ($types as $key => $tool) {
                    if ($tool['group'] !== $group) {
                        continue;
                    }
                    $option = '('.$optgroup.'/option)['.(++$column).']';
                    $label = $this->expectedLookupLabel($key, $locale);
                    self::assertSame($label, $dom->evaluate('string('.$option.')'), $path.'/'.$key);
                    if ($key !== 'a') {
                        $this->assertLookupCard($dom, $key, $label, $path);
                    }
                }
            }
            self::assertSame((float) count($types), $dom->evaluate('count(//*[@id="lk-type"]//option)'), $path.'/existing options');
        }
        Http::assertNothingSent();
    }

    private function expectedLookupLabel(string $key, string $locale): string
    {
        return in_array($locale, self::REVIEW, true)
            ? config('lookup-navigation.labels.'.$key.'.'.$locale)
            : config('lookup.types.'.$key.'.'.$locale.'.t');
    }

    public function test_all_lookup_tools_render_complete_native_detail_copy_in_shared_view(): void
    {
        $this->withoutExceptionHandling();
        foreach (self::DIRECTIONS as $locale => $dir) {
            $review = in_array($locale, self::REVIEW, true);
            $prefix = $review ? self::FIXTURE_PREFIX.'/'.$locale : ($locale === 'fa' ? '' : '/'.$locale);
            foreach (array_keys(config('lookup.types')) as $record) {
                $path = $prefix.'/lookup/'.$record;
                $source = config('lookup.types.'.$record);
                $copy = $review ? config('lookup-record-copy.'.$record.'.'.$locale) : $source[$locale];
                self::assertIsArray($copy, $path.'/direct locale map');
                $response = $this->get($path)->assertOk()->assertViewIs('pages.lookup');
                $dom = $this->xpath($response->getContent());
                $this->assertDirection($dom, $locale, $dir, $path);
                if ($locale === 'fa' && $record === 'ping') {
                    // The specific Persian search title shipped in #999 includes its own brand suffix.
                    self::assertSame('تست پینگ سایت و IP آنلاین | اندازه‌گیری تأخیر TCP | سرورنت', $dom->evaluate('string(//title)'), $path.'/title');
                } else {
                    self::assertStringStartsWith($copy['meta_t'].' — ', $dom->evaluate('string(//title)'), $path.'/title');
                }
                self::assertSame($copy['h1a'].' '.$copy['h1b'], $dom->evaluate('normalize-space(//h1)'), $path.'/heading');
                self::assertSame($copy['meta_d'], $dom->evaluate('string(//meta[@name="description"]/@content)'), $path.'/description');
                self::assertSame($copy['lead'], $dom->evaluate('string(//section[contains(@class,"hero-sub")]//p[contains(@class,"lead")])'), $path.'/lead');
                self::assertSame($copy['placeholder'] ?? $source[$review ? 'en' : $locale]['placeholder'],
                    $dom->evaluate('string(//*[@id="lk-input"]/@placeholder)'), $path.'/example');
                self::assertSame('ltr', $dom->evaluate('string(//*[@id="lk-input"]/@dir)'), $path.'/technical input direction');
                self::assertSame($record, $dom->evaluate('string(//*[@id="lk-form"]/@data-type)'), $path.'/unchanged type');
                self::assertSame($source['kind'], $dom->evaluate('string(//*[@id="lk-form"]/@data-kind)'), $path.'/unchanged form kind');
                $response->assertSeeText($copy['intro']);
                self::assertSame((float) count($copy['faq']),
                    $dom->evaluate('count(//details[contains(@class,"lk-faq-item")])'), $path.'/FAQ length');
                $schema = [];
                foreach ($dom->query('//script[@type="application/ld+json"]') as $script) {
                    $entry = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
                    if (is_string($entry['@type'] ?? null)) {
                        $schema[$entry['@type']] = $entry;
                    }
                }
                self::assertSame($copy['meta_t'], $schema['WebApplication']['name'] ?? null, $path.'/structured title');
                $schemaFaq = $schema['FAQPage']['mainEntity'] ?? [];
                self::assertCount(count($copy['faq']), $schemaFaq, $path.'/structured FAQ length');
                foreach ($copy['faq'] as $i => $faq) {
                    $item = '(//details[contains(@class,"lk-faq-item")])['.($i + 1).']';
                    self::assertSame($faq['q'], $dom->evaluate('string('.$item.'/summary)'), $path.'/FAQ question');
                    self::assertSame($faq['a'], $dom->evaluate('string('.$item.'/p)'), $path.'/FAQ answer');
                    self::assertSame($faq['q'], $schemaFaq[$i]['name'] ?? null, $path.'/structured question');
                    self::assertSame($faq['a'], $schemaFaq[$i]['acceptedAnswer']['text'] ?? null, $path.'/structured answer');
                }
            }
        }
        Http::assertNothingSent();
    }

    private function assertLookupCard(DOMXPath $dom, string $key, string $label, string $path): void
    {
        $href = lroute('lookup', $key);
        $card = '//a[@class="lk-tile" and @href="'.$href.'"]/span';
        self::assertSame($label, $dom->evaluate('string('.$card.')'), $path.'/related card '.$key);
    }

    public function test_review_routes_do_not_open_the_four_new_public_prefixes(): void
    {
        foreach (self::REVIEW as $locale) {
            self::assertFalse(Route::has($locale.'.blog'));
            $this->get('/'.$locale.'/blog/git-basics-for-deployment')->assertNotFound();
            self::assertFalse(Route::has($locale.'.lookup'));
            $this->get('/'.$locale.'/lookup/soa')->assertNotFound();
        }
    }

    /** @return array<string, array<string, array{title: string, excerpt: string, tags: array, content: string}>> */
    private function seedReviewedArticles(): array
    {
        $paths = glob(resource_path('content/growth/*.json'));
        self::assertNotEmpty($paths, 'The reviewed article inventory must not be empty.');

        $articles = [];
        foreach ($paths as $path) {
            $slug = basename($path, '.json');
            $source = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            $overlay = json_decode(file_get_contents(resource_path('content/growth-locales/'.$slug.'.json')),
                true, flags: JSON_THROW_ON_ERROR);
            self::assertSame($slug, $source['slug']);
            self::assertSame($slug, $overlay['slug']);
            self::assertSame(1, $overlay['schema']);
            self::assertSame(hash_file('sha256', $path), $overlay['source_sha256']);
            self::assertSame(self::LEGACY, array_keys($source['translations']));
            self::assertSame(self::REVIEW, array_keys($overlay['translations']));
            $translations = $source['translations'] + $overlay['translations'];

            $post = Post::create([
                'type' => 'blog', 'slug' => $slug, 'status' => 'published',
                'category' => $source['category'], 'icon' => $source['icon'],
                'cover' => 'a', 'reading' => $source['reading'], 'published_at' => now(),
            ]);
            foreach ($translations as $locale => $copy) {
                $post->translations()->create([
                    'locale' => $locale, 'title' => $copy['title'], 'excerpt' => $copy['excerpt'],
                    'content' => $copy['content'], 'tags' => $copy['tags'],
                ]);
            }
            $articles[$slug] = $translations;
        }

        return $articles;
    }

    private function listingPath(string $locale): string
    {
        if (in_array($locale, self::REVIEW, true)) {
            return self::FIXTURE_PREFIX.'/'.$locale.'/blog';
        }

        return $locale === 'fa' ? '/blog' : '/'.$locale.'/blog';
    }

    private function assertDirection(DOMXPath $dom, string $locale, string $dir, string $label): void
    {
        self::assertSame($locale, $dom->evaluate('string(/html/@lang)'), $label.'/lang');
        self::assertSame($dir, $dom->evaluate('string(/html/@dir)'), $label.'/dir');
    }

    private function xpath(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            self::assertTrue($doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET));
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($doc);
    }
}
