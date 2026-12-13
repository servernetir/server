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

class BlogListingPresentationLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_has_native_calendar_copy_and_accessible_pagination_in_every_locale(): void
    {
        Http::preventStrayRequests();
        config(['blog.per_page' => 1]);

        $expected = [
            'fa' => ['rtl', '۲۸ آبان ۱۴۰۵', 'صفحه‌بندی بلاگ'],
            'en' => ['ltr', '19 Nov 2026', 'Blog pagination'],
            'tr' => ['ltr', '19 Kasım 2026', 'Blog sayfaları'],
            'ru' => ['ltr', '19 ноября 2026', 'Страницы блога'],
            'az' => ['ltr', '19 noyabr 2026', 'Bloq səhifələri'],
            'fr' => ['ltr', '19 novembre 2026', 'Pages du blog'],
            'ar' => ['rtl', '19 نوفمبر 2026', 'صفحات المدونة'],
        ];

        foreach (['2026-11-19', '2026-11-20'] as $index => $date) {
            $post = Post::create([
                'slug' => 'listing-date-fixture-'.$index,
                'type' => 'blog',
                'category' => 'hosting',
                'status' => 'published',
                'published_at' => $date,
            ]);

            foreach (array_keys($expected) as $locale) {
                $post->translations()->create([
                    'locale' => $locale,
                    'title' => 'Fixture '.$locale,
                    'excerpt' => '',
                    'content' => '<p>Fixture</p>',
                    'tags' => [],
                ]);
            }
        }

        foreach ($expected as $locale => [$direction, $date, $pagination]) {
            $path = '/__test-blog-listing/'.$locale;
            Route::get($path, [BlogController::class, 'index'])->middleware(['web', 'locale:'.$locale]);
            $response = $this->get($path.'?page=2')->assertOk()->assertViewIs('pages.blog');
            $doc = new DOMDocument;
            $previous = libxml_use_internal_errors(true);
            try {
                self::assertTrue($doc->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET));
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
            $dom = new DOMXPath($doc);
            $nav = '//nav[contains(@class,"blog-pager")]';
            self::assertSame($locale, $dom->evaluate('string(/html/@lang)'));
            self::assertSame($direction, $dom->evaluate('string(/html/@dir)'));
            self::assertSame($date, $dom->evaluate('string(//article//time[@datetime="2026-11-19"])'));
            self::assertSame($pagination, $dom->evaluate('string('.$nav.'/@aria-label)'));
            self::assertSame(1.0, $dom->evaluate('count('.$nav.'/a[@aria-current="page"])'));
            self::assertStringEndsWith('?page=2', $dom->evaluate('string('.$nav.'/a[@aria-current="page"]/@href)'));
            self::assertSame(0.0, $dom->evaluate('count('.$nav.'/a[contains(@href,"page=1")])'));
        }
    }
}
