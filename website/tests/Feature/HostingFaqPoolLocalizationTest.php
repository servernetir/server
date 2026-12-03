<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Guards every shared hosting FAQ and proves the migration copy reaches the shared storefront. */
class HostingFaqPoolLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-shared-faq.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-shared-faq/'.$locale, function () {
                    $product = config('hosting.products.wordpress');
                    $featurePool = config('hosting.feature_pool');
                    $faqPool = config('hosting.faq_pool');

                    $features = array_values(array_map(
                        fn ($feature): array => is_array($feature) ? $feature : $featurePool[$feature],
                        $product['features']
                    ));
                    $faqs = array_values(array_map(
                        fn ($faq): array => is_array($faq) ? $faq : $faqPool[$faq],
                        $product['faqs']
                    ));

                    return view('pages.hosting', [
                        'category' => 'hosting',
                        'slug' => 'wordpress',
                        'product' => $product,
                        'features' => $features,
                        'faqs' => $faqs,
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

    public function test_every_shared_faq_has_native_seven_language_parity(): void
    {
        $pool = config('hosting.faq_pool');

        $this->assertSame(['activation', 'migration', 'refund', 'upgrade', 'os', 'manage'], array_keys($pool));
        foreach ($pool as $key => $map) {
            $this->assertSame(self::ALL_LOCALES, array_keys($map), $key.' locale order or membership differs.');
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertSame(['q', 'a'], array_keys($map[$locale]), $key.'/'.$locale.' shape differs.');
                $this->assertNotSame('', trim($map[$locale]['q']), $key.'/'.$locale.'/q is empty.');
                $this->assertNotSame('', trim($map[$locale]['a']), $key.'/'.$locale.'/a is empty.');
            }

            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($map['en'], $map[$locale], $key.'/'.$locale.' copies English.');
                $this->assertSame($this->urls($map['en']), $this->urls($map[$locale]), $key.'/'.$locale.' changes a URL.');
                $this->assertSame($this->placeholders($map['en']), $this->placeholders($map[$locale]), $key.'/'.$locale.' changes a placeholder.');
                $this->assertSame($this->htmlTags($map['en']), $this->htmlTags($map[$locale]), $key.'/'.$locale.' changes HTML structure.');
                $this->assertSame($this->numbers($map['en']), $this->numbers($map[$locale]), $key.'/'.$locale.' changes a numeric contract.');
            }
        }
    }

    public function test_migration_faq_is_native_and_referenced_by_the_same_real_products(): void
    {
        $expected = [
            'ru' => ['Как перенести сайт от текущего хостинг-провайдера?', 'Откройте тикет и укажите тип приложения, текущую панель управления, объём файлов, базы данных и электронной почты для технической проверки. Затем будут подтверждены совместимость с целевой средой, объём работ, возможная стоимость и сроки. Для динамических сайтов нужен план синхронизации данных, изменения DNS и возможного перерыва в работе.'],
            'az' => ['Sayt mövcud hostinq provayderindən necə köçürülür?', 'Texniki yoxlama üçün tətbiqin növünü, mövcud idarəetmə panelini, faylların, verilənlər bazasının və e-poçtun həcmini tiketdə bildirin. Sonra hədəf mühitlə uyğunluq, işin əhatəsi, mümkün ödəniş və vaxt təsdiqlənir. Dinamik saytlar üçün məlumatların sinxronlaşdırılması, DNS dəyişiklikləri və mümkün fasilə planlaşdırılmalıdır.'],
            'fr' => ['Comment migrer mon site depuis mon hébergeur actuel ?', 'Ouvrez un ticket en indiquant le type d’application, le panneau de contrôle actuel ainsi que la taille des fichiers, de la base de données et des e-mails pour l’étude technique. La compatibilité avec la destination, le périmètre, les frais éventuels et le calendrier seront ensuite confirmés. Les sites dynamiques nécessitent un plan de synchronisation des données, de modification du DNS et d’interruption éventuelle.'],
            'ar' => ['كيف أنقل موقعي من شركة الاستضافة الحالية؟', 'افتح تذكرة واذكر نوع التطبيق ولوحة التحكم الحالية وأحجام الملفات وقاعدة البيانات والبريد الإلكتروني لإجراء المراجعة الفنية. بعد ذلك يُؤكَّد توافق الوجهة ونطاق العمل وأي تكلفة محتملة والوقت المطلوب. تحتاج المواقع الديناميكية إلى خطة لمزامنة البيانات وتغيير DNS والتوقف المحتمل.'],
        ];

        foreach ($expected as $locale => [$question, $answer]) {
            $this->assertSame($question, config('hosting.faq_pool.migration.'.$locale.'.q'));
            $this->assertSame($answer, config('hosting.faq_pool.migration.'.$locale.'.a'));
            $this->assertStringContainsString('DNS', $answer, $locale.' lost the DNS technical literal.');
        }

        $consumers = [];
        foreach (config('hosting.products') as $slug => $product) {
            if (in_array('migration', $product['faqs'] ?? [], true)) {
                $consumers[] = $slug;
            }
        }

        $this->assertSame(['wordpress', 'woocommerce', 'linux', 'windows'], $consumers);
    }

    public function test_shared_wordpress_render_uses_the_native_migration_faq(): void
    {
        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-shared-faq/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(6, substr_count($html, '<article class="plan '));
            $this->assertSame(6, substr_count($html, '<div class="witem reveal"'));
            $this->assertSame(5, substr_count($html, '<details class="faq">'));
            $this->assertStringContainsString(config('hosting.faq_pool.migration.'.$locale.'.q'), $decoded);
            $this->assertStringContainsString(config('hosting.faq_pool.migration.'.$locale.'.a'), $decoded);
            $this->assertStringNotContainsString(config('hosting.faq_pool.migration.en.q'), $decoded);
            $this->assertStringNotContainsString(config('hosting.faq_pool.migration.en.a'), $decoded);
        }
    }

    private function strings(mixed $value): array
    {
        if (is_string($value)) {
            return [$value];
        }

        $strings = [];
        foreach ((array) $value as $leaf) {
            array_push($strings, ...$this->strings($leaf));
        }

        return $strings;
    }

    private function urls(mixed $value): array
    {
        preg_match_all('~(?:https?://)?(?:[a-z0-9-]+\.)+[a-z]{2,}(?:/[a-z0-9_./-]*)?~iu', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }

    private function placeholders(mixed $value): array
    {
        preg_match_all('/(?::[a-z_][a-z0-9_]*|\{\{[^}]+\}\})/iu', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }

    private function htmlTags(mixed $value): array
    {
        preg_match_all('/<\/?[a-z][^>]*>/iu', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }

    private function numbers(mixed $value): array
    {
        preg_match_all('/\d+(?:[.,]\d+)?/u', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }
}
