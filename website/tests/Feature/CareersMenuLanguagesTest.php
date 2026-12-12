<?php

namespace Tests\Feature;

use App\Support\InternationalMarket as Market;
use App\Support\PublicMenuPages;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CareersMenuLanguagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_careers_page_uses_native_content_and_preserves_every_destination(): void
    {
        Http::preventStrayRequests();
        config(['international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_menu_locales' => Market::PILOT_LOCALES,
            'services.n8n.chat_webhook' => null]);

        // Use the public request origin before Laravel generates absolute alternate URLs.
        $this->get('https://servernet.cloud/careers')->assertOk();
        $urls = Market::sharedPageAlternateUrls('careers');
        self::assertCount(7, $urls);
        foreach ($urls as $locale => $url) {
            $prefix = $locale === 'fa' ? '' : '/'.$locale;
            self::assertSame('https://servernet.cloud'.$prefix.'/careers', $url);
            $response = $this->get($url)->assertOk()->assertViewIs('pages.careers');
            $doc = new DOMDocument;
            $doc->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $dom = new DOMXPath($doc);
            self::assertSame($locale, $dom->evaluate('string(/html/@lang)'));
            self::assertSame(Market::LANGUAGES[$locale]['dir'], $dom->evaluate('string(/html/@dir)'));
            self::assertSame($url, $dom->evaluate('string(//link[@rel="canonical"]/@href)'));
            foreach ($urls as $language => $to) {
                self::assertGreaterThan(0, $dom->evaluate('count(//nav[contains(@class,"lang-links")]/a[@href="'.$to.'"])'), $url.' '.$language);
                self::assertSame($to, $dom->evaluate('string(//link[@rel="alternate" and @hreflang="'.$language.'"]/@href)'), $url);
            }
            self::assertGreaterThan(0, $dom->evaluate('count(//footer//a[@href="'.$url.'"])'));
            self::assertSame(4.0, $dom->evaluate('count(//main//div[contains(@class,"sol-feat reveal")])'));
            self::assertSame(6.0, $dom->evaluate('count(//main//details)'));
            self::assertSame(24.0, $dom->evaluate('count(//main//details//li)'));
            self::assertSame(7.0, $dom->evaluate('count(//select[@id="cr-position"]/option)'));
            $application = config('careers.application.'.$locale);
            self::assertStringContainsString('?subject='.rawurlencode($application['subject']), $response->getContent());
            foreach (['perks', 'positions'] as $group) {
                foreach (config('careers.'.$group) as $index => $item) {
                    foreach (\Illuminate\Support\Arr::dot($item[$locale]) as $value) {
                        self::assertStringContainsString($value, $doc->textContent, $url);
                    }
                    if ($group === 'positions') {
                        $n = $index + 1;
                        $title = $item[$locale]['t'];
                        self::assertLessThanOrEqual(80, mb_strlen($title));
                        self::assertSame($title, $dom->evaluate('string(//select[@id="cr-position"]/option['.$n.']/@value)'));
                        self::assertSame($title, $dom->evaluate('string((//main//details)['.$n.']//a/@data-position)'));
                        $handler = $dom->evaluate('string((//main//details)['.$n.']//a/@onclick)');
                        self::assertStringContainsString("role.value = this.dataset.position; role.dispatchEvent(new Event('change', { bubbles: true }))", $handler);
                        self::assertStringNotContainsString($title, $handler);
                        self::assertSame(str_replace(':position', $title, $application['label']),
                            $dom->evaluate('string((//main//details)['.$n.']//a/@aria-label)'));
                    }
                }
            }

            // Preserve the established submission route, including the shared POST for pilot pages.
            $postPrefix = in_array($locale, Market::PILOT_LOCALES, true) ? '/en' : $prefix;
            $action = $dom->evaluate('string(//form[contains(@class,"cr-form")]/@action)');
            self::assertSame('https://servernet.cloud'.$postPrefix.'/careers/apply', $action);
            self::assertSame(1.0, $dom->evaluate('count(//form[contains(@class,"cr-form") and @method="post"]//input[@name="_token"])'));
        }
    }

    public function test_pilot_form_returns_to_original_language_without_webhook(): void
    {
        Http::preventStrayRequests();
        config(['international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_menu_locales' => Market::PILOT_LOCALES,
            'services.n8n.chat_webhook' => null]);
        foreach (array_values(Market::PILOT_LOCALES) as $i => $locale) {
            $url = 'https://servernet.cloud/'.$locale.'/careers';
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.($i + 1)]);
            $this->get($url)->assertOk();
            // The test client needs a stable, synthetic session across redirects to display flash data.
            $this->withCookie(session()->getName(), hash('sha1', 'offline-careers-'.$locale));
            $action = 'https://servernet.cloud/en/careers/apply';
            $this->from($url)->post($action, [])->assertRedirect($url)->assertSessionHasErrors(['name','email','position']);
            $this->get($url)->assertSeeText(__('ui.cr_err'));
            $this->from($url)->post($action, [
                'name' => 'Test', 'email' => 'test@example.invalid',
                'position' => config('careers.positions.0.'.$locale.'.t'),
            ])->assertRedirect($url.'#apply')->assertSessionHas('career_status', 'ok');
            $this->get($url)->assertSeeText(__('ui.cr_ok'));
        }
    }

    public function test_incomplete_careers_copy_is_not_advertised(): void
    {
        config(['international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_menu_locales' => []]);
        $this->get('https://servernet.cloud/fr/careers')->assertNotFound();
        config(['international-market.shared_menu_locales' => Market::PILOT_LOCALES]);
        foreach ([null, ' ', config('careers.positions.0.en.req.0')] as $value) {
            config(['careers.positions.0.fr.req.0' => $value]);
            self::assertFalse(PublicMenuPages::ready('careers', 'fr'));
            self::assertArrayNotHasKey('fr', Market::switcher('en.careers'));
            $this->get('https://servernet.cloud/fr/careers')->assertNotFound();
        }
        self::assertTrue(PublicMenuPages::ready('careers', 'ar'));
    }
}
