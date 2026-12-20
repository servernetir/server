<?php

namespace Tests\Feature;

use App\Models\CloudPlan;
use App\Models\Setting;
use App\Providers\AppServiceProvider;
use App\Support\InternationalMarket;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class InternationalMarketSharedHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_market_homes_use_the_actual_homepage_and_preserve_foreign_checkout_boundaries(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az,fr,ar',
            'international-market.shared_home_locales' => ['ru', 'az', 'fr', 'ar'],
            'studio.enabled' => true,
            'studio.client_secret' => str_repeat('s', 48),
            'studio.redirect_uri' => 'https://studio.servernet.test/auth/callback',
        ]);

        $homes = ['fa' => '/', 'en' => '/en', 'tr' => '/tr', 'ru' => '/ru', 'az' => '/az', 'fr' => '/fr', 'ar' => '/ar'];
        $alternate = array_map(fn ($path) => url($path), $homes) + ['x-default' => url('/')];
        $englishHtml = $this->get('/en')->assertOk()->assertViewIs('pages.home')->getContent();
        $slides = ['infrastructure', 'gpu', 'studio', 'n8n', 'hosting', 'email', 'parts'];

        foreach ($homes as $locale => $path) {
            $response = $this->get($path)->assertOk()->assertViewIs('pages.home');
            $dom = $this->dom($response->getContent());
            $this->assertSame($locale, $dom->evaluate('string(/html/@lang)'));
            $this->assertSame(in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'));
            $this->assertSame(url($path), $dom->evaluate('string(//head/link[@rel="canonical"]/@href)'));
            $actual = [];
            foreach ($dom->query('//head/link[@rel="alternate" and @hreflang]') as $node) {
                $this->assertArrayNotHasKey($node->getAttribute('hreflang'), $actual);
                $actual[$node->getAttribute('hreflang')] = $node->getAttribute('href');
            }
            $this->assertEquals($alternate, $actual, $path);
            $this->assertSame($slides, $this->attributes($dom, '//*[@data-hero-slide]', 'data-hero-slide'));
            $this->assertSame($slides, $this->attributes($dom, '//*[@data-hero-target]', 'data-hero-target'));
            // The camera, fallback illustration and active region must agree in all seven locales.
            $hero = '//*[@id="hero-infrastructure"]';
            $this->assertSame('US', $dom->evaluate('string('.$hero.'//*[@data-sn-region-group]/@data-sn-selected)'), $locale);
            $this->assertSame('US', $dom->evaluate('string('.$hero.'//*[@data-sn-home-globe]/@data-country)'), $locale);
            $this->assertSame(['US'], $this->attributes($dom, $hero.'//*[@data-sn-region and @aria-pressed="true"]', 'data-sn-region'), $locale);
            $this->assertStringContainsString('/assets/img/atlas-earth-us.svg', $dom->evaluate('string('.$hero.'//*[@data-sn-home-globe]/img/@src)'), $locale);
            $this->assertSame(trans('atlas.region_usa', [], $locale), $dom->evaluate('string('.$hero.'//*[@data-sn-region-description])'), $locale);
            if ($locale !== 'fa') {
                $this->assertSame(0, $dom->query($hero.'//*[@data-sn-region="IR"]')->length, $locale);
            }
            foreach (['ai_eyebrow', 'gpu_compute', 'compute_caption', 'vision', 'audio'] as $key) {
                $expectedText = trans('atlas.'.$key, [], $locale);
                $this->assertNotSame('atlas.'.$key, $expectedText);
                $this->assertStringContainsString($expectedText, $dom->evaluate('string(//*[@id="intelligence"])'));
            }
            $this->assertSame('auto', $dom->evaluate('string(//*[@id="intelligence"]//*[contains(@class,"sn-eyebrow")]/@dir)'));
            $this->assertSame(trans('atlas.nav_main', [], $locale), $dom->evaluate('string(//*[@id="desktop-nav"]/@aria-label)'));
            $this->assertSame(trans('atlas.theme_switch', [], $locale), $dom->evaluate('string(//*[@id="theme-toggle"]/@aria-label)'));
            $this->assertGreaterThan(0, $dom->query('//nav[@aria-label="'.trans('atlas.nav_language', [], $locale).'"]')->length);

            if (! in_array($locale, ['ru', 'az', 'fr', 'ar'], true)) {
                continue;
            }

            $response->assertViewHas('marketFullHome', true)
                ->assertDontSee('class="site-header-wrap market-site-header"', false)
                ->assertDontSee('id="chat-panel"', false)
                ->assertDontSee('id="usr-menu"', false);
            $this->assertSame(1, $dom->query('//*[@id="header-wrap"]')->length);
            $this->assertSame(1, $dom->query('//body/footer')->length);
            $this->assertSame('6000', $dom->evaluate('string(//*[@data-hero-carousel]/@data-interval)'));
            foreach (['service-directory', 'products', 'intelligence', 'pricing', 'enterprise', 'regions', 'faq', 'contact'] as $id) {
                $this->assertStringContainsString('id="'.$id.'"', $englishHtml);
                $this->assertSame(1, $dom->query('//main//*[@id="'.$id.'"]')->length, $id);
            }
            $this->assertSame(1, $dom->query('//script[contains(@src,"/assets/js/studio-carousel.js")]')->length);
            $this->assertSame(1, $dom->query('//head/link[contains(@href,"/assets/css/studio-carousel.css")]')->length);
            $this->assertSame(1, $dom->query('//head/link[contains(@href,"/assets/css/home-localization.css")]')->length);
            $this->assertSame('auto', $dom->evaluate('string(//*[@id="regions"]//*[contains(@class,"sn-eyebrow")]/@dir)'));
            $this->assertSame(1, $dom->query('//head/meta[@name="csrf-token"]')->length);
            $this->assertGreaterThan(0, $dom->query('//a[@aria-current="page" and @lang="'.$locale.'"]')->length);
            $localTitle = trans('ui.hero_h1a', [], $locale);
            $this->assertNotSame(trans('ui.hero_h1a', [], 'en'), $localTitle);
            $this->assertStringContainsString($localTitle, $dom->evaluate('string(//*[@id="hero-infrastructure"]//h1)'));
            $this->assertStringContainsString(trans('home_discovery.english_handoff', [], $locale), $dom->evaluate('string(//main)'));
            $this->assertDoesNotMatchRegularExpression('~\b(?:atlas|ui|home_slides|home_discovery|studio_carousel|transactional-email|server-menu)\.[a-z][a-z0-9_.-]*~i', $dom->evaluate('string(//main)'));
            $this->assertSame(url('/en/api/domain-check'), $dom->evaluate('string(//*[@id="discovery-domain-form"]/@data-endpoint)'));
            $this->assertSame('get', $dom->evaluate('string(//*[@id="discovery-domain-form"]/@method)'));
            $this->assertSame('https://console.servernet.cloud/en/login?panel_lang='.$locale, $dom->evaluate('string(//a[@class="login-btn"]/@href)'));
            $this->assertSame(0, $dom->query('//form[translate(@method,"POST","post")="post"]')->length);
            foreach (['/account', '/login', '/admin', '/gpu/order'] as $unavailable) {
                $this->get($path.$unavailable)->assertNotFound();
            }
        }
        $this->assertSame(['fa', 'en', 'tr'], array_keys(AppServiceProvider::LOCALES));
        foreach (['fr', 'ar'] as $locale) {
            $this->get('/'.$locale.'/gpu')->assertNotFound();
        }
        Http::assertNothingSent();
    }

    public function test_home_alternates_only_include_equivalent_shared_homes(): void
    {
        config(['international-market.enabled_locales' => 'ru,az', 'international-market.shared_home_locales' => ['ru']]);
        $this->get('/az')->assertOk()->assertViewIs('pages.international-market')
            ->assertDontSee('rel="alternate" hreflang="ru"', false);
        $this->get('/en')->assertOk()->assertSee('rel="alternate" hreflang="ru"', false)
            ->assertDontSee('rel="alternate" hreflang="az"', false);
        $this->get('/ru/gpu')->assertOk()->assertViewIs('pages.international-market')
            ->assertDontSee('rel="alternate" hreflang="en"', false);
    }

    public function test_homepage_config_content_has_native_values_for_every_public_language(): void
    {
        $locales = array_keys(\App\Support\InternationalMarket::LANGUAGES);
        foreach (['products', 'enterprise', 'why', 'locations', 'faqs'] as $group) {
            foreach ((array) config('servernet.'.$group, []) as $index => $item) {
                foreach ($locales as $locale) {
                    $this->assertArrayHasKey($locale, $item, $group.'.'.$index.'.'.$locale);
                    $value = $item[$locale];
                    if (is_array($value)) {
                        $this->assertSame(array_keys($item['en']), array_keys($value), $group.'.'.$index.'.'.$locale);
                        foreach ($value as $field => $text) {
                            $this->assertIsString($text, $group.'.'.$index.'.'.$locale.'.'.$field);
                            $this->assertNotSame('', trim($text), $group.'.'.$index.'.'.$locale.'.'.$field);
                        }
                    } else {
                        $this->assertIsString($value, $group.'.'.$index.'.'.$locale);
                        $this->assertNotSame('', trim($value), $group.'.'.$index.'.'.$locale);
                    }
                }
            }
        }
        foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
            foreach (['.com', '.net', '.io', '.ir', '100', 'DNS'] as $term) {
                $this->assertStringContainsString($term, config('servernet.products.5.'.$locale.'.d'));
            }
            $this->assertStringContainsString('14', config('servernet.why.3.'.$locale.'.d'));
            $this->assertStringContainsString('24', config('servernet.faqs.0.'.$locale.'.a'));
        }
    }

    public function test_home_only_locales_do_not_publish_product_pilots_or_account_routes(): void
    {
        Http::preventStrayRequests();
        config(['international-market.enabled_locales' => 'ru,az',
            'international-market.shared_home_locales' => ['ru','az','fr','ar'],
            'international-market.home_only_locales' => ['fr','ar'],
            'studio.enabled' => true,
            'studio.client_secret' => str_repeat('s', 48),
            'studio.redirect_uri' => 'https://studio.servernet.test/auth/callback']);

        // Even a future complete compact dictionary must not implicitly
        // publish another product or account route via the home-only scope.
        $fixturePages = InternationalMarket::content('ru')['pages'];
        foreach (['fr','ar'] as $locale) {
            Lang::addLines(['international-market.pages' => $fixturePages], $locale);
            $this->assertSame(array_keys($fixturePages), array_keys(Lang::get('international-market.pages', [], $locale, false)));
        }
        $this->assertSame(['ru','az'], InternationalMarket::requestedLocales());
        $this->assertSame(['ru','az'], InternationalMarket::publishedLocales());
        $this->assertSame(['ru','az','fr','ar'], InternationalMarket::requestedSharedHomeLocales());
        $this->assertSame(['fa','en','tr','ru','az','fr','ar'], array_keys(InternationalMarket::sharedHomeAlternateUrls()));
        $entries = array_column(InternationalMarket::sitemapEntries(), 'loc');
        foreach (['fr','ar'] as $locale) {
            $path = '/'.$locale;
            $response = $this->get($path)->assertOk()->assertViewIs('pages.home')->assertViewHas('marketFullHome', true);
            $dom = $this->dom($response->getContent());
            $this->assertSame($locale, $dom->evaluate('string(/html/@lang)'));
            $this->assertSame($locale === 'ar' ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'));
            $this->assertSame(7, $dom->query('//*[@data-hero-slide]')->length);
            $this->assertTrue(InternationalMarket::isPublishedPath($path));
            $this->assertContains(InternationalMarket::url($locale,'home'), $entries);
            $this->assertSame(InternationalMarket::url($locale,'home'), InternationalMarket::sharedHomeLink($locale,'home'));
            $this->assertStringEndsWith('/en/cloud', InternationalMarket::sharedHomeLink($locale,'cloud.index'));
            foreach (['/cloud','/vps/hourly','/cloud/n8n','/gpu','/ai','/crypto-hosting','/account','/login','/admin'] as $rest) {
                $this->get($path.$rest)->assertNotFound();
                $this->assertFalse(InternationalMarket::isPublishedPath($path.$rest));
            }
        }
        Http::assertNothingSent();
    }


    public function test_cloud_plan_display_traffic_and_disk_labels_preserve_every_contract(): void
    {
        $throttled = ['charge_mode' => 'throttled', 'extra_charges' => false, 'counting' => 'combined',
            'period' => 'monthly', 'overuse_mbps' => 10];
        $cases = [
            ['arvan', 0, [], [
                'По использованию; трафик оплачивается отдельно',
                'İstifadəyə görə; trafik ayrıca hesablanır',
                'Au volume consommé ; trafic facturé séparément',
                'حسب الاستهلاك؛ تُحتسب تكلفة حركة البيانات بشكل منفصل',
            ]],
            ['vpstc', 3072, $throttled, [
                '3072 GB/мес., входящий и исходящий суммарно; затем около 10 Мбит/с; без платы за превышение объёма',
                '3072 GB/ay, daxil olan və çıxan trafik cəmi; sonra təxminən 10 Mbit/s; həcm aşımına görə ödəniş yoxdur',
                '3072 GB/mois au total entrant et sortant ; puis env. 10 Mbit/s ; pas de frais de dépassement au volume',
                '3072 GB شهريًا لإجمالي الوارد والصادر؛ ثم نحو 10 Mbit/s؛ دون رسوم تجاوز حسب الحجم',
            ]],
            ['vpstc', 0, [], ['Условия трафика нужно уточнить', 'Trafik şərtləri dəqiqləşdirilməlidir',
                'Conditions de trafic à confirmer', 'تستلزم شروط حركة البيانات التأكيد']],
            ['vpstc', 3072, [], [
                '3072 GB включено; дополнительный трафик по согласованию',
                '3072 GB daxildir; əlavə trafik razılaşma ilə',
                '3072 GB inclus ; trafic supplémentaire sur accord',
                '3072 GB مشمولة؛ حركة البيانات الإضافية بالاتفاق',
            ]],
            ['vpstc', 0, ['charge_mode' => 'unmetered', 'extra_charges' => false], [
                'Без учёта объёма, добросовестное использование', 'Həcm ölçülmür, ədalətli istifadə',
                'Volume non comptabilisé, utilisation raisonnable', 'دون قياس الحجم، مع الاستخدام العادل',
            ]],
            ['vpstc', 3072, ['charge_mode' => 'hard_cap', 'extra_charges' => false], [
                '3072 GB/мес., жёсткий лимит', '3072 GB/ay, qəti limit',
                '3072 GB/mois, plafond strict', '3072 GB شهريًا، حد صارم',
            ]],
            ['lightnode', 1024, ['charge_mode' => 'PayByBandwidth', 'bandwidth_mbps' => 100], [
                // PayByBandwidth bills port speed and hours only: no volume cap.
                'Безлимитный объём · порт 100 Mbps', 'Limitsiz həcm · 100 Mbps port',
                'Volume illimité · port 100 Mbps', 'حجم غير محدود · منفذ 100 Mbps',
            ]],
            ['lightnode', 1024, ['bandwidth_mbps' => 100], [
                '1024 GB/мес., почасовая квота · 100 Mbps', '1024 GB/ay, saatlıq kvota · 100 Mbps',
                '1024 GB/mois, quota horaire · 100 Mbps', '1024 GB شهريًا، حصة لكل ساعة · 100 Mbps',
            ]],
        ];
        $locales = ['ru', 'az', 'fr', 'ar'];
        Setting::put('cloud_traffic_unlimited', '1');
        foreach ($cases as [$provider, $quota, $terms, $expected]) {
            $plan = (new CloudPlan)->forceFill(['provider' => $provider, 'traffic_gb' => $quota, 'network_terms' => $terms]);
            foreach ($locales as $i => $locale) {
                $this->assertSame($expected[$i], $plan->trafficLabel($locale), $provider.'.'.$locale);
            }
            $this->assertSame($quota, (int) $plan->traffic_gb);
            $this->assertSame($terms, $plan->network_terms);
        }
        $plan = (new CloudPlan)->forceFill(['provider' => 'hetzner', 'traffic_gb' => 2048]);
        foreach (array_combine($locales, ['Безлимитный','Limitsiz','Illimité','غير محدود']) as $loc => $label) {
            $this->assertSame($label, $plan->trafficLabel($loc));
        }
        $this->assertSame('Unlimited', $plan->trafficLabel('en'));
        $this->assertSame('Sınırsız', $plan->trafficLabel('tr'));
        $this->assertSame('نامحدود', $plan->trafficLabel('fa'));
        Setting::put('cloud_traffic_unlimited', '0');
        foreach ($locales as $locale) {
            $this->assertSame('2 TB', $plan->trafficLabel($locale));
        }
        $plan->traffic_gb = 0;
        foreach (array_combine($locales, ['Добросовестное использование','Ədalətli istifadə','Utilisation raisonnable','الاستخدام العادل']) as $loc => $label) {
            $this->assertSame($label, $plan->trafficLabel($loc));
        }
        $plan->forceFill(['provider' => 'lightnode', 'boot_disk_gb' => 20, 'data_disk_gb' => 40]);
        $original = app()->getLocale();
        try {
            foreach (array_combine($locales, [
                '20 GB для системы + 40 GB SSD для данных', '20 GB sistem + 40 GB məlumat SSD',
                '20 GB système + 40 GB SSD données', '20 GB للنظام + 40 GB SSD للبيانات',
            ]) as $loc => $label) {
                app()->setLocale($loc);
                $this->assertSame($label, $plan->diskLabel());
            }
        } finally {
            app()->setLocale($original);
        }
    }

    private function dom(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($document);
    }

    private function attributes(DOMXPath $dom, string $query, string $attribute): array
    {
        $values = [];
        foreach ($dom->query($query) as $element) {
            $values[] = $element->getAttribute($attribute);
        }

        return $values;
    }
}
