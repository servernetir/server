<?php

namespace Tests\Feature;

use App\Services\SiteMenu;
use Tests\TestCase;

class MenuCatalogueTermsTest extends TestCase
{
    public function test_legacy_terms_preserve_routes_custom_labels_and_repeat_renders(): void
    {
        $items = [
            ['slug' => 'python', 'tr' => 'Python Hosting', 'en' => 'Python Hosting'],
            ['slug' => 'reseller-linux', 'az' => 'cPanel reseller', 'tr' => 'Özel'],
        ];
        config([SiteMenu::SOURCE => [
            'vps' => ['groups' => []],
            'hosting' => ['groups' => [['tr' => 'Bayilik (Reseller)', 'items' => $items]]],
        ]]);
        $menu = app(SiteMenu::class);
        $first = $menu->mega();
        $items[0]['tr'] = 'Python barındırma';
        $items[1]['az'] = 'cPanel satıcılığı';
        $this->assertSame(['tr' => 'Hosting bayiliği', 'items' => $items], $first['hosting']['groups'][0]);
        config([SiteMenu::SOURCE => $first]);
        $this->assertSame($first, $menu->mega());
    }
}
