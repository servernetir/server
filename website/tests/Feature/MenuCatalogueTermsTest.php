<?php

namespace Tests\Feature;

use App\Services\SiteMenu;
use Tests\TestCase;

class MenuCatalogueTermsTest extends TestCase
{
    public function test_catalogue_uses_local_terms_without_renaming_product_routes(): void
    {
        $menu = app(SiteMenu::class)->mega();
        $hosting = collect($menu['hosting']['groups'])->flatMap(fn ($group) => $group['items'])->keyBy('slug');
        $this->assertSame('Python barındırma', $hosting['python']['tr']);
        $this->assertSame('Python Hosting', $hosting['python']['en']);
        $this->assertSame('cPanel satıcılığı', $hosting['reseller-linux']['az']);
        $this->assertSame('cPanel bayiliği', $hosting['reseller-linux']['tr']);
        $cloud = collect($menu['cloud']['groups'])->flatMap(fn ($group) => $group['items'])->keyBy('slug');
        $this->assertSame('Nesne depolama', $cloud['object-storage']['tr']);
    }
}
