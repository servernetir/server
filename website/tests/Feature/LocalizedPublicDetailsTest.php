<?php

namespace Tests\Feature;

use App\Models\PhysicalServer;
use App\Models\Post;
use App\Models\ServerPart;
use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LocalizedPublicDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_routes_require_real_translations_and_link_to_the_published_language(): void
    {
        config([
            'international-market.home_only_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_menu_locales' => InternationalMarket::PILOT_LOCALES,
        ]);
        $name = ['fa' => 'مدل آزمایشی', 'en' => 'Fixture model', 'fr' => 'Modèle de test'];
        $copy = ['fa' => 'توضیحات نمونه', 'en' => 'Fixture description', 'fr' => 'Description française'];
        PhysicalServer::create([
            'slug' => 'test-model', 'active' => true, 'brand' => 'hp', 'name' => $name, 'tag' => $copy,
            'body' => $copy, 'hero_d' => $copy, 'description' => $copy, 'price_contact' => true,
        ]);
        ServerPart::create([
            'slug' => 'test-disk', 'category' => 'disk', 'active' => true, 'brand' => 'hp',
            'name' => $name, 'body' => $copy, 'summary' => $copy, 'tagline' => $copy, 'price_contact' => true,
        ]);
        $doc = Post::create(['slug' => 'uploading-your-website', 'type' => 'kb', 'status' => 'published', 'category' => 'hosting']);
        foreach (['en', 'fr'] as $locale) {
            $doc->translations()->create([
                'locale' => $locale, 'title' => $name[$locale], 'excerpt' => $copy[$locale], 'content' => '<p>'.$copy[$locale].'</p>',
            ]);
        }

        foreach (['/servers/test-model', '/parts/disk/test-disk', '/docs/uploading-your-website'] as $path) {
            $response = $this->get('https://servernet.cloud/fr'.$path)->assertOk()
                ->assertSee($name['fr'])->assertSee('lang="fr"', false);
            $html = $response->getContent();
            self::assertStringContainsString('rel="canonical" href="https://servernet.cloud/fr'.$path.'"', $html);
            self::assertStringContainsString('hreflang="en" href="https://servernet.cloud/en'.$path.'"', $html);
            $this->get('https://servernet.cloud/en'.$path)->assertOk()
                ->assertSee('hreflang="fr" href="https://servernet.cloud/fr'.$path.'"', false);
            $this->get('https://servernet.cloud/az'.$path)->assertNotFound();
        }

        foreach (['/sitemap.xml', '/sitemaps/hardware.xml'] as $map) {
            $xml = $this->get('https://servernet.cloud'.$map)->assertOk()->getContent();
            foreach (['/parts/disk/test-disk', '/servers/test-model'] as $url) {
                self::assertSame(1, substr_count($xml, '/fr'.$url.'</loc>'));
                self::assertStringNotContainsString('/az'.$url.'</loc>', $xml);
            }
        }
        $this->get('https://servernet.cloud/fr/parts/ram/test-disk')->assertNotFound();
        $this->get('https://servernet.cloud/fr/parts/disk')->assertOk()->assertSee('/fr/parts/disk/test-disk');
        $this->get('https://servernet.cloud/fr/docs')->assertOk()->assertSee('/fr/docs/uploading-your-website');
        $article = Post::create(['slug' => 'translated-blog-entry', 'type' => 'blog', 'status' => 'published', 'category' => 'hosting']);
        $article->translations()->create([
            'locale' => 'fr', 'title' => 'Article complet', 'excerpt' => 'Extrait traduit', 'content' => '<p>Article traduit.</p>',
        ]);
        \Illuminate\Support\Facades\Cache::forget('blog.index.blog.fr');
        $this->get('https://servernet.cloud/fr/blog')->assertOk()
            ->assertSee('Article complet')->assertSee('/fr/blog/translated-blog-entry');
        $this->get('https://servernet.cloud/fr/knowledge')->assertOk()
            ->assertSee('/fr/blog/translated-blog-entry');
        $this->get('https://servernet.cloud/fr/blog/translated-blog-entry')->assertOk()
            ->assertSee('Article traduit.');

    }
}
