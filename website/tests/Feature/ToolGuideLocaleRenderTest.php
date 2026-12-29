<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\ToolController;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Review the same tool pages and machine-readable guides without invoking tools. */
class ToolGuideLocaleRenderTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = [
        'fa' => 'rtl', 'en' => 'ltr', 'tr' => 'ltr', 'ru' => 'ltr',
        'az' => 'ltr', 'fr' => 'ltr', 'ar' => 'rtl',
    ];

    private const REVIEW = ['ru', 'az', 'fr', 'ar'];

    private const PREFIX = '/__test-tool-guide-render';

    private const ELEMENTS = [
        'whois' => ['title' => 'tl_whois_t', 'description' => 'tl_whois_d', 'widget' => 'whois-form'],
        'seo' => ['title' => 'tl_seo_t', 'description' => 'tl_seo_d', 'widget' => 'seo-form'],
        'ip' => ['title' => 'tl_ip_t', 'description' => 'tl_ip_d', 'widget' => 'ip-form'],
        'speedtest' => ['title' => 'tl_spt_t', 'description' => 'tl_spt_d', 'widget' => 'spt-start'],
        'domain-ideas' => ['title' => 'tl_ideas_t', 'description' => 'tl_ideas_d', 'widget' => 'ideas-form'],
    ];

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
        Mail::fake();
        // Keep the synthetic source routes, with native public targets available.
        foreach (['home_only', 'shared_home', 'shared_hourly', 'shared_menu', 'shared_products'] as $name) {
            config(['international-market.'.$name.'_locales' => self::REVIEW]);
        }
        config(['international-market.enabled_locales' => implode(',', self::REVIEW)]);
        foreach (self::REVIEW as $locale) {
            // Fixture-only GET paths; never run Whois, IP lookup, speedtest,
            // domain idea generation or a production route activation.
            Route::get(self::PREFIX.'/'.$locale.'/tools/{slug}', [ToolController::class, 'show'])
                ->middleware(['web', 'locale:'.$locale])
                ->name('guide-review-fixture.'.$locale.'.tools');
        }
    }

    public function test_all_guides_use_native_content_in_the_existing_tool_views_and_schema(): void
    {
        $this->withoutExceptionHandling();
        $catalog = require resource_path('content/tools-seo.php');
        self::assertSame(array_keys(self::ELEMENTS), array_keys($catalog));

        foreach (self::LOCALES as $locale => $dir) {
            $prefix = in_array($locale, self::REVIEW, true) ? self::PREFIX.'/'.$locale : ($locale === 'fa' ? '' : '/'.$locale);
            $ui = require lang_path($locale.'/ui.php');
            foreach (self::ELEMENTS as $slug => $elements) {
                $label = $slug.'/'.$locale;
                self::assertArrayHasKey($locale, $catalog[$slug], $label.'/direct content');
                $expected = $catalog[$slug][$locale];
                $page = $this->get($prefix.'/tools/'.$slug)->assertOk()->assertViewIs('pages.tool');
                $seo = $page->viewData('seo');
                foreach (['intro', 'steps', 'faq'] as $name) {
                    self::assertSame($expected[$name], $seo[$name], $label.'/'.$name.'/controller');
                }

                $html = $page->getContent();
                $document = new DOMDocument();
                self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
                $dom = new DOMXPath($document);
                self::assertSame($locale, $dom->evaluate('string(/html/@lang)'), $label.'/lang');
                self::assertSame($dir, $dom->evaluate('string(/html/@dir)'), $label.'/dir');
                self::assertSame(1.0, $dom->evaluate('count(//*[@id="'.$elements['widget'].'"])'), $label.'/original widget');
                self::assertSame(1.0, $dom->evaluate('count(//*[@id="tool-next-step-title"])'), $label.'/original next step');
                $target = match ($slug) {
                    'whois', 'domain-ideas' => '/domains',
                    'seo' => '/hosting/linux',
                    default => '/vps/hourly',
                };
                self::assertSame(($locale === 'fa' ? '' : '/'.$locale).$target,
                    parse_url($dom->evaluate('string(//*[@data-tool-product]/@href)'), PHP_URL_PATH), $label.'/native target');
                self::assertStringContainsString('assets/js/tools.js', $html);
                self::assertDoesNotMatchRegularExpression('/\bui\.tl_[a-z0-9_]+\b/', $html, $label.'/raw key');

                $guide = '//section[contains(concat(" ",normalize-space(@class)," ")," tl-content ")]';
                self::assertSame(1.0, $dom->evaluate('count('.$guide.')'), $label.'/guide section');
                self::assertSame($expected['intro'], $dom->evaluate('normalize-space(('.$guide.'//p)[1])'), $label.'/intro');
                $steps = $dom->query($guide.'//ol/li/p');
                self::assertCount(count($expected['steps']), $steps, $label.'/step count');
                foreach ($expected['steps'] as $index => $step) {
                    self::assertSame($step, $dom->evaluate('normalize-space(.)', $steps->item($index)), $label.'/step-'.$index);
                }
                $questions = $dom->query($guide.'//details');
                self::assertCount(count($expected['faq']), $questions, $label.'/FAQ count');
                foreach ($expected['faq'] as $index => $faq) {
                    self::assertSame($faq['q'], $dom->evaluate('normalize-space(summary)', $questions->item($index)), $label.'/q-'.$index);
                    self::assertSame($faq['a'], $dom->evaluate('normalize-space(p)', $questions->item($index)), $label.'/a-'.$index);
                }

                // The IP tool's search snippet has its own native file; its on-page name stays in ui.php.
                $search = $slug === 'ip' ? (require lang_path($locale.'/tool-seo.php'))['ip'] : [];
                $title = $expected['meta_title'] ?? $search['title'] ?? $ui[$elements['title']];
                $description = $expected['meta_description'] ?? $search['description'] ?? $ui[$elements['description']];
                self::assertSame($title.' — '.$ui['brand'], $dom->evaluate('normalize-space(/html/head/title)'), $label.'/title');
                self::assertSame($description, $dom->evaluate('string(/html/head/meta[@name="description"]/@content)'), $label.'/description');

                $schema = [];
                foreach ($dom->query('//script[@type="application/ld+json"]') as $script) {
                    $data = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
                    if (isset($data['@type']) && is_string($data['@type'])) $schema[$data['@type']][] = $data;
                }
                foreach (['WebApplication', 'FAQPage', 'HowTo'] as $type) {
                    self::assertCount(1, $schema[$type] ?? [], $label.'/'.$type);
                }
                self::assertSame($locale, $schema['WebApplication'][0]['inLanguage'], $label.'/schema language');
                self::assertSame($description, $schema['WebApplication'][0]['description'], $label.'/schema description');
                self::assertSame($expected['steps'], array_column($schema['HowTo'][0]['step'], 'text'), $label.'/schema steps');
                $faq = array_map(fn ($entry) => ['q' => $entry['name'], 'a' => $entry['acceptedAnswer']['text']], $schema['FAQPage'][0]['mainEntity']);
                self::assertSame($expected['faq'], $faq, $label.'/schema FAQ');

                if ($slug === 'ip') {
                    self::assertSame('8.8.8.8 '.$ui['auth_or'].' example.com', $dom->evaluate('string(//*[@id="ip-input"]/@placeholder)'), $label.'/native input hint');
                    self::assertSame('ltr', $dom->evaluate('string(//*[@id="ip-input"]/@dir)'), $label.'/IP input direction');
                }
            }
        }

        Http::assertNothingSent();
        Mail::assertNothingSent();
    }
}
