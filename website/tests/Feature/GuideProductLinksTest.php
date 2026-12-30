<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostTranslation;
use App\Services\DocsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GuideProductLinksTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    public function test_every_mapped_guide_resolves_to_a_named_product_in_every_language(): void
    {
        $maps = [];
        foreach (['category_products', 'post_products', 'doc_category_products', 'doc_products'] as $group) {
            foreach ((array) config('blog.'.$group) as $key => $map) {
                $maps[json_encode($map)] = [$group.'.'.$key, $map];
            }
        }

        foreach (self::LOCALES as $locale) {
            app()->setLocale($locale);
            foreach ($maps as [$name, $map]) {
                $product = guide_product($map);
                $this->assertNotNull($product, $locale.' '.$name);
                // The other four languages get their own address from the live page gates.
                if (in_array($locale, ['fa', 'en', 'tr'], true)) {
                    $this->assertStringStartsWith(url($locale === 'fa' ? '/' : '/'.$locale), $product['href'], $locale.' '.$name);
                }
                foreach (['title', 'desc'] as $field) {
                    $this->assertNotSame('', $product[$field], $locale.' '.$name);
                    $this->assertDoesNotMatchRegularExpression('/^[a-z-]+\.[a-z_.-]+$|:[a-z]+\b/', $product[$field], $locale.' '.$name);
                }
            }
        }

        app()->setLocale('en');
        $this->assertSame(url('/en/cloud'), blog_related_product('cloud', 'choosing-vps-specs')['href']);
        $this->assertSame(url('/en/gpu/jupyter'), blog_related_product('tutorial', 'jupyter-hourly-gpu-guide')['href']);
        $this->assertSame(url('/en/hosting/email'), blog_related_product('tutorial', 'imap-vs-pop3')['href']);
        $this->assertNull(guide_product(['kind' => 'gpu_app', 'slug' => 'missing']));
    }

    public function test_knowledge_articles_link_to_their_product_and_account_articles_do_not(): void
    {
        Http::preventStrayRequests();
        foreach (['connecting-to-linux-server-ssh' => 'servers', 'setting-up-spf-for-your-domain' => 'email', 'refund-policy-explained' => 'billing'] as $slug => $category) {
            $post = Post::create(['slug' => $slug, 'type' => 'kb', 'category' => $category, 'status' => 'published', 'published_at' => '2026-08-02 08:00:00']);
            foreach (['fa', 'en'] as $locale) {
                PostTranslation::create(['post_id' => $post->id, 'locale' => $locale, 'title' => $locale.' guide', 'excerpt' => 'Fixture excerpt', 'content' => '<p>Fixture body.</p>']);
            }
        }
        DocsRepository::flush();

        foreach (['' => 'fa', '/en' => 'en'] as $prefix => $locale) {
            $server = $this->get($prefix.'/docs/connecting-to-linux-server-ssh')->assertOk()->getContent();
            $this->assertSame(1, substr_count($server, 'data-related-service'));
            $this->assertStringContainsString('href="'.url($prefix.'/vps/linux').'">'.lc(config('catalog.vps.linux'))['t'], $server);
            $this->get($prefix.'/docs/setting-up-spf-for-your-domain')->assertOk()->assertSee('style="margin-top:12px" href="'.url($prefix.'/hosting/email').'">', false);
            $this->get($prefix.'/docs/refund-policy-explained')->assertOk()->assertDontSee('data-related-service', false);
        }
        Http::assertNothingSent();
    }
}
