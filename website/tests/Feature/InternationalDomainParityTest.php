<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Services\Domain\DomainSearch;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class InternationalDomainParityTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = ['fa' => '', 'en' => '/en', 'tr' => '/tr', 'ru' => '/ru', 'az' => '/az'];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => [
                'ru' => ['domains', 'domain-transfer'], 'az' => ['domains', 'domain-transfer'],
            ],
        ]);
    }

    public function test_same_domain_pages_render_in_five_languages_with_query_free_seo(): void
    {
        foreach (['/domains' => 'pages.domain-search', '/domains/transfer' => 'pages.domain-transfer'] as $route => $view) {
            foreach (self::LOCALES as $locale => $prefix) {
                $path = $prefix.$route;
                $response = $this->get($path.'?q=brand.example&code=never-forward-me')->assertOk()->assertViewIs($view);
                $doc = $this->document($response->getContent());
                $this->assertSame($locale, $doc->evaluate('string(/html/@lang)'));
                $this->assertSame(url($path), $doc->evaluate('string(//head/link[@rel="canonical"]/@href)'));
                foreach (self::LOCALES as $code => $base) {
                    $this->assertSame(url($base.$route), $doc->evaluate('string(//head/link[@rel="alternate" and @hreflang="'.$code.'"]/@href)'));
                    if ($route === '/domains') {
                        $links = $doc->query('//a[@data-domain-lang-dest="'.$code.'"]');
                        $this->assertSame(2, $links->length);
                        foreach ($links as $link) {
                            $this->assertSame(url($base.$route).'?q=brand.example', $link->getAttribute('href'));
                        }
                    }
                }
                $this->assertSame(url($route), $doc->evaluate('string(//head/link[@hreflang="x-default"]/@href)'));
                if ($route === '/domains') {
                    $this->assertSame(1, $doc->query('//main//form[@id="dm-form"]')->length);
                    $this->assertSame(1, $doc->query('//main//*[@id="dm-results"]')->length);
                    $this->assertSame(1, $doc->query('//head/meta[@name="csrf-token"]')->length);
                } else {
                    $this->assertSame(count((require resource_path('content/domain-transfer.php'))['faqs']['en']), $doc->query('//main//details')->length);
                    $form = '//main//form[contains(@class,"dt-form")]';
                    $consolePrefix = in_array($locale, ['ru', 'az'], true) ? '/en' : $prefix;
                    $this->assertSame('GET', $doc->evaluate('string('.$form.'/@method)'));
                    $this->assertSame('https://console.servernet.cloud'.$consolePrefix.'/account/domains', $doc->evaluate('string('.$form.'/@action)'));
                    $this->assertSame(1, $doc->query($form.'//input[@name="transfer"]')->length);
                    $this->assertSame(1, $doc->query($form.'//input')->length);
                }
                if (! in_array($locale, ['ru', 'az'], true)) {
                    continue;
                }
                if ($route === '/domains') {
                    $this->assertSame(url($path), $doc->evaluate('string(//form[@id="dm-form"]/@action)'));
                    $this->assertSame(__('domains-public.search.dsr_search_btn', [], $locale), $doc->evaluate('string(//*[@id="dm-go"]/*[@class="dm-go-t"])'));
                    $response->assertSee(__('domains-public.search.console_handoff', [], $locale))
                        ->assertSee('fetch("'.addcslashes(url('/en/api/domains/search'), '/').'"', false);
                } else {
                    $this->assertSame(__('domains-public.transfer.title', [], $locale), $doc->evaluate('string(//main//h1)'));
                }
                $this->post($path)->assertStatus(405);
            }
        }
        $this->get('/sitemaps/products.xml')->assertOk()
            ->assertSee(url('/ru/domains/transfer'))->assertSee(url('/az/domains'));
        $this->get('/ru/domains?q%5Bname%5D=brand.example')->assertOk()
            ->assertDontSee('/az/domains?q=', false);
        $this->get('/az/domains?q=https%3A%2F%2Fbrand.example%2Fsecret')->assertOk()
            ->assertDontSee('/ru/domains?q=', false);
        $this->get('/ru/account/domains')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_incomplete_copy_and_disabled_routes_do_not_advertise_equivalence(): void
    {
        Lang::addLines(['domains-public.search.console_handoff' => ''], 'ru');
        $this->get('/ru/domains')->assertNotFound();
        $this->get('/en/domains')->assertOk()->assertDontSee('hreflang="ru"', false)->assertSee('hreflang="az"', false);
        config(['international-market.shared_public_pages.az' => []]);
        $this->get('/az/domains/transfer')->assertNotFound();
        $this->get('/sitemaps/products.xml')->assertOk()->assertDontSee(url('/az/domains'));
        Http::assertNothingSent();
    }

    public function test_transfer_handoff_retains_intent_and_prefills_without_search_or_order(): void
    {
        $url = 'https://console.servernet.cloud/en/account/domains?transfer=Sample.Example';
        $turkish = 'https://console.servernet.cloud/tr/account/domains?transfer=sample.example';
        $this->get($turkish)->assertRedirect('https://console.servernet.cloud/tr/login')
            ->assertSessionHas('url.intended', $turkish);
        $this->get($url)->assertRedirect('https://console.servernet.cloud/en/login')
            ->assertSessionHas('url.intended', $url);
        $customer = Customer::create([
            'email' => 'domain-transfer@example.test', 'phone' => '2025550198',
            'password' => bcrypt('synthetic'), 'status' => 'active', 'locale' => 'en',
        ]);
        $this->mock(DomainSearch::class, static fn ($mock) => $mock->shouldNotReceive('search'));
        $response = $this->actingAs($customer, 'customer')->get($url)->assertOk();
        $doc = $this->document($response->getContent());
        $this->assertSame('sample.example', $doc->evaluate('string(//*[@id="transfer-fqdn"]/@value)'));
        $this->assertSame('post', $doc->evaluate('string(//section[@id="domain-transfer"]//form/@method)'));
        $this->assertSame('/en/account/domains/transfer', parse_url($doc->evaluate('string(//section[@id="domain-transfer"]//form/@action)'), PHP_URL_PATH));
        $this->assertSame(1, $doc->query('//section[@id="domain-transfer"]//input[@name="_token"]')->length);
        foreach (['bad', 'sample.example%2Fsecret', 'sample.example.', 'sample..example', 'a%40example.com'] as $bad) {
            $this->get('https://console.servernet.cloud/en/account/domains?transfer='.$bad)->assertOk()->assertDontSee('id="domain-transfer"', false);
        }
        $this->get('https://console.servernet.cloud/en/account/domains?transfer%5B0%5D=sample.example')
            ->assertOk()->assertDontSee('id="domain-transfer"', false);
        $this->assertDatabaseEmpty('domains');
        $this->assertDatabaseEmpty('domain_quotes');
        $this->assertDatabaseEmpty('invoices');
        Http::assertNothingSent();
    }

    private function document(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        @$doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($doc);
    }
}
