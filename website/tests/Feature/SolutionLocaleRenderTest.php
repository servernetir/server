<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\SolutionController;
use App\Providers\AppServiceProvider;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Review the actual solution template and its hub card, not product activation. */
class SolutionLocaleRenderTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = [
        'fa' => 'rtl', 'en' => 'ltr', 'tr' => 'ltr', 'ru' => 'ltr',
        'az' => 'ltr', 'fr' => 'ltr', 'ar' => 'rtl',
    ];
    private const REVIEW = ['ru', 'az', 'fr', 'ar'];
    private const PREFIX = '/__test-solution-render';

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
        foreach (self::REVIEW as $locale) {
            // Fixture-only GET paths; never invoke a service or enable a market.
            Route::prefix(self::PREFIX.'/'.$locale)->name('solution-review.'.$locale.'.')
                ->middleware(['web', 'locale:'.$locale])->group(function (): void {
                    Route::get('/solutions', [SolutionController::class, 'index'])->name('index');
                    Route::get('/solutions/{slug}', [SolutionController::class, 'show'])->name('show');
                });
        }
    }

    public function test_reviewed_solution_content_and_hub_cards_use_native_values_in_the_shared_views(): void
    {
        $this->withoutExceptionHandling();
        foreach (['ai-agents', 'infrastructure', 'managed', 'seo-services', 'web-design', 'remote', 'bpmn-designer'] as $slug) {
            $solution = config('solutions.'.$slug);
            foreach (self::LOCALES as $locale => $dir) {
            self::assertArrayHasKey($locale, $solution, $locale.'/direct locale');
            $s = $solution[$locale];
            $path = in_array($locale, self::REVIEW, true) ? self::PREFIX.'/'.$locale : ($locale === 'fa' ? '' : '/'.$locale);
            $ui = require lang_path($locale.'/ui.php');
            if ($slug === 'remote') {
                $page = $this->get($path.'/solutions/remote')->assertOk()->assertViewIs('pages.remote');
                $dom = $this->xpath($page->getContent(), $locale, $dir);
                $r = require resource_path('content/remote-downloads.php');
                self::assertSame($r['title'].' '.$r['name'], $dom->evaluate('normalize-space(//h1)'));
                self::assertStringContainsString($r['lead'], $dom->evaluate('string(/html/head/meta[@name="description"]/@content)'));
                self::assertCount(4, $dom->query('//a[@data-os and @download]'));
                self::assertCount(2, $dom->query('//a[contains(@class,"rm-view")]/img[@alt]'));
                foreach (['s1','s2','s3','caption','ipa','hash','verify','lead','builds'] as $key) {
                    $page->assertSeeText($r[$key]);
                }
                foreach (['windows','android','mac','ios'] as $key) {
                    self::assertSame($r[$key], $dom->evaluate('normalize-space(//a[@data-os="'.$key.'"]/strong)'));
                }
                self::assertStringNotContainsString('remote.servernet.cloud', $page->getContent());
                $structured = [];
                foreach ($dom->query('//script[@type="application/ld+json"]') as $script) {
                    $entry = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
                    $structured[$entry['@type'] ?? 'other'] = $entry;
                }
                self::assertCount(4, $structured['SoftwareApplication']['downloadUrl']);
                self::assertSame([$r['builds'],$r['ipa'],$r['verify']], array_map(fn ($entry) =>
                    $entry['acceptedAnswer']['text'], $structured['FAQPage']['mainEntity']));
            } else {
                $page = $this->get($path.'/solutions/'.$slug)->assertOk()->assertViewIs('pages.solution');
                $dom = $this->xpath($page->getContent(), $locale, $dir);
                self::assertSame($s['meta_t'].' — '.$ui['brand'], $dom->evaluate('normalize-space(/html/head/title)'), $locale.'/title');
                self::assertSame($s['meta_d'], $dom->evaluate('string(/html/head/meta[@name="description"]/@content)'), $locale.'/description');
                self::assertSame($s['h1a'].' '.$s['h1b'], $dom->evaluate('normalize-space(//h1)'), $locale.'/heading');
                self::assertSame($s['badge'], $dom->evaluate('normalize-space(//*[contains(@class,"sol-hero-txt")]//span[contains(@class,"badge")])'), $locale.'/badge');
                self::assertSame($s['lead'], $dom->evaluate('normalize-space(//*[contains(@class,"sol-hero-txt")]/p[contains(@class,"lead")])'), $locale.'/lead');
                $buttons = $dom->query('//*[contains(@class,"sol-hero-cta")]/a');
                self::assertCount(2, $buttons);
                self::assertSame($s['cta1']['label'], $dom->evaluate('normalize-space(.)', $buttons->item(0)), $locale.'/primary call to action');
                self::assertSame($s['cta2']['label'], $dom->evaluate('normalize-space(.)', $buttons->item(1)), $locale.'/secondary call to action');
                self::assertSame($this->resolvedHref($s['cta2']['href'], $locale), $buttons->item(1)->getAttribute('href'), $locale.'/unchanged CTA target');

                $stats = $dom->query('//*[contains(concat(" ",normalize-space(@class)," ")," sol-stat ")]');
                self::assertCount(count($s['stats']), $stats, $locale.'/statistics');
                foreach ($s['stats'] as $i => $stat) {
                    self::assertSame($stat['n'], $dom->evaluate('normalize-space(b)', $stats->item($i)), $locale.'/stat value');
                    self::assertSame($stat['l'], $dom->evaluate('normalize-space(span)', $stats->item($i)), $locale.'/stat label');
                }
                $trust = $dom->query('//*[contains(concat(" ",normalize-space(@class)," ")," sol-trust-item ")]');
                self::assertCount(count($s['trust']), $trust, $locale.'/trust points');
                foreach ($s['trust'] as $i => $item) {
                    self::assertSame($item['t'], $dom->evaluate('normalize-space(.)', $trust->item($i)), $locale.'/trust label');
                }
                foreach (['features' => 'sol-feat', 'steps' => 'sol-step'] as $group => $class) {
                    $context = null;
                    if ($group === 'features') {
                        foreach ($dom->query('//section') as $section) {
                            if ($dom->evaluate('normalize-space(.//h2)', $section) === $s['features_t']) {
                                $context = $section;
                                break;
                            }
                        }
                        self::assertNotNull($context, $locale.'/features section');
                    }
                    $scope = $context === null ? '//*' : './/*';
                    $cards = $dom->query($scope.'[contains(concat(" ",normalize-space(@class)," ")," '.$class.' ")]', $context);
                    self::assertCount(count($s[$group]), $cards, $locale.'/'.$group.' count');
                    foreach ($s[$group] as $i => $card) {
                        self::assertSame($card['t'], $dom->evaluate('normalize-space(h3)', $cards->item($i)), $locale.'/'.$group.'/title');
                        self::assertSame($card['d'], $dom->evaluate('normalize-space(p)', $cards->item($i)), $locale.'/'.$group.'/description');
                    }
                    $page->assertSeeText($s[$group.'_t'])->assertSeeText($s[$group.'_badge']);
                }
                $faqs = $dom->query('//details[contains(concat(" ",normalize-space(@class)," ")," lk-faq-item ")]');
                self::assertCount(count($s['faq']), $faqs, $locale.'/FAQ count');
                foreach ($s['faq'] as $i => $faq) {
                    self::assertSame($faq['q'], $dom->evaluate('normalize-space(summary)', $faqs->item($i)), $locale.'/FAQ question');
                    self::assertSame($faq['a'], $dom->evaluate('normalize-space(p)', $faqs->item($i)), $locale.'/FAQ answer');
                }
                $page->assertSeeText($s['faq_t'])->assertSeeText($s['features_d']);
                $call = $dom->query('//*[contains(concat(" ",normalize-space(@class)," ")," sol-cta ")]');
                self::assertCount(1, $call);
                self::assertSame($s['cta_t'], $dom->evaluate('normalize-space(h2)', $call->item(0)), $locale.'/closing heading');
                self::assertSame($s['cta_d'], $dom->evaluate('normalize-space(p)', $call->item(0)), $locale.'/closing copy');
                $page->assertSeeText($s['cta_btn'])->assertSeeText($s['cta_btn2']);
                $schema = [];
                foreach ($dom->query('//script[@type="application/ld+json"]') as $script) {
                    $item = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
                    if (($item['@type'] ?? null) === 'FAQPage') $schema[] = $item;
                }
                self::assertCount(1, $schema, $locale.'/FAQ schema');
                self::assertSame($s['faq'], array_map(fn ($entry) => ['q' => $entry['name'], 'a' => $entry['acceptedAnswer']['text']], $schema[0]['mainEntity']), $locale.'/schema text');

            }

            // Only reviewed cards are asserted: other solution copy remains a
            // separate inventory. A successful hub response is not full parity.
            $hub = $this->get($path.'/solutions')->assertOk()->assertViewIs('pages.solutions');
            $card = $hub->viewData('solutions')->firstWhere('slug', $slug);
            self::assertIsArray($card);
            $title = trim(explode('—', $s['meta_t'])[0]);
            self::assertSame($title, $card['title'], $locale.'/hub title');
            self::assertSame($s['meta_d'], $card['lead'], $locale.'/hub lead');
            self::assertSame($s['badge'], $card['badge'], $locale.'/hub badge');
            $hubDom = $this->xpath($hub->getContent(), $locale, $dir);
            $cards = $hubDom->query('//a[contains(concat(" ",normalize-space(@class)," ")," sol-card ") and contains(@href,"/solutions/'.$slug.'")]');
            self::assertCount(1, $cards);
            self::assertSame($title, $hubDom->evaluate('normalize-space(h2)', $cards->item(0)), $locale.'/rendered hub title');
            self::assertSame(Str::limit($s['meta_d'], 155), $hubDom->evaluate('normalize-space(p)', $cards->item(0)), $locale.'/rendered hub lead');
            }
        }
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    private function xpath(string $html, string $locale, string $dir): DOMXPath
    {
        $doc = new DOMDocument();
        self::assertTrue($doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $dom = new DOMXPath($doc);
        self::assertSame($locale, $dom->evaluate('string(/html/@lang)'), $locale.'/lang');
        self::assertSame($dir, $dom->evaluate('string(/html/@dir)'), $locale.'/dir');

        return $dom;
    }

    private function resolvedHref(string $href, string $locale): string
    {
        if (str_starts_with($href, '#') || str_starts_with($href, 'http')) {
            return $href;
        }

        $prefix = AppServiceProvider::LOCALES[$locale] ?? '';
        if (str_contains($href, ':')) {
            [$name, $parameter] = explode(':', $href, 2);

            return route($prefix.$name, $parameter);
        }

        return route($prefix.$href);
    }
}
