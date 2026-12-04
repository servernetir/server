<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

class DedicatedLocationCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUCTS = ['germany', 'finland', 'france', 'canada', 'usa'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::PRODUCTS as $product) {
            foreach (self::NEW_LOCALES as $locale) {
                $name = 'test.dedicated-location-catalog.'.$product.'.'.$locale;
                if (! Route::has($name)) {
                    Route::middleware(['web', 'locale:'.$locale])
                        ->get('/__test/dedicated-location-catalog/'.$product.'/'.$locale, function () use ($product) {
                            $render = new ReflectionMethod(CatalogController::class, 'render');

                            return $render->invoke(app(CatalogController::class), 'dedicated', $product);
                        })
                        ->name($name);
                }
            }
        }
    }

    public function test_five_location_roots_have_native_equal_locale_shapes(): void
    {
        $translatedFields = 0;

        foreach (self::PRODUCTS as $slug) {
            $product = config('catalog.dedicated.'.$slug);
            $this->assertIsArray($product, $slug);

            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $product, $slug.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame(array_keys($product['en']), array_keys($product[$locale]), $slug.'/'.$locale.' shape differs.');
                foreach ($product[$locale] as $field => $value) {
                    $this->assertIsString($value, $slug.'/'.$locale.'/'.$field);
                    $this->assertNotSame('', trim($value), $slug.'/'.$locale.'/'.$field.' is empty.');
                }
            }

            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($this->text($product['en']), $this->text($product[$locale]), $slug.'/'.$locale.' copies English.');
                $translatedFields += count($product[$locale]);
            }
        }

        $this->assertSame(116, $translatedFields, 'Five roots must add 29 reviewed text fields to each of four locales.');
    }

    public function test_locale_loader_selects_reviewed_location_copy_and_preserves_technical_literals(): void
    {
        $expectedTitles = [
            'ru' => ['germany' => 'Выделенный сервер в Германии', 'finland' => 'Выделенный сервер в Финляндии', 'france' => 'Выделенный сервер во Франции', 'canada' => 'Выделенный сервер в Канаде', 'usa' => 'Выделенный сервер в США'],
            'az' => ['germany' => 'Almaniyada bare-metal server', 'finland' => 'Finlandiyada bare-metal server', 'france' => 'Fransada dedicated server', 'canada' => 'Kanadada dedicated server', 'usa' => 'ABŞ-da dedicated server'],
            'fr' => ['germany' => 'Serveur bare metal en Allemagne', 'finland' => 'Serveur bare metal en Finlande', 'france' => 'Serveur dédié en France', 'canada' => 'Serveur dédié au Canada', 'usa' => 'Serveur dédié aux États-Unis'],
            'ar' => ['germany' => 'خادم Bare Metal في ألمانيا', 'finland' => 'خادم Bare Metal في فنلندا', 'france' => 'خادم مخصص في فرنسا', 'canada' => 'خادم مخصص في كندا', 'usa' => 'خادم مخصص في الولايات المتحدة'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            foreach (self::PRODUCTS as $slug) {
                $copy = lc(config('catalog.dedicated.'.$slug));
                $this->assertSame($expectedTitles[$locale][$slug], $copy['t'], $slug.'/'.$locale);
                $this->assertSame(array_keys(config('catalog.dedicated.'.$slug.'.en')), array_keys($copy), $slug.'/'.$locale.' selected an incomplete root.');
            }

            $hetzner = $this->text(lc(config('catalog.dedicated.germany'))).$this->text(lc(config('catalog.dedicated.finland')));
            foreach (['Hetzner', 'Ryzen', 'Xeon', 'root'] as $literal) {
                $this->assertStringContainsString($literal, $hetzner, $locale.'/'.$literal);
            }

            $ovh = $this->text(lc(config('catalog.dedicated.france'))).$this->text(lc(config('catalog.dedicated.canada')));
            foreach (['OVH', 'DDoS'] as $literal) {
                $this->assertStringContainsString($literal, $ovh, $locale.'/'.$literal);
            }

            $usa = $this->text(lc(config('catalog.dedicated.usa')));
            foreach (['IP', 'CDN'] as $literal) {
                $this->assertStringContainsString($literal, $usa, $locale.'/'.$literal);
            }
        }
    }

    public function test_plan_identity_prices_resources_features_and_flags_are_unchanged(): void
    {
        $expected = [
            'germany' => [
                ['AX-42', 'AX-52', 'AX-102'], [123, 124, 125], [4900000, 6900000, 8900000], [49.0, 69.0, 89.0],
                [['Ryzen 7 7700 · 8c/16t', '64 GB DDR5 ECC', '2 × 512 GB NVMe Gen4'], ['Ryzen 9 7950X · 16c/32t', '128 GB DDR5 ECC', '2 × 1 TB NVMe Gen4'], ['Ryzen 9 7950X3D · 16c/32t', '128 GB DDR5 ECC', '2 × 1.92 TB NVMe Gen4']],
                [false, true, false], ['root', 'net10', 'ddos', 'uptime', 'instant', 'support'],
            ],
            'finland' => [
                ['FI-42', 'FI-52', 'FI-102'], [126, 127, 128], [4500000, 6400000, 8300000], [45.0, 64.0, 83.0],
                [['Ryzen 7 7700 · 8c/16t', '64 GB DDR5 ECC', '2 × 512 GB NVMe Gen4'], ['Ryzen 9 7950X · 16c/32t', '128 GB DDR5 ECC', '2 × 1 TB NVMe Gen4'], ['Ryzen 9 7950X3D · 16c/32t', '128 GB DDR5 ECC', '2 × 1.92 TB NVMe Gen4']],
                [false, true, false], ['root', 'net10', 'ddos', 'uptime', 'instant', 'support'],
            ],
            'france' => [
                ['RISE-1', 'ADV-1', 'SCALE-1'], [129, 130, 131], [4400000, 6900000, 11900000], [44.0, 69.0, 119.0],
                [['Xeon-E 2386G · 6c/12t', '32 GB DDR4 ECC', '2 × 512 GB NVMe'], ['Ryzen 9 5900X · 12c/24t', '64 GB DDR4 ECC', '2 × 960 GB NVMe'], ['EPYC 7313 · 16c/32t', '128 GB DDR4 ECC', '2 × 1.92 TB NVMe']],
                [false, true, false], ['root', 'ddos', 'net10', 'uptime', 'support', 'instant'],
            ],
            'canada' => [
                ['CA-RISE', 'CA-ADV', 'CA-SCALE'], [132, 133, 134], [4600000, 7200000, 12500000], [46.0, 72.0, 125.0],
                [['Xeon-E 2386G · 6c/12t', '32 GB DDR4 ECC', '2 × 512 GB NVMe'], ['Ryzen 9 5900X · 12c/24t', '64 GB DDR4 ECC', '2 × 960 GB NVMe'], ['EPYC 7313 · 16c/32t', '128 GB DDR4 ECC', '2 × 1.92 TB NVMe']],
                [false, true, false], ['root', 'ddos', 'net10', 'uptime', 'support', 'instant'],
            ],
            'usa' => [
                ['US-E', 'US-R', 'US-EPYC'], [135, 136, 137], [5400000, 7900000, 12900000], [54.0, 79.0, 129.0],
                [['Xeon E-2388G · 8c/16t', '64 GB DDR4 ECC', '2 × 960 GB NVMe'], ['Ryzen 9 7950X · 16c/32t', '128 GB DDR5 ECC', '2 × 1 TB NVMe Gen4'], ['EPYC 7443P · 24c/48t', '128 GB DDR4 ECC', '2 × 1.92 TB NVMe']],
                [false, true, false], ['root', 'net10', 'ddos', 'uptime', 'support', 'instant'],
            ],
        ];

        foreach ($expected as $slug => [$names, $pids, $irt, $eur, $resources, $popular, $features]) {
            $product = config('catalog.dedicated.'.$slug);
            $this->assertSame($names, array_column($product['plans'], 'name'), $slug.'/names');
            $this->assertSame($pids, array_column($product['plans'], 'pid'), $slug.'/pids');
            $this->assertSame($irt, array_column($product['plans'], 'irt'), $slug.'/irt');
            $this->assertSame($eur, array_column($product['plans'], 'eur'), $slug.'/eur');
            $this->assertSame($resources, array_map(fn (array $plan) => array_slice($plan['specs'], 0, 3), $product['plans']), $slug.'/resources');
            $this->assertSame($popular, array_map(fn (array $plan) => $plan['popular'] ?? false, $product['plans']), $slug.'/popular');
            $this->assertSame($features, $product['features'], $slug.'/features');
        }
    }

    public function test_shared_catalog_template_renders_each_location_in_each_new_language(): void
    {
        $expected = [
            'ru' => ['germany' => ['Выделенный сервер в Германии', 'настоящая немецкая инженерия.'], 'finland' => ['Выделенный сервер в Финляндии', 'прохладно, экологично, выгодно.'], 'france' => ['Выделенный сервер во Франции', 'под защитой от DDoS.'], 'canada' => ['Выделенный сервер в Канаде', 'мост в Северную Америку.'], 'usa' => ['Выделенный сервер в США', 'в центре мирового рынка.']],
            'az' => ['germany' => ['Almaniyada bare-metal server', 'əsl alman mühəndisliyi.'], 'finland' => ['Finlandiyada bare-metal server', 'sərin, yaşıl, sərfəli.'], 'france' => ['Fransada dedicated server', 'DDoS qalxanı ilə.'], 'canada' => ['Kanadada dedicated server', 'Şimali Amerika körpüsü.'], 'usa' => ['ABŞ-da dedicated server', 'qlobal bazarın mərkəzində.']],
            'fr' => ['germany' => ['Serveur bare metal en Allemagne', 'l’ingénierie allemande authentique.'], 'finland' => ['Serveur bare metal en Finlande', 'frais, écologiques et économiques.'], 'france' => ['Serveur dédié en France', 'protégés par un bouclier anti-DDoS.'], 'canada' => ['Serveur dédié au Canada', 'le pont nord-américain.'], 'usa' => ['Serveur dédié aux États-Unis', 'au cœur du marché mondial.']],
            'ar' => ['germany' => ['خادم Bare Metal في ألمانيا', 'هندسة ألمانية حقيقية.'], 'finland' => ['خادم Bare Metal في فنلندا', 'باردة وخضراء واقتصادية.'], 'france' => ['خادم مخصص في فرنسا', 'مع درع حماية من DDoS.'], 'canada' => ['خادم مخصص في كندا', 'جسر إلى أمريكا الشمالية.'], 'usa' => ['خادم مخصص في الولايات المتحدة', 'في قلب السوق العالمي.']],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            foreach (self::PRODUCTS as $slug) {
                $response = $this->get('/__test/dedicated-location-catalog/'.$slug.'/'.$locale)->assertOk();
                $html = $response->getContent();
                $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $direction = $locale === 'ar' ? 'rtl' : 'ltr';

                $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html, $slug.'/'.$locale.'/direction');
                $this->assertSame(1, substr_count($html, '<h1'), $slug.'/'.$locale.'/h1');
                $this->assertStringContainsString('id="pricing"', $html, $slug.'/'.$locale.'/pricing');
                $this->assertStringContainsString('id="faq"', $html, $slug.'/'.$locale.'/faq');
                foreach ($expected[$locale][$slug] as $copy) {
                    $this->assertStringContainsString($copy, $decoded, $slug.'/'.$locale.'/'.$copy);
                }
                $this->assertStringContainsString(lc(config('catalog.dedicated.'.$slug.'.faqs.0'))['q'], $decoded, $slug.'/'.$locale.'/native-faq');
                $this->assertStringNotContainsString(config('catalog.dedicated.'.$slug.'.en.t'), $decoded, $slug.'/'.$locale.'/english-title');
                $this->assertStringNotContainsString(config('catalog.dedicated.'.$slug.'.en.hero_g'), $decoded, $slug.'/'.$locale.'/english-hero');
            }
        }
    }

    private function text(mixed $value): string
    {
        return is_array($value) ? implode("\n", array_map(fn ($part) => $this->text($part), $value)) : (string) $value;
    }
}
