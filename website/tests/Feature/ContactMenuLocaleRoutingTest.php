<?php

namespace Tests\Feature;

use App\Support\InternationalMarket;
use DOMDocument;
use DOMXPath;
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
            $page = $this->get('https://servernet.cloud'.$url)->assertOk()->assertViewIs('pages.contact');
            $page->assertSee('<html lang="'.$locale.'" dir="'.(in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr').'">', false);
            $page->assertSee('id="ct-form"', false);
            $document = new DOMDocument;
            self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$page->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
            $dom = new DOMXPath($document);
            foreach ($urls as $alternate) {
                $destination = 'https://servernet.cloud'.$alternate;
                self::assertGreaterThan(0.0, $dom->evaluate('count(//*[@id="header-wrap"]//nav[contains(@class,"lang-links")]/a[@href="'.$destination.'"])'), $url.' → '.$alternate);
            }
            $destination = 'https://servernet.cloud'.$url;
            self::assertSame(1.0, $dom->evaluate('count(//*[@id="desktop-nav"]/a[@href="'.$destination.'"])'));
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

        $this->get('https://servernet.cloud/fr/contact')->assertNotFound();
        self::assertSame([], InternationalMarket::switcher('en.contact'));
    }
}
