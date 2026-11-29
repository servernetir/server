<?php

namespace Tests\Feature;

use App\Models\Post;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InternationalKnowledgeParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_knowledge_hub_keeps_real_published_entries_and_labels_untranslated_destinations(): void
    {
        Http::preventStrayRequests();
        config(['international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => ['ru' => ['knowledge'], 'az' => ['knowledge']]]);

        $this->article('published-guide', 'blog', 'hosting', 'en');
        $this->article('persian-only-guide', 'blog', 'hosting', 'fa');
        $this->article('draft-only-guide', 'blog', 'hosting', 'en', 'draft');
        $this->article('ssh-guide-a', 'kb', 'servers', 'en');
        $this->article('ssh-guide-b', 'kb', 'servers', 'en');

        $urls = ['fa' => url('/knowledge'), 'en' => url('/en/knowledge'), 'tr' => url('/tr/knowledge'),
            'ru' => url('/ru/knowledge'), 'az' => url('/az/knowledge'), 'x-default' => url('/knowledge')];

        foreach (['fa', 'en', 'tr', 'ru', 'az'] as $locale) {
            $response = $this->get($urls[$locale].'?utm_source=example')->assertOk()->assertViewIs('pages.knowledge');
            $doc = new DOMDocument;
            @$doc->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET);
            $x = new DOMXPath($doc);
            $this->assertSame($locale, $x->evaluate('string(/html/@lang)'));
            $this->assertSame($urls[$locale], $x->evaluate('string(//head/link[@rel="canonical"]/@href)'));
            $alternates = [];
            foreach ($x->query('//head/link[@rel="alternate" and @hreflang]') as $link) {
                $alternates[$link->getAttribute('hreflang')] = $link->getAttribute('href');
            }
            $this->assertEquals($urls, $alternates);
            $this->assertSame(1, $x->query('//main//input[@id="kb-search"]')->length);

            if (in_array($locale, ['ru', 'az'], true)) {
                $this->assertStringContainsString(__('knowledge-public.kb_h1a', [], $locale), $x->evaluate('string(//main//h1)'));
                $this->assertSame(1, $x->query('//main//*[@id="kb-articles"]//article')->length);
                $this->assertSame(url('/en/blog/published-guide'), $x->evaluate('string(//main//*[@id="kb-articles"]//h3/a[@hreflang="en"]/@href)'));
                $this->assertSame(url('/en/docs/ssh-guide-a'), $x->evaluate('string(//main//*[@id="docs"]//a[@hreflang="en"]/@href)'));
                $this->assertStringContainsString(__('knowledge-public.docs_count', ['count' => 2], $locale), $x->evaluate('string(//main//*[@id="docs"]//small)'));
                $this->assertSame(url('/en/developers/platform'), $x->evaluate('string(//main//*[@id="developers"]//a[@hreflang="en"]/@href)'));
                $this->assertSame(0, $x->query('//main//form')->length);
                $response->assertDontSee('draft-only-guide')->assertDontSee('persian-only-guide');
                $this->get('/'.$locale.'/docs/ssh-guide-a')->assertNotFound();
                $this->post('/'.$locale.'/knowledge')->assertStatus(405);
            }
        }
        $this->get('/sitemaps/docs.xml')->assertOk()->assertSee($urls['ru'])->assertSee($urls['az']);
        config(['knowledge.learning' => [['en' => ['t' => 'unreviewed']]]]);
        $this->get('/ru/knowledge')->assertNotFound();
        Http::assertNothingSent();
    }

    private function article(string $slug, string $type, string $category, string $locale, string $status = 'published'): void
    {
        $post = Post::create(['slug' => $slug, 'type' => $type, 'status' => $status, 'category' => $category, 'published_at' => now()]);
        $post->translations()->create(['locale' => $locale, 'slug' => $slug, 'title' => 'Fixture '.$slug, 'excerpt' => 'Fixture excerpt', 'content' => '<p>Fixture body</p>']);
    }
}
