<?php

namespace Tests\Feature;

use App\Support\InternationalMarket;
use Tests\TestCase;

class ContactMenuLocaleRoutingTest extends TestCase
{
    public function test_contact_links_switch_between_exact_full_page_equivalents(): void
    {
        config([
            'international-market.home_only_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_home_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_contact_locales' => InternationalMarket::PILOT_LOCALES,
        ]);

        $urls = ['fa' => '/contact', 'en' => '/en/contact', 'tr' => '/tr/contact',
            'ru' => '/ru/contact', 'az' => '/az/contact', 'fr' => '/fr/contact', 'ar' => '/ar/contact'];
        foreach ($urls as $locale => $url) {
            $page = $this->get($url)->assertOk()->assertViewIs('pages.contact');
            $page->assertSee('<html lang="'.$locale.'" dir="'.(in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr').'">', false);
            $page->assertSee('id="ct-form"', false);
            foreach ($urls as $alternate) {
                $page->assertSee('https://servernet.cloud'.$alternate, false);
            }
            if (in_array($locale, InternationalMarket::PILOT_LOCALES, true)) {
                $page->assertSee('href="https://servernet.cloud'.$url.'"', false);
            }
        }
        foreach (InternationalMarket::sitemapEntries() as $entry) {
            self::assertStringNotContainsString('/contact', $entry['loc']);
        }
    }

    public function test_contact_stays_closed_without_explicit_page_activation(): void
    {
        config([
            'international-market.enabled_locales' => 'fr',
            'international-market.shared_contact_locales' => [],
        ]);

        $this->get('/fr/contact')->assertNotFound();
        self::assertSame([], InternationalMarket::switcher('en.contact'));
    }
}
