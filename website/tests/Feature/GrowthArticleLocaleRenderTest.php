<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\BlogController;
use App\Models\Post;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Render the real blog against reviewed public copy, never the production CMS. */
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
                self::assertSame('', $dom->evaluate('string(//meta[@name="robots" and contains(@content,"noindex")]/@content)'), $label.'/not a fallback');

                if (in_array($locale, self::REVIEW, true)) {
                    foreach ($dom->query('//article[@id="bp-article"]//pre') as $pre) {
                        self::assertSame('ltr', $pre->getAttribute('dir'), $label.'/copyable code direction');
                    }
                }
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
                $this->assertDirection($this->xpath($response->getContent()), $locale, $dir, $path);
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

    public function test_review_routes_do_not_open_the_four_new_public_blog_prefixes(): void
    {
        foreach (self::REVIEW as $locale) {
            self::assertFalse(Route::has($locale.'.blog'));
            $this->get('/'.$locale.'/blog/git-basics-for-deployment')->assertNotFound();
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
