<?php

namespace Tests\Feature;

use App\Support\LicenseDirectory as Directory;
use Tests\TestCase;

final class LicenseDirectoryTest extends TestCase
{
    public function test_catalog_and_sales_handoff(): void
    {
        $this->assertCount(33, Directory::ITEMS);
        $this->assertCount(7, array_filter(Directory::ITEMS, fn($item) => $item[1] === 'bundle'));
        foreach (['fa','en','tr','ru','fr','ar','az'] as $lang) {
            app()->setLocale($lang);
            $copy = require lang_path($lang.'/license-guide.php');
            $this->assertSame(array_keys(require lang_path('en/license-guide.php')), array_keys($copy));
            foreach (Directory::ITEMS as $sku => $row) {
                foreach (['1','3'] as $term) {
                    $draft = Directory::inquiry($sku, $term);
                    $this->assertStringContainsString($row[0], $draft['subject']);
                    $this->assertStringContainsString($copy[$term === '1' ? 'one' : 'three'], $draft['body']);
                }
                if ($row[1] === 'bundle') {
                    foreach ([$row[2], ...explode(' ', $row[3])] as $code) {
                        $this->assertTrue(isset(Directory::ITEMS[$code]) || $code === 'tuxcare');
                    }
                } else {
                    $this->assertNotEmpty($copy[$row[2]]);
                }
            }
        }
        $this->assertNull(Directory::inquiry(['x'],'1'));
        $this->assertNull(Directory::inquiry('cpanel','12'));
        $this->assertNull(Directory::inquiry('other','3'));
    }

    public function test_public_views_offer_only_inquiries(): void
    {
        $pilot = ['ru','fr','ar','az'];
        config(['international-market.home_only_locales'=>$pilot, 'international-market.shared_products_locales'=>$pilot]);
        foreach (['','/en','/tr','/az','/ar','/ru','/fr'] as $prefix) {
            $base = $prefix.'/services/licenses';
            $html=$this->get($base)->assertOk()->assertDontSee('order/license-')->getContent();
            $this->assertSame(33, substr_count($html,'data-sku="'));
            $this->get($base.'/cpanel-vps-lite')->assertOk()->assertSee('LiteSpeed 4-Core')
                ->assertSee('license=cpanel-vps-lite')->assertSee('term=3')->assertDontSee('order/license-');
            $this->get($base.'/unknown')->assertNotFound();
        }
    }

    public function test_each_product_title_names_the_product_and_only_mentions_a_price_on_sale(): void
    {
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $lang => $prefix) {
            $copy = require lang_path($lang.'/license-guide.php');
            $titles = [];
            foreach (['cpanel', 'litespeed', 'cpanel-vps-bundle'] as $sku) {
                $html = $this->get($prefix.'/services/licenses/'.$sku)->assertOk()->getContent();
                $this->assertSame(1, preg_match('~<title>(.*?)</title>~s', $html, $match));
                $titles[] = $title = html_entity_decode($match[1], ENT_QUOTES);
                $this->assertStringContainsString(Directory::ITEMS[$sku][0], $title);
                // No sales catalogue in this test: a quote, never a price.
                $key = Directory::ITEMS[$sku][1] === 'bundle' ? 'seo_pack_quote' : 'seo_quote';
                $label = (Directory::ITEMS[$sku][1] === 'bundle' ? $copy['pack'].' ' : '').Directory::ITEMS[$sku][0];
                $this->assertStringStartsWith(str_replace(':name', $label, $copy[$key]), $title);
            }
            $this->assertSame($titles, array_unique($titles));
        }
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $lang) {
            $copy = require lang_path($lang.'/license-guide.php');
            foreach (['seo_buy', 'seo_quote', 'seo_pack_buy', 'seo_pack_quote'] as $key) {
                $this->assertStringContainsString(':name', $copy[$key]);
            }
        }
    }
}
