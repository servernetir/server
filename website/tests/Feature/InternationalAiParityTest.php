<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Models\Setting;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\AiGatewayFixture;
use Tests\TestCase;

class InternationalAiParityTest extends TestCase
{
    use AiGatewayFixture, RefreshDatabase;

    private const PATHS = ['fa' => '/ai', 'en' => '/en/ai', 'tr' => '/tr/ai', 'ru' => '/ru/ai', 'az' => '/az/ai'];

    public function test_five_ai_landing_pages_use_the_same_read_only_featured_models_and_localized_seo(): void
    {
        Http::preventStrayRequests();
        $this->sellableCatalog(modelOver: ['context_tokens' => 128000]);
        $small = $this->createModel('small-fixture-chat', 'chat', 'active', 4096);
        $this->createModel('hidden-fixture-chat', 'chat', 'disabled', 256000);
        $this->createModel('other-fixture-mode', 'embedding', 'active', 256000);
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => ['ru' => ['ai'], 'az' => ['ai']],
        ]);

        $before = $this->catalogueRows();
        $urls = $this->urls('fa', 'en', 'tr', 'ru', 'az');
        $alternates = $urls + ['x-default' => $urls['fa']];
        $headings = [];
        $titles = [];
        foreach (self::PATHS as $locale => $path) {
            $response = $this->get($path.'?utm_source=parity-fixture')->assertOk()->assertViewIs('pages.ai.home');
            $dom = $this->document($response->getContent());
            $this->assertSame($locale, $dom->evaluate('string(/html/@lang)'), $path);
            $this->assertSame($locale === 'fa' ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $path);
            $this->assertSame(1, $dom->query('//head/link[@rel="canonical"]')->length, $path);
            $this->assertSame($urls[$locale], $dom->evaluate('string(//head/link[@rel="canonical"]/@href)'), $path);
            $this->assertSame($urls[$locale], $dom->evaluate('string(//head/meta[@property="og:url"]/@content)'), $path);
            $this->assertEquals($alternates, $this->alternates($dom), $path);
            $this->assertSame(1, $dom->query('//main//*[@data-ai-workspace]//h1')->length, $path);
            $headings[$locale] = trim($dom->evaluate('string(//main//h1)'));
            $titles[$locale] = trim($dom->evaluate('string(//head/title)'));

            $cards = $response->viewData('models');
            $this->assertSame([$this->model->slug, $small->slug], $cards->pluck('model.slug')->all(), $path);
            $this->assertTrue($cards->first()['state']['ready'], $path);
            $this->assertSame(count($before), $response->viewData('count'));
            $this->assertEqualsCanonicalizing(['chat', 'embedding'], $response->viewData('categories'));
            $this->assertSame(2, $dom->query('//main//button[@data-ai-compare-add]')->length);
            $this->assertSame(3, $dom->query('//main//section[contains(concat(" ", normalize-space(@class), " "), " ai-faq ")]//details')->length);
            $response->assertDontSee('supplier-only/')->assertDontSee('sk-test');

            if (in_array($locale, ['ru', 'az'], true)) {
                $this->assertSame(1, $dom->query('//main//*[@id="ai-english-handoff"]')->length);
                $this->assertGreaterThan(0, $dom->query('//main//a[@href="'.url('/en/ai/models').'"]')->length);
                $this->assertGreaterThan(0, $dom->query('//main//a[@href="'.url('/en/ai/models/'.$this->model->slug).'"]')->length);
                $this->assertGreaterThan(0, $dom->query('//main//a[@href="https://console.servernet.cloud/en/account/ai"]')->length);
                $this->assertSame(0, $dom->query('//main//form[translate(@method,"POST","post")="post"]')->length);
                $this->assertDoesNotMatchRegularExpression('~\b(?:ai(?:-landing|_experience|_model|_studio)?|search-growth)\.[a-z0-9_.-]+~i',
                    $dom->evaluate('string(//main)'), $path);
                foreach (['/ai/models', '/ai/models/'.$this->model->slug, '/ai/docs', '/account/ai', '/v1/models'] as $unpublished) {
                    $this->get('/'.$locale.$unpublished)->assertNotFound();
                }
                foreach ([$path, '/'.$locale.'/v1/chat/completions'] as $readOnly) {
                    $blocked = $this->postJson($readOnly);
                    $this->assertContains($blocked->getStatusCode(), [404, 405], $readOnly);
                    $this->assertDoesNotMatchRegularExpression('/\bPOST\b/i', (string) $blocked->headers->get('Allow'), $readOnly);
                }
            }
        }

        foreach ([$headings, $titles] as $copy) {
            foreach (['ru', 'az'] as $locale) {
                $this->assertNotSame('', $copy[$locale]);
                $this->assertNotSame($copy['en'], $copy[$locale]);
            }
            $this->assertNotSame($copy['ru'], $copy['az']);
        }

        Setting::put('ai_sales_open', '0');
        $this->get('/ru/ai')->assertOk()->assertViewIs('pages.ai.home')
            ->assertViewHas('models', fn ($cards) => $cards->first()['state']['ready'] === false);
        $this->assertSame($before, $this->catalogueRows());
        foreach (['ai_calls', 'ai_usage', 'ai_reservations', 'credit_ledger'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        Http::assertNothingSent();
    }

    public function test_partial_or_disabled_ai_parity_does_not_advertise_compact_guides_as_full_pages(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => ['ru' => ['ai']],
        ]);
        $expected = $this->urls('fa', 'en', 'tr', 'ru') + ['x-default' => url('/ai')];
        foreach (['en', 'ru'] as $locale) {
            $html = $this->get(self::PATHS[$locale])->assertOk()->assertViewIs('pages.ai.home')->getContent();
            $this->assertEquals($expected, $this->alternates($this->document($html)));
        }
        $guide = $this->get('/az/ai')->assertOk()->assertViewIs('pages.international-market')->getContent();
        $this->assertEquals($this->urls('az'), $this->alternates($this->document($guide)));

        config(['international-market.shared_public_pages' => []]);
        foreach (['ru', 'az'] as $locale) {
            $guide = $this->get(self::PATHS[$locale])->assertOk()->assertViewIs('pages.international-market')->getContent();
            $this->assertEquals($this->urls('ru', 'az'), $this->alternates($this->document($guide)));
        }
        Http::assertNothingSent();
    }

    private function createModel(string $slug, string $category, string $status, int $context): AiModel
    {
        return AiModel::create(['ai_provider_id' => $this->provider->id, 'slug' => $slug,
            'upstream_model' => 'supplier-only/'.$slug, 'name' => ucfirst($slug),
            'category' => $category, 'status' => $status, 'context_tokens' => $context]);
    }

    private function catalogueRows(): array
    {
        return AiModel::orderBy('id')->get()->map(fn (AiModel $model) => $model->getRawOriginal())->all();
    }

    private function urls(string ...$locales): array
    {
        return array_combine($locales, array_map(fn ($locale) => url(self::PATHS[$locale]), $locales));
    }

    private function alternates(DOMXPath $dom): array
    {
        $links = [];
        foreach ($dom->query('//head/link[@rel="alternate" and @hreflang]') as $node) {
            $code = $node->getAttribute('hreflang');
            $this->assertArrayNotHasKey($code, $links, 'Repeated hreflang '.$code);
            $links[$code] = $node->getAttribute('href');
        }

        return $links;
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($document);
    }
}
