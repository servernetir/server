<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HostingFeaturePoolLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const COMPLETED_FEATURES = [
        'nvme', 'litespeed', 'migrate', 'staging', 'ssh', 'redis', 'panel', 'whitelabel',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-feature-pool.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-feature-pool/'.$locale, function () use ($locale) {
                    $pool = config('hosting.feature_pool');
                    $features = array_map(fn (string $key): array => $pool[$key], self::COMPLETED_FEATURES);
                    $copy = [
                        'ru' => ['t' => 'Возможности хостинга', 'tag' => 'Общая платформа ServerNet', 'hero_t' => 'Хостинг ServerNet,', 'hero_g' => 'полный набор возможностей.', 'hero_d' => 'Проверка общей страницы хостинга с локализованными возможностями.'],
                        'az' => ['t' => 'Hostinq imkanları', 'tag' => 'ServerNet ortaq platforması', 'hero_t' => 'ServerNet hostinqi,', 'hero_g' => 'tam imkan dəsti.', 'hero_d' => 'Lokallaşdırılmış imkanlarla ortaq hostinq səhifəsinin yoxlanması.'],
                        'fr' => ['t' => 'Fonctionnalités d’hébergement', 'tag' => 'Plateforme commune ServerNet', 'hero_t' => 'Hébergement ServerNet,', 'hero_g' => 'toutes les fonctionnalités.', 'hero_d' => 'Vérification de la page d’hébergement commune avec ses fonctionnalités localisées.'],
                        'ar' => ['t' => 'مزايا الاستضافة', 'tag' => 'منصة ServerNet المشتركة', 'hero_t' => 'استضافة ServerNet،', 'hero_g' => 'بمجموعة مزايا متكاملة.', 'hero_d' => 'اختبار صفحة الاستضافة المشتركة مع المزايا المترجمة.'],
                    ];

                    return view('pages.hosting', [
                        'category' => 'hosting',
                        'slug' => 'feature-pool-test',
                        'product' => [$locale => $copy[$locale]] + [
                            'chips' => [],
                            'plans' => [],
                            'features' => self::COMPLETED_FEATURES,
                            'faqs' => [],
                            'inc_strip' => false,
                        ],
                        'features' => $features,
                        'faqs' => [],
                        'related' => [],
                        'tlds' => [],
                        'cloudStoreHref' => null,
                        'planHrefs' => [],
                        'liveStock' => null,
                        'orderable' => [],
                    ]);
                })->name($name);
        }
    }

    public function test_the_whole_shared_feature_pool_has_the_same_native_shape_in_all_languages(): void
    {
        $pool = config('hosting.feature_pool');

        $this->assertCount(18, $pool, 'Keep every shared hosting feature in this structural audit.');
        foreach ($pool as $key => $feature) {
            $this->assertArrayHasKey('icon', $feature, $key.'/icon is missing.');
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $feature, $key.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame(['t', 'd'], array_keys($feature[$locale]), $key.'/'.$locale.' shape differs.');
                foreach ($feature[$locale] as $leaf => $value) {
                    $this->assertIsString($value, $key.'/'.$locale.'/'.$leaf.' must remain a string.');
                    $this->assertNotSame('', trim($value), $key.'/'.$locale.'/'.$leaf.' is empty.');
                }
            }
        }

        foreach (self::COMPLETED_FEATURES as $key) {
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($pool[$key]['en'], $pool[$key][$locale], $key.'/'.$locale.' copies English.');
                $this->assertNotSame($pool[$key]['en']['t'], $pool[$key][$locale]['t'], $key.'/'.$locale.'/t copies English.');
                $this->assertNotSame($pool[$key]['en']['d'], $pool[$key][$locale]['d'], $key.'/'.$locale.'/d copies English.');
            }
        }
    }

    public function test_the_real_shared_hosting_template_renders_all_completed_features_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['NVMe-хранилище RAID-10', 'Веб-сервер LiteSpeed Enterprise', 'Плановый перенос сайта', 'Тестовая среда', 'Доступ по SSH и работа с Git', 'Кэш Redis / Memcached', 'Профессиональная панель управления', 'Хостинг под вашим брендом'],
            'az' => ['NVMe RAID-10 yaddaşı', 'LiteSpeed Enterprise veb serveri', 'Planlı sayt köçürülməsi', 'Sınaq mühiti', 'SSH və Git girişi', 'Redis / Memcached keşi', 'Peşəkar idarəetmə paneli', 'Öz brendinizlə hostinq'],
            'fr' => ['Stockage NVMe en RAID 10', 'Serveur web LiteSpeed Enterprise', 'Migration de site planifiée', 'Environnement de préproduction', 'Accès SSH et Git', 'Cache Redis / Memcached', 'Panneau de contrôle professionnel', 'Hébergement à votre marque'],
            'ar' => ['تخزين NVMe بتقنية RAID-10', 'خادم الويب LiteSpeed Enterprise', 'نقل الموقع وفق خطة فنية', 'بيئة تجريبية', 'وصول SSH وGit', 'تخزين مؤقت عبر Redis / Memcached', 'لوحة تحكم احترافية', 'استضافة بعلامتك التجارية'],
        ];
        $english = array_map(fn (string $key): string => config('hosting.feature_pool.'.$key.'.en.t'), self::COMPLETED_FEATURES);

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-feature-pool/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertSame(8, substr_count($html, '<div class="witem reveal"'));
            foreach ($expected[$locale] as $title) {
                $this->assertStringContainsString('<h4>'.$title.'</h4>', $decoded);
            }
            foreach ($english as $fallback) {
                $this->assertStringNotContainsString('<h4>'.$fallback.'</h4>', $decoded);
            }
        }
    }
}
