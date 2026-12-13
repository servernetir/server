<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostTranslation;
use App\Services\EditorialPublication;
use App\Services\EditorialTranslationQueue;
use App\Services\EditorialTranslator;
use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class EditorialTranslationTest extends TestCase
{
    use RefreshDatabase;

    private function createArticle(string $slug, string $status, $date, array $locales): Post
    {
        $post = Post::create(['slug' => $slug, 'type' => 'blog', 'category' => 'hosting',
            'status' => $status, 'published_at' => $date]);
        foreach ($locales as $locale) {
            $post->translations()->create(['locale' => $locale, 'title' => 'Source title '.$locale,
                'excerpt' => 'Source description', 'content' => '<h2>Section title</h2><p>Real text here.</p>',
                'tags' => ['Hosting'], 'auto' => false]);
        }

        return $post;
    }

    public function test_new_drafts_and_recent_posts_take_priority_then_archive_and_existing_rows_are_preserved(): void
    {
        $locales = array_keys(EditorialTranslator::LANGUAGES);
        $already = array_values(array_diff($locales, ['fr']));
        $this->createArticle('old-guide', 'published', now()->subMonths(3), $already);
        $this->createArticle('recent-guide', 'published', now()->subDay(), $already);
        $draft = $this->createArticle('planned-guide', 'draft', now()->addHour(), $already);
        $this->createArticle('private-draft', 'draft', null, ['en']);

        $translator = $this->mock(EditorialTranslator::class);
        $result = app(EditorialTranslationQueue::class)->run(3, true);
        $this->assertSame([['planned-guide', 'fr'], ['recent-guide', 'fr'], ['old-guide', 'fr']], $result['examples']);
        $this->assertSame(0, $result['attempted']);
        $this->assertSame(6, $draft->translations()->count());

        $translator->shouldReceive('enabled')->once()->andReturn(true);
        $translator->shouldReceive('translateEntry')->once()->withArgs(fn ($source, $locale) =>
            $source->post_id === $draft->id && $source->locale === 'en' && $locale === 'fr')
            ->andReturn(['title' => 'Guide français', 'excerpt' => 'Extrait', 'content' => '<p>Guide traduit.</p>', 'tags' => []]);
        $result = app(EditorialTranslationQueue::class)->run(1, false);
        $this->assertSame(1, $result['created']);
        $this->assertSame('Source title en', $draft->translations()->where('locale', 'en')->value('title'));
        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_translator_preserves_markup_links_and_commands_and_rejects_missing_segments(): void
    {
        $source = new PostTranslation(['locale' => 'en', 'title' => 'DNS guide', 'excerpt' => 'DNS details',
            'content' => '<h2>Checking records</h2><p>Read <a href="/en/docs/dns">DNS guide</a>.</p><pre><code>dig example.com</code></pre>']);
        $translator = new class extends EditorialTranslator {
            public array $response = ['Guide DNS', 'Détails DNS', 'Vérifier les enregistrements', 'Lire', 'Guide DNS', '.'];

            protected function call(string $system, string $user, int $maxTokens, int $timeout = 140, bool $stream = false): ?string
            {
                return json_encode($this->response, JSON_THROW_ON_ERROR);
            }
        };
        $translated = $translator->translateEntry($source, 'fr');
        $this->assertNotNull($translated);
        $this->assertSame('Guide DNS', $translated['title']);
        $this->assertStringContainsString('href="/en/docs/dns"', $translated['content']);
        $this->assertStringContainsString('<code>dig example.com</code>', $translated['content']);
        array_pop($translator->response);
        $this->assertNull($translator->translateEntry($source, 'fr'));
    }

    public function test_sitemap_and_internal_links_only_advertise_available_translations(): void
    {
        config(['app.url' => 'https://servernet.cloud', 'international-market.home_only_locales' => InternationalMarket::PILOT_LOCALES]);
        $this->createArticle('guide-localized', 'published', now()->subDay(), ['en', 'fr']);
        $this->createArticle('guide-english', 'published', now()->subDays(2), ['en']);
        $this->createArticle('guide-draft', 'draft', now(), ['en', 'fr']);

        $this->assertSame(['/fr/blog/guide-localized'], array_map(fn ($entry) => parse_url($entry['loc'], PHP_URL_PATH), EditorialPublication::localizedSitemap()));
        $links = app(EditorialPublication::class)->articleBody(
            '<p><a href="/en/blog/guide-localized">Sommaire</a> <a href="/en/blog/guide-english">Détails</a> <a href="/en/blog/guide-draft">Brouillon</a></p>',
            'fr', 'blog', 'another-guide', 'hosting');
        $this->assertStringContainsString('/fr/blog/guide-localized"', $links);
        $this->assertStringContainsString('Détails', $links);
        $this->assertStringNotContainsString('href="/en/', $links);
        $this->assertStringNotContainsString('/guide-draft', $links);
    }
}
