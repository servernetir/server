<?php

namespace Tests\Feature;

use Tests\TestCase;

class BillingConfigLocalizationTest extends TestCase
{
    private const LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const REFERENCE = [
        'cycles.monthly.label' => ['fa' => 'ماهانه', 'en' => 'Monthly', 'tr' => 'Aylık'],
        'cycles.quarterly.label' => ['fa' => 'سه‌ماهه', 'en' => 'Quarterly', 'tr' => 'Üç aylık'],
        'cycles.semiannual.label' => ['fa' => 'شش‌ماهه', 'en' => 'Semi-annual', 'tr' => 'Altı aylık'],
        'cycles.yearly.label' => ['fa' => 'سالانه', 'en' => 'Yearly', 'tr' => 'Yıllık'],
        'locations.FI.label' => ['fa' => 'فنلاند', 'en' => 'Finland', 'tr' => 'Finlandiya'],
        'locations.FI.city' => ['fa' => 'هلسینکی', 'en' => 'Helsinki', 'tr' => 'Helsinki'],
        'locations.FI.note' => ['fa' => 'فضای ذخیره‌سازی در هلسینکی.', 'en' => 'Storage in Helsinki.', 'tr' => 'Helsinki depolama.'],
        'locations.IR.label' => ['fa' => 'ایران', 'en' => 'Iran', 'tr' => 'İran'],
        'locations.IR.city' => ['fa' => 'تهران', 'en' => 'Tehran', 'tr' => 'Tahran'],
        'locations.IR.note' => [
            'fa' => 'کم‌ترین پینگ برای کاربرانِ داخل ایران و پرداختِ ریالی.',
            'en' => 'Lowest latency for visitors inside Iran.',
            'tr' => 'İran içindeki ziyaretçiler için en düşük gecikme.',
        ],
        'locations.DE.label' => ['fa' => 'آلمان', 'en' => 'Germany', 'tr' => 'Almanya'],
        'locations.DE.city' => ['fa' => 'فرانکفورت', 'en' => 'Frankfurt', 'tr' => 'Frankfurt'],
        'locations.DE.note' => [
            'fa' => 'مناسبِ مخاطبِ بین‌المللی و اتصال به سرویس‌های خارجی‌ای که روی IP ایران در دسترس نیستند.',
            'en' => 'Best for international audiences and global services.',
            'tr' => 'Uluslararası kitleler için en iyisi.',
        ],
    ];

    private const TARGET = [
        'cycles.monthly.label' => [
            'ru' => 'Ежемесячно',
            'az' => 'Aylıq',
            'fr' => 'Mensuel',
            'ar' => 'شهري',
        ],
        'cycles.quarterly.label' => [
            'ru' => 'Ежеквартально',
            'az' => 'Rüblük',
            'fr' => 'Trimestriel',
            'ar' => 'ربع سنوي',
        ],
        'cycles.semiannual.label' => [
            'ru' => 'Раз в полгода',
            'az' => 'Yarımillik',
            'fr' => 'Semestriel',
            'ar' => 'نصف سنوي',
        ],
        'cycles.yearly.label' => [
            'ru' => 'Ежегодно',
            'az' => 'İllik',
            'fr' => 'Annuel',
            'ar' => 'سنوي',
        ],
        'locations.FI.label' => [
            'ru' => 'Финляндия',
            'az' => 'Finlandiya',
            'fr' => 'Finlande',
            'ar' => 'فنلندا',
        ],
        'locations.FI.city' => [
            'ru' => 'Хельсинки',
            'az' => 'Helsinki',
            'fr' => 'Helsinki',
            'ar' => 'هلسنكي',
        ],
        'locations.FI.note' => [
            'ru' => 'Хранилище в Хельсинки.',
            'az' => 'Helsinkidə saxlama.',
            'fr' => 'Stockage à Helsinki.',
            'ar' => 'تخزين في هلسنكي.',
        ],
        'locations.IR.label' => [
            'ru' => 'Иран',
            'az' => 'İran',
            'fr' => 'Iran',
            'ar' => 'إيران',
        ],
        'locations.IR.city' => [
            'ru' => 'Тегеран',
            'az' => 'Tehran',
            'fr' => 'Téhéran',
            'ar' => 'طهران',
        ],
        'locations.IR.note' => [
            'ru' => 'Минимальная задержка для посетителей из Ирана.',
            'az' => 'İrandakı ziyarətçilər üçün ən aşağı gecikmə.',
            'fr' => 'Latence minimale pour les visiteurs en Iran.',
            'ar' => 'أقل زمن استجابة للزوار داخل إيران.',
        ],
        'locations.DE.label' => [
            'ru' => 'Германия',
            'az' => 'Almaniya',
            'fr' => 'Allemagne',
            'ar' => 'ألمانيا',
        ],
        'locations.DE.city' => [
            'ru' => 'Франкфурт',
            'az' => 'Frankfurt',
            'fr' => 'Francfort',
            'ar' => 'فرانكفورت',
        ],
        'locations.DE.note' => [
            'ru' => 'Оптимально для международной аудитории и глобальных сервисов.',
            'az' => 'Beynəlxalq auditoriya və qlobal xidmətlər üçün ən yaxşı seçimdir.',
            'fr' => 'Idéal pour les publics internationaux et les services mondiaux.',
            'ar' => 'الأفضل للجمهور الدولي والخدمات العالمية.',
        ],
    ];

    public function test_all_billing_copy_maps_have_the_exact_seven_locale_shape(): void
    {
        $maps = $this->localeMaps();

        $this->assertCount(13, $maps);
        $this->assertSame(array_keys(self::TARGET), array_keys($maps));
        foreach ($maps as $path => $map) {
            $this->assertSame(self::LOCALES, array_keys($map), $path);
            foreach (self::LOCALES as $locale) {
                $this->assertIsString($map[$locale], $path.' / '.$locale);
                $this->assertNotSame('', trim($map[$locale]), $path.' / '.$locale);
            }
        }
    }

    public function test_reference_and_target_copy_match_the_reviewed_values(): void
    {
        foreach ($this->localeMaps() as $path => $map) {
            $this->assertSame(self::REFERENCE[$path], array_intersect_key($map, array_flip(['fa', 'en', 'tr'])), $path);
            $this->assertSame(self::TARGET[$path], array_intersect_key($map, array_flip(['ru', 'az', 'fr', 'ar'])), $path);

            foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
                $this->assertNotSame($map['fa'], $map[$locale], $path.' / '.$locale);
                $this->assertDoesNotMatchRegularExpression('~https?://|<[^>]+>|:[a-z_]+~i', $map[$locale], $path.' / '.$locale);
            }
        }
    }

    public function test_unchanged_english_values_are_only_reviewed_place_names(): void
    {
        $unchanged = [];
        foreach ($this->localeMaps() as $path => $map) {
            foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
                if ($map[$locale] === $map['en']) {
                    $unchanged[] = $path.'|'.$locale.'|'.$map[$locale];
                }
            }
        }

        $this->assertSame([
            'locations.FI.city|az|Helsinki',
            'locations.FI.city|fr|Helsinki',
            'locations.IR.label|fr|Iran',
            'locations.IR.city|az|Tehran',
            'locations.DE.city|az|Frankfurt',
        ], $unchanged);
    }

    public function test_financial_access_and_lifecycle_policy_values_are_unchanged(): void
    {
        $config = $this->config();

        $this->assertSame([20], $config['internal_service_ids']);
        $this->assertSame('Asia/Tehran', $config['timezone']);
        $this->assertSame(15, $config['lifecycle_retry_minutes']);
        $this->assertSame(['customer_id' => 1, 'customer_code' => 'SN-457136'], $config['complimentary_services']);
        $this->assertSame(24, $config['order_expiry_hours']);
        $this->assertSame(14, $config['order_expiry_bank_grace_days']);
        $this->assertSame([
            'monthly' => ['months' => 1, 'discount_pct' => 0],
            'quarterly' => ['months' => 3, 'discount_pct' => 5],
            'semiannual' => ['months' => 6, 'discount_pct' => 10],
            'yearly' => ['months' => 12, 'discount_pct' => 20],
        ], array_map(
            static fn (array $cycle): array => [
                'months' => $cycle['months'],
                'discount_pct' => $cycle['discount_pct'],
            ],
            $config['cycles'],
        ));
        $this->assertSame('monthly', $config['default_cycle']);
        $this->assertSame(['hetzner'], $config['cycle_convert_providers']);
        $this->assertSame(['FI' => 1.0, 'IR' => 1.0, 'DE' => 1.0], array_map(
            static fn (array $location): float => $location['multiplier'],
            $config['locations'],
        ));
        $this->assertSame(['FI' => '🇫🇮', 'IR' => '🇮🇷', 'DE' => '🇩🇪'], array_map(
            static fn (array $location): string => $location['flag'],
            $config['locations'],
        ));
        $this->assertSame(48, $config['invoice_hold_hours']);
    }

    private function localeMaps(): array
    {
        $maps = [];
        $this->collectLocaleMaps($this->config(), '', $maps);

        return $maps;
    }

    private function collectLocaleMaps(array $value, string $path, array &$maps): void
    {
        if (isset($value['fa'], $value['en'], $value['tr'])) {
            $maps[$path] = $value;

            return;
        }

        foreach ($value as $key => $child) {
            if (is_array($child)) {
                $this->collectLocaleMaps($child, ltrim($path.'.'.$key, '.'), $maps);
            }
        }
    }

    private function config(): array
    {
        return require config_path('billing.php');
    }
}
