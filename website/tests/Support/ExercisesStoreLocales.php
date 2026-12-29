<?php

namespace Tests\Support;

use App\Support\InternationalMarket;

trait ExercisesStoreLocales
{
    public static function salesLocales(): iterable
    {
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $lang) {
            yield $lang => [$lang];
        }
    }

    /** Exercise the localized form including its actual POST destination. */
    private function orderFormAction(string $lang, array $query): string
    {
        config(['international-market.console_store_locales' => InternationalMarket::PILOT_LOCALES]);
        $url = InternationalMarket::consoleStoreUrls()[$lang].'?'.http_build_query($query);
        $page = $this->get($url)->assertOk()->assertSee('lang="'.$lang.'"', false);
        $doc = new \DOMDocument();
        @$doc->loadHTML('<?xml encoding="UTF-8">'.$page->getContent());
        $xp = new \DOMXPath($doc);
        $selector = isset($query['application']) ? '@data-n8n-order' : '@id="cvb-form"';
        $forms = $xp->query('//form['.$selector.']');
        self::assertSame(1, $forms->length, $lang);
        $form = $forms->item(0);
        self::assertSame('post', strtolower($form->getAttribute('method')));
        foreach (['location', 'plan'] as $key) {
            $input = $xp->query('.//input[@name="'.$key.'"][@checked or @type="hidden"]', $form);
            self::assertSame(1, $input->length, $lang.' '.$key);
            self::assertSame($query[$key], $input->item(0)->getAttribute('value'));
        }
        $target = $form->getAttribute('action');
        self::assertStringEndsWith('/account/cloud-store', parse_url($target, PHP_URL_PATH));
        return $target;
    }
}
