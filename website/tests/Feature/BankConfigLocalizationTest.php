<?php

namespace Tests\Feature;

use App\Support\IranianBank;
use App\Support\PanelText;
use Tests\TestCase;

class BankConfigLocalizationTest extends TestCase
{
    private const LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const BANK_SLUGS = [
        'melli',
        'sepah',
        'tosee-saderat',
        'sanat-madan',
        'keshavarzi',
        'maskan',
        'postbank',
        'tosee-taavon',
        'eghtesad-novin',
        'parsian',
        'pasargad',
        'karafarin',
        'saman',
        'sina',
        'sarmaye',
        'ayandeh',
        'shahr',
        'day',
        'saderat',
        'mellat',
        'refah',
        'ansar',
        'mehr-eghtesad',
        'hekmat',
        'mehr-iran',
        'iranzamin',
        'gardeshgari',
        'kosar',
        'melal',
        'noor',
        'tosee',
        'markazi',
    ];

    public function test_every_bank_has_exact_reviewed_seven_locale_shape(): void
    {
        $banks = $this->banks();

        $this->assertSame(self::BANK_SLUGS, array_keys($banks));
        $this->assertCount(32, $banks);

        foreach ($banks as $slug => $bank) {
            $this->assertSame(
                ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar', 'short', 'color'],
                array_keys($bank),
                $slug,
            );

            foreach (self::LOCALES as $locale) {
                $this->assertIsString($bank[$locale], $slug.' / '.$locale);
                $this->assertNotSame('', trim($bank[$locale]), $slug.' / '.$locale);
            }

            foreach (['tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
                $this->assertNotSame($bank['fa'], $bank[$locale], $slug.' / '.$locale);
                $this->assertNotSame($bank['en'], $bank[$locale], $slug.' / '.$locale);
                $this->assertDoesNotMatchRegularExpression(
                    '~https?://|<[^>]+>|:[a-z_]+|\d~iu',
                    $bank[$locale],
                    $slug.' / '.$locale,
                );
            }

            $this->assertStringContainsString('Bankası', $bank['tr'], $slug.' / tr');
            $this->assertMatchesRegularExpression('/\p{Cyrillic}/u', $bank['ru'], $slug.' / ru');
            $this->assertStringContainsString('Bankı', $bank['az'], $slug.' / az');
            $this->assertStringContainsString('Banque', $bank['fr'], $slug.' / fr');
            $this->assertMatchesRegularExpression('/\p{Arabic}/u', $bank['ar'], $slug.' / ar');
        }
    }

    public function test_reference_target_and_visual_metadata_match_reviewed_content(): void
    {
        $reference = [];
        $target = [];
        $visual = [];

        foreach ($this->banks() as $slug => $bank) {
            $reference[] = ['slug' => $slug, 'fa' => $bank['fa'], 'en' => $bank['en']];
            $target[] = [
                'slug' => $slug,
                'tr' => $bank['tr'],
                'ru' => $bank['ru'],
                'az' => $bank['az'],
                'fr' => $bank['fr'],
                'ar' => $bank['ar'],
            ];
            $visual[] = ['slug' => $slug, 'short' => $bank['short'], 'color' => $bank['color']];
        }

        $this->assertSame(
            '3e20e25d3e3f76d70512d1fac41962b84fe95766ab3026b6d1749e593f94ce2e',
            $this->contentHash($reference),
            'fa/en bank identities changed',
        );
        $this->assertSame(
            '284d9287f9afbabff66631a1654188086331535f5631cb800893fe2138052740',
            $this->contentHash($target),
            'reviewed localized bank identities changed',
        );
        $this->assertSame(
            'a3bf26e6f9525ac9463a387146045894f42cfb7d6ff59b18500bfeefd9c31ab3',
            $this->contentHash($visual),
            'bank short labels or colors changed',
        );
    }

    public function test_bin_mapping_is_unchanged_and_points_only_to_defined_banks(): void
    {
        $pairs = [];
        foreach ((array) config('banks.bins', []) as $bin => $slug) {
            $pairs[] = [(string) $bin, $slug];
            $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $bin);
            $this->assertArrayHasKey($slug, $this->banks(), (string) $bin);
        }

        $this->assertCount(40, $pairs);
        $this->assertSame(
            '83580a051fa71ac682ad97bd68ce6190397eacd85976cf4f28b369c7a69d7c2a',
            $this->contentHash($pairs),
            'BIN-to-bank mapping changed',
        );
    }

    public function test_bank_consumers_use_the_current_locale_instead_of_english_fallback(): void
    {
        $original = app()->getLocale();

        try {
            foreach (self::LOCALES as $locale) {
                app()->setLocale($locale);
                $expected = $this->banks()['melli'][$locale];

                $this->assertSame($expected, IranianBank::bySlug('melli')['name'], $locale);
                $this->assertSame($expected, IranianBank::fromBin('603799')['name'], $locale);
                $this->assertSame(
                    $locale === 'fa' ? 'بانک ملی ایران' : $expected,
                    PanelText::bank('بانک ملی ایران'),
                    $locale,
                );

                $expectedShort = $locale === 'fa'
                    ? $this->banks()['melli']['short']
                    : mb_substr($expected, 0, 2);
                $this->assertSame($expectedShort, IranianBank::bySlug('melli')['short'], $locale);
            }
        } finally {
            app()->setLocale($original);
        }
    }

    private function banks(): array
    {
        return (array) config('banks.banks', []);
    }

    private function contentHash(array $value): string
    {
        return hash('sha256', json_encode(
            $value,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));
    }
}
