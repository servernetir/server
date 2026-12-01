<?php

namespace Tests\Feature;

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
        $catalog = config('webtools.categories.convert.tools.jalali-converter');
        $content = (require resource_path('content/webtools-seo.php'))['jalali-converter'];

        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            $path = $prefix.'/webtools/jalali-converter';
            $html = $this->get($path)->assertOk()->getContent();
            $doc = new \DOMDocument();
            @$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
            $xp = new \DOMXPath($doc);
            $this->assertStringContainsString($catalog[$locale]['t'], $xp->evaluate('string(//title)'));
            $this->assertSame($catalog[$locale]['d'], $xp->evaluate('string(//meta[@name="description"]/@content)'));
            $this->assertSame(url($path), $xp->evaluate('string(//link[@rel="canonical"]/@href)'));
            $this->assertSame(1, $xp->query('//h1')->length);
            $this->assertSame(4, $xp->query('//div[contains(@class, "wt-faq")]//details')->length);
            $this->assertSame('1', $xp->evaluate('string(//input[@id="jy"]/@min)'));
            $this->assertSame('1700', $xp->evaluate('string(//input[@id="jy"]/@max)'));
            $this->assertSame('622', $xp->evaluate('string(//input[@id="gy"]/@min)'));
            $this->assertSame('2322', $xp->evaluate('string(//input[@id="gy"]/@max)'));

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
}
