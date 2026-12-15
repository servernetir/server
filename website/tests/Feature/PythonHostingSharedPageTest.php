<?php

namespace Tests\Feature;

use App\Support\InternationalMarket;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PythonHostingSharedPageTest extends TestCase
{
    use RefreshDatabase;

    private const URLS = [
        'fa' => '/hosting/python',
        'en' => '/en/hosting/python',
        'tr' => '/tr/hosting/python',
        'ru' => '/ru/hosting/python',
        'az' => '/az/hosting/python',
        'fr' => '/fr/hosting/python',
        'ar' => '/ar/hosting/python',
    ];

    public function test_python_renders_the_same_product_in_seven_languages_when_enabled(): void
    {
        $this->enablePythonPreview();

        foreach (self::URLS as $locale => $url) {
            $response = $this->get('https://servernet.cloud'.$url)
                ->assertOk()->assertViewIs('pages.hosting')->assertViewHas('slug', 'python');
            $html = $response->getContent();
            [$heading, $direction] = [config("hosting.products.python.$locale.hero_t"), in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr'];
            $document = new DOMDocument;
            self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
            $dom = new DOMXPath($document);

            self::assertSame($locale, $dom->evaluate('string(/html/@lang)'), $url);
            self::assertSame($direction, $dom->evaluate('string(/html/@dir)'), $url);
            self::assertStringContainsString($heading, $dom->evaluate('normalize-space(//main//h1)'), $url);
            self::assertStringContainsString('PY-5', $html, $url);
            self::assertStringContainsString('id="python-fit"', $html, $url);
            self::assertStringContainsString('id="faq"', $html, $url);
            foreach (self::URLS as $targetLocale => $alternate) {
                $destination = 'https://servernet.cloud'.$alternate;
                self::assertGreaterThan(0.0, $dom->evaluate('count(//*[@id="header-wrap"]//nav[contains(@class,"lang-links")]/a[@href="'.$destination.'"])'), $url.' → '.$alternate);
                self::assertSame($destination, $dom->evaluate('string(//link[@rel="alternate" and @hreflang="'.$targetLocale.'"]/@href)'), $url);
            }
        }

        self::assertSame('https://servernet.cloud/ar/hosting/python', InternationalMarket::sharedHomeLink('ar', 'hosting', ['slug' => 'python']));
        self::assertSame('https://servernet.cloud/en/hosting/linux', InternationalMarket::sharedHomeLink('ar', 'hosting', ['slug' => 'linux']));
        self::assertSame('https://servernet.cloud/en/order/python-1', InternationalMarket::sharedHomeLink('ar', 'order.summary', ['slug' => 'python-1']));
        self::assertNotContains('https://servernet.cloud/ar/hosting/python', array_column(InternationalMarket::sitemapEntries(), 'loc'));
        $this->get('https://servernet.cloud/ar/hosting/linux')->assertNotFound();
        $this->get('https://servernet.cloud/en/hosting/linux')->assertOk()
            ->assertDontSee('hreflang="ar" href="https://servernet.cloud/ar/hosting/python"', false);
    }

    public function test_python_stays_unavailable_until_explicitly_enabled_and_catalogue_copy_is_ready(): void
    {
        $this->enablePythonPreview();
        config(['international-market.shared_python_locales' => []]);
        foreach (InternationalMarket::PILOT_LOCALES as $locale) {
            $this->get('https://servernet.cloud'.self::URLS[$locale])->assertNotFound();
        }

        $this->enablePythonPreview();
        config(['hosting.products.python.ar.hero_d' => null]);
        $this->get('https://servernet.cloud/ar/hosting/python')->assertNotFound();
        self::assertArrayNotHasKey('ar', InternationalMarket::switcher('en.hosting', ['slug' => 'python']));
    }

    public function test_python_comparison_uses_native_copy_and_only_published_local_destinations(): void
    {
        $this->enablePythonPreview();
        config([
            'international-market.shared_menu_locales' => [],
            'international-market.shared_gpu_locales' => ['ar', 'fr'],
            'international-market.shared_hourly_locales' => ['ru', 'az'],
        ]);

        foreach ([
            'ru' => ['Хостинг Python или VPS?', '/en/gpu', '/ru/vps/hourly'],
            'az' => ['Python hostinqi, yoxsa VPS?', '/en/gpu', '/az/vps/hourly'],
            'fr' => ['Hébergement Python ou VPS ?', '/fr/gpu', '/en/vps/hourly'],
            'ar' => ['استضافة Python أم VPS؟', '/ar/gpu', '/en/vps/hourly'],
        ] as $locale => [$heading, $gpu, $hourly]) {
            $response = $this->get('https://servernet.cloud'.self::URLS[$locale])->assertOk();
            $document = new DOMDocument;
            self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
            $dom = new DOMXPath($document);

            self::assertStringContainsString($heading, $dom->evaluate('normalize-space(//*[@id="python-fit-title"])'));
            foreach ([$gpu, $hourly, '/en/domains'] as $path) {
                $base = '//*[@id="python-fit"]//a[@href="https://servernet.cloud'.$path.'"]';
                self::assertSame(1.0, $dom->evaluate('count('.$base.')'));
                self::assertSame(str_starts_with($path, '/en/') ? 'en' : '', $dom->evaluate('string('.$base.'/@data-handoff-lang)'));
            }
        }
    }

    public function test_domain_search_keeps_the_language_of_the_python_comparison(): void
    {
        $this->enablePythonPreview();
        config(['international-market.shared_menu_locales' => InternationalMarket::PILOT_LOCALES]);
        $labels = [
            'fa' => 'بررسی آزاد بودن دامنه',
            'en' => 'Check domain availability',
            'tr' => 'Alan adı uygunluğunu kontrol et',
            'ru' => 'Проверить доступность домена',
            'az' => 'Domenin boş olub-olmadığını yoxla',
            'fr' => 'Vérifier la disponibilité du domaine',
            'ar' => 'تحقّق من توفّر النطاق',
        ];

        foreach (self::URLS as $locale => $url) {
            $path = ($locale === 'fa' ? '' : '/'.$locale).'/domains';
            $response = $this->get('https://servernet.cloud'.$url)->assertOk();
            $document = new DOMDocument;
            self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
            $dom = new DOMXPath($document);
            $link = '//*[@id="python-fit"]/div/p/a';
            self::assertSame($labels[$locale], $dom->evaluate('normalize-space('.$link.')'));
            self::assertSame('python-domain-link', $dom->evaluate('string('.$link.'/@class)'));
            self::assertSame(1.0, $dom->evaluate('count('.$link.')'));
            self::assertSame('https://servernet.cloud'.$path, $dom->evaluate('string('.$link.'/@href)'));
            self::assertSame(0.0, $dom->evaluate('count('.$link.'/@data-handoff-lang | '.$link.'/span)'));
            $this->get('https://servernet.cloud'.$path)->assertOk()
                ->assertSee('lang="'.$locale.'"', false);
        }
    }

    public function test_public_menu_lists_ready_shared_destinations_once_and_keeps_previews_hidden(): void
    {
        $this->enablePythonPreview();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_menu_locales' => ['fr', 'ru'],
            'international-market.shared_countries_locales' => ['fr', 'ru', 'ar'],
            'international-market.shared_contact_locales' => ['fr', 'ru', 'ar'],
            'international-market.shared_n8n_locales' => ['fr', 'ru', 'ar'],
        ]);
        $this->get('https://servernet.cloud/fr/hosting/python')->assertOk();
        $this->mock(\App\Services\Cloud\CountryVpsEligibility::class, function ($mock): void {
            $mock->shouldReceive('countries')->andReturn(['DE' => true]);
        });
        $counts = array_count_values(array_column(InternationalMarket::sitemapEntries(), 'loc'));
        foreach (['ru', 'fr'] as $locale) {
            self::assertArrayNotHasKey('https://servernet.cloud/'.$locale.'/vps/sweden', $counts);
        }
        foreach (['/hosting/python', '/contact', '/cloud/n8n', '/vps/germany'] as $path) {
            foreach (['fr', 'ru'] as $locale) {
                self::assertSame(1, $counts['https://servernet.cloud/'.$locale.$path] ?? 0, $path);
            }
            self::assertArrayNotHasKey('https://servernet.cloud/ar'.$path, $counts);
        }
        config(['international-market.shared_python_locales' => []]);
        self::assertNotContains('https://servernet.cloud/fr/hosting/python', array_column(InternationalMarket::sitemapEntries(), 'loc'));
    }

    private function enablePythonPreview(): void
    {
        config([
            'international-market.home_only_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_home_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_python_locales' => InternationalMarket::PILOT_LOCALES,
        ]);
    }
}
