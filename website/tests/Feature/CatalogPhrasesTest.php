<?php

namespace Tests\Feature;

use Tests\TestCase;

class CatalogPhrasesTest extends TestCase
{
    private const LOCALES = ['ru', 'az', 'fr', 'ar'];

    /** A live catalog row that only has fa/en/tr copy must not show English on the other languages. */
    public function test_rows_without_their_own_copy_use_the_shared_phrase_list(): void
    {
        $row = ['fa' => 'سرور مجازی اتریش', 'en' => 'Austria VPS', 'tr' => 'Avusturya VPS'];

        foreach (self::LOCALES as $locale) {
            app()->setLocale($locale);
            $this->assertSame(trans('catalog-phrases')['Austria VPS'], lc($row), $locale);
            $this->assertNotSame('Austria VPS', lc($row), $locale);
        }

        foreach ($row as $locale => $text) {
            app()->setLocale($locale);
            $this->assertSame($text, lc($row));
        }
    }

    public function test_own_copy_wins_and_unknown_text_stays_as_it_is(): void
    {
        app()->setLocale('ru');

        $this->assertSame('Свой текст', lc(['en' => 'Austria VPS', 'ru' => 'Свой текст']));
        $this->assertSame('Not on the list', lc(['fa' => 'x', 'en' => 'Not on the list']));
        $this->assertSame('فقط فارسی', lc(['fa' => 'فقط فارسی']));
        $this->assertNull(lc([]));
        $this->assertSame(7, lc(['en' => 7]));
    }

    public function test_lists_are_localized_item_by_item_and_keep_their_keys(): void
    {
        app()->setLocale('fr');
        $list = lc(['en' => ['t' => 'Getting Started', 'url' => '/docs', 'n' => 3]]);

        $this->assertSame(['t', 'url', 'n'], array_keys($list));
        $this->assertNotSame('Getting Started', $list['t']);
        $this->assertSame('/docs', $list['url']);
        $this->assertSame(3, $list['n']);
    }

    /** Each language carries the main product names, and no phrase is blank. */
    public function test_every_list_covers_the_product_names(): void
    {
        foreach (self::LOCALES as $locale) {
            $phrases = trans('catalog-phrases', [], $locale);
            $this->assertIsArray($phrases);
            foreach (['Linux VPS', 'Windows VPS', 'Email Hosting', 'WordPress Hosting', 'Iran Infrastructure', 'Discord Bot Hosting'] as $name) {
                $this->assertArrayHasKey($name, $phrases, "$locale: $name");
            }
            foreach ($phrases as $english => $text) {
                $this->assertNotSame('', trim((string) $text), "$locale: $english");
            }
        }
    }
}
