<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudKubernetesLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.cloud-kubernetes.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/cloud-kubernetes/'.$locale, fn () => app(CatalogController::class)->show('cloud', 'kubernetes'))
                    ->name($name);
            }
        }
    }

    public function test_every_kubernetes_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.cloud.kubernetes'), 'kubernetes', $maps);

        $this->assertCount(17, $maps, 'Audit the whole Kubernetes core, including three uses of the API specification.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame(is_array($map['en']), is_array($map[$locale]), $path.'/'.$locale.' type differs.');
                if (is_array($map['en'])) {
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $path.'/'.$locale.' shape differs.');
                    foreach ($map[$locale] as $leaf) {
                        $this->assertNotSame('', trim($leaf), $path.'/'.$locale.' has an empty leaf.');
                    }
                } else {
                    $this->assertNotSame('', trim($map[$locale]), $path.'/'.$locale.' is empty.');
                }
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($map['en'], $map[$locale], $path.'/'.$locale.' copies English.');
            }
        }
    }

    public function test_shared_features_and_faqs_used_by_kubernetes_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.cloud.kubernetes.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.cloud.kubernetes.faqs'), 'is_string'));
        $this->assertSame(['scale', 'uptime', 'backup', 'support', 'net10'], $featureKeys);
        $this->assertSame(['activation', 'manage', 'refund'], $faqKeys);
        $this->assertCount(6, config('catalog.cloud.kubernetes.features'));
        $this->assertCount(4, config('catalog.cloud.kubernetes.faqs'));

        foreach (['feature_pool' => $featureKeys, 'faq_pool' => $faqKeys] as $pool => $keys) {
            foreach ($keys as $key) {
                $map = config('hosting.'.$pool.'.'.$key);
                foreach (self::ALL_LOCALES as $locale) {
                    $this->assertArrayHasKey($locale, $map, $pool.'/'.$key.'/'.$locale.' must not fall back.');
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $pool.'/'.$key.'/'.$locale.' shape differs.');
                    foreach ($map[$locale] as $leaf) {
                        $this->assertNotSame('', trim($leaf), $pool.'/'.$key.'/'.$locale.' has an empty leaf.');
                    }
                }
                foreach (self::NEW_LOCALES as $locale) {
                    $this->assertNotSame($map['en'], $map[$locale], $pool.'/'.$key.'/'.$locale.' copies English.');
                }
            }
        }
    }

    public function test_plan_identity_prices_and_fixed_specs_are_unchanged(): void
    {
        $product = config('catalog.cloud.kubernetes');
        $plans = $product['plans'];
        $this->assertSame(['K-DEV', 'K-PROD', 'K-ENT'], array_column($plans, 'name'));
        $this->assertSame([180, 181, 182], array_column($plans, 'pid'));
        $this->assertSame([1990000, 5900000], array_column($plans, 'irt'));
        $this->assertSame([19.9, 59.0], array_column($plans, 'eur'));
        $this->assertArrayNotHasKey('irt', $plans[2]);
        $this->assertArrayNotHasKey('eur', $plans[2]);
        $this->assertTrue($plans[1]['popular']);
        $this->assertTrue($plans[2]['contact']);
        $this->assertSame(['CNCF Conformant', 'Free Control Plane', 'Auto-Scaling', 'LB + Storage CSI', 'kubectl Ready'], $product['chips']);
        $this->assertSame('80 GB NVMe CSI', $plans[0]['specs'][2]);
        $this->assertSame('360 GB NVMe CSI', $plans[1]['specs'][2]);

        foreach (self::NEW_LOCALES as $locale) {
            $this->assertStringContainsString('2v/4G', $plans[0]['specs'][0][$locale]);
            $this->assertStringContainsString('4v/8G', $plans[1]['specs'][0][$locale]);
            $this->assertStringContainsString('HA', $plans[1]['specs'][1][$locale]);
            $this->assertStringContainsString('2', $plans[1]['specs'][3][$locale]);
            foreach (['GPU', 'GitOps', 'SLA'] as $index => $technicalName) {
                $this->assertStringContainsString($technicalName, $plans[2]['specs'][$index][$locale]);
            }
        }

        $this->assertSame([
            ['p', '$ snet k8s create --name prod --nodes 3 --plan k-4'],
            ['ok', '✔ cluster ready in 2m41s (v1.31, HA control plane)'],
            ['p', '$ snet k8s kubeconfig prod > ~/.kube/config'],
            ['p', '$ kubectl get nodes'],
            ['w', 'prod-node-1   Ready   45s    prod-node-2   Ready   43s'],
            ['p', '$ kubectl apply -f app.yaml'],
            ['ok', '✔ deployment.apps/shop created — LB: 185.xx.xx.10'],
        ], $product['signature']['lines']);
    }

    public function test_shared_catalog_template_renders_each_new_language_core_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Управляемый Kubernetes,', 'Настоящий кластер за три минуты', '2 рабочих узла 2v/4G', 'Обновления без простоя', 'Действительно ли управляющий контур бесплатен?', 'Соглашение об уровне обслуживания', 'Кто управляет сервером — я или вы?'],
            'az' => ['İdarə olunan Kubernetes,', 'Üç dəqiqəyə real klaster', '2 işçi qovşaq 2v/4G', 'Fasiləsiz yeniləmələr', 'İdarəetmə müstəvisi həqiqətən pulsuzdur?', 'Xidmət səviyyəsi razılaşması', 'Serveri mən idarə edirəm, yoxsa siz?'],
            'fr' => ['Kubernetes managé,', 'Un véritable cluster en trois minutes', '2 nœuds de travail 2v/4G', 'Mises à niveau sans interruption', 'Le plan de contrôle est-il vraiment gratuit ?', 'Accord de niveau de service', 'Est-ce moi ou vous qui gérez le serveur ?'],
            'ar' => ['Kubernetes مُدار،', 'عنقود حقيقي في ثلاث دقائق', '2 عقدة عمل بسعة 2v/4G', 'ترقيات بلا انقطاع', 'هل مستوى التحكم مجاني حقًا؟', 'اتفاقية مستوى الخدمة', 'هل أتولى إدارة الخادم أم تتولونها أنتم؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/cloud-kubernetes/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString('id="pricing"', $html);
            $this->assertStringContainsString('id="faq"', $html);
            $this->assertSame(3, substr_count($html, '<article class="plan'));
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, $decoded);
            }
            $this->assertStringNotContainsString('Is the control plane really free?', $decoded);
            $this->assertStringNotContainsString('Zero-Downtime Upgrades', $decoded);
            $this->assertStringNotContainsString('Is the server managed by me or by you?', $decoded);
            $this->assertStringNotContainsString('Service-Level Agreement', $decoded);
        }
    }

    /** @param array<string,array<mixed>> $maps */
    private function collectLocaleMaps(array $value, string $path, array &$maps): void
    {
        if (isset($value['fa'], $value['en'], $value['tr'])) {
            $maps[$path] = $value;
        }
        foreach ($value as $key => $nested) {
            if (is_array($nested)) {
                $this->collectLocaleMaps($nested, $path.'.'.$key, $maps);
            }
        }
    }
}
