<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RelatedCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_native_article_products_and_estimates_without_unpublished_or_cross_language_links(): void
    {
        Http::preventStrayRequests();
        $map = [
            'n8n-automation-for-business' => null,
            'comfyui-hourly-gpu-guide' => 'comfyui-gpu-cost',
            'hourly-vs-monthly-billing' => 'vps-hourly-vs-monthly',
        ];
        foreach ($map as $slug => $tool) {
            $post = Post::create(['slug' => $slug, 'type' => 'blog', 'category' => 'ai',
                'status' => 'published', 'published_at' => now()->subDay()]);
            foreach (['fa', 'en', 'tr'] as $lang) {
                PostTranslation::create(['post_id' => $post->id, 'locale' => $lang,
                    'title' => $lang.' '.$slug, 'excerpt' => 'Example', 'content' => '<p>Example</p>']);
            }
        }
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $lang => $prefix) {
            foreach ($map as $slug => $tool) {
                if ($tool) {
                    config(["webtools.categories.convert.tools.$tool.$lang.t" => 'Estimate '.$lang]);
                }
                $html = $this->get($prefix.'/blog/'.$slug)->assertOk()->getContent();
                $document = new \DOMDocument;
                @$document->loadHTML($html);
                $xpath = new \DOMXPath($document);
                if ($tool) {
                    self::assertSame(1, $xpath->query('//a[@href="'.url($prefix.'/webtools/'.$tool).'"]')->length);
                } else {
                    $links = $xpath->query('//a[contains(@class,"bp-author-cta")] | //div[contains(@class,"sol-cta-btns")]/a');
                    self::assertSame(2, $links->length);
                    foreach ($links as $link) {
                        self::assertSame($prefix.'/cloud/n8n', parse_url($link->getAttribute('href'), PHP_URL_PATH));
                    }
                }
            }
            $key = 'webtools.categories.convert.tools.ai-token-cost.'.$lang.'.t';
            $properties = ['calculatorSlug' => 'ai-token-cost', 'calculatorClass' => 'ai-btn'];
            app()->setLocale($lang);
            config([$key => null]);
            self::assertSame('', trim(view('partials.related-calculator', $properties)->render()));
            config([$key => 'Local estimate']);
            $rendered = view('partials.related-calculator', $properties)->render();
            self::assertStringContainsString('href="'.url($prefix.'/webtools/ai-token-cost').'"', $rendered);
            self::assertStringContainsString('Local estimate', $rendered);
        }
        Http::assertNothingSent();
    }
}
