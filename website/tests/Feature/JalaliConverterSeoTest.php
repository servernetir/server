<?php

namespace Tests\Feature;

use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JalaliConverterSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_seven_localized_entries_explain_the_two_calendar_converter(): void
    {
        $catalog = config('webtools.categories.convert.tools.jalali-converter');
        $content = (require resource_path('content/webtools-seo.php'))['jalali-converter'];
        $locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
        $labels = [
            'fa' => 'تاریخ تولد', 'en' => 'birth date', 'tr' => 'Doğum',
            'ru' => 'дату рождения', 'az' => 'Doğum', 'fr' => 'date de naissance',
            'ar' => 'تاريخ الميلاد',
        ];
        $titles = [];
        $descriptions = [];
        foreach ($locales as $locale) {
            $titles[] = $catalog[$locale]['t'];
            $descriptions[] = $catalog[$locale]['d'];
            $this->assertStringContainsString($labels[$locale], $catalog[$locale]['d'], $locale);
            $this->assertNotEmpty($content[$locale]['intro'], $locale);
            $this->assertCount(4, $content[$locale]['steps'], $locale);
            $this->assertCount(4, $content[$locale]['faq'], $locale);
            foreach ($content[$locale]['faq'] as $entry) {
                $this->assertNotEmpty($entry['q'], $locale);
                $this->assertNotEmpty($entry['a'], $locale);
            }
        }
        $this->assertCount(7, array_unique($titles));
        $this->assertCount(7, array_unique($descriptions));
    }

    public function test_storefront_pages_render_native_metadata_faq_and_the_actual_date_fields(): void
    {
        Http::preventStrayRequests();
        $content = config('calendar.guide.jalali-converter');
        $expected = [
            'fa' => ['تبدیل تاریخ شمسی به میلادی', 'تاریخ تولد'],
            'en' => ['Persian to Gregorian', 'Gregorian date'],
            'tr' => ['Miladi tarihe', 'Miladi tarihi'],
        ];

        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            $path = $prefix.'/webtools/jalali-converter';
            $html = $this->get($path)->assertOk()->getContent();
            $doc = new \DOMDocument();
            @$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
            $xp = new \DOMXPath($doc);
            $this->assertStringContainsString($expected[$locale][0], $xp->evaluate('string(//title)'));
            $this->assertStringContainsString($expected[$locale][1], $xp->evaluate('string(//meta[@name="description"]/@content)'));
            $this->assertSame(url($path), $xp->evaluate('string(//link[@rel="canonical"]/@href)'));
            $this->assertSame(1, $xp->query('//h1')->length);
            $this->assertSame(count($content[$locale]['faq']), $xp->query('//div[contains(@class, "wt-faq")]//details')->length);
            $this->assertSame(3, $xp->query('//*[@id="sn-date"]//button[@data-cal]')->length);
            $this->assertSame(2, $xp->query('//*[@id="sn-date"]//input[@inputmode="numeric"]')->length);
            $this->assertSame(1, $xp->query('//*[@id="sn-date"]//select')->length);
            $this->assertStringContainsString('YYYY-MM-DD', $html);

            $faq = null;
            foreach ($xp->query('//script[@type="application/ld+json"]') as $script) {
                $data = json_decode($script->textContent, true);
                if (($data['@type'] ?? null) === 'FAQPage') {
                    $faq = $data['mainEntity'];
                }
            }
            $this->assertNotNull($faq, $locale);
            $this->assertSame(array_column($content[$locale]['faq'], 'q'), array_column($faq, 'name'));
            $this->assertSame(array_column($content[$locale]['faq'], 'a'), array_map(
                fn (array $entry) => $entry['acceptedAnswer']['text'], $faq
            ));
        }
        Http::assertNothingSent();
    }

    public function test_every_calendar_route_uses_the_shared_localized_view(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.home_only_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_menu_locales' => InternationalMarket::PILOT_LOCALES,
        ]);
        $slugs = ['jalali-converter', 'age-calculator', 'date-difference', 'date-calculator'];
        $this->assertSame($slugs, array_keys(config('calendar.tools')));
        foreach ($slugs as $mode => $slug) {
            foreach (['fa','en','tr','ru','az','fr','ar'] as $locale) {
                $this->assertNotEmpty(config("calendar.tools.$slug.$locale.t"));
                $this->assertNotEmpty(config("calendar.guide.$slug.$locale.intro"));
                $this->assertCount(19, config("calendar.labels.$locale"));
                $this->assertCount(27, config("calendar.ui.$locale"));
            }
            foreach (['', '/en', '/tr', '/fr', '/ar', '/ru', '/az'] as $prefix) {
                $this->get($prefix.'/webtools')->assertOk()->assertSee('href="'.url($prefix.'/webtools/'.$slug).'"', false);
                $this->get($prefix.'/webtools/'.$slug)->assertOk()
                    ->assertSee('data-mode="'.$mode.'"', false)
                    ->assertSee('data-formats=', false)
                    ->assertSee('href="'.url($prefix.'/webtools/age-calculator').'"', false)
                    ->assertSee('lang="'.(ltrim($prefix, '/') ?: 'fa').'" data-mode=', false);
            }
        }
        $this->get('/webtools/calendar')->assertNotFound();
        Http::assertNothingSent();
    }
}
