<?php

namespace Tests\Feature;

use App\Models\ServerPart;
use App\Services\Shop\HardwarePresentation;
use App\Services\Shop\PartFinder;
use App\Services\Shop\PartsCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ServerPartsSupplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_catalog_matches_its_offer_and_does_not_change_legacy_prices(): void
    {
        app()->setLocale('fa');
        $part = new ServerPart(['condition'=>'catalog','price_contact'=>false,'price_eur'=>12000,
            'price_irt'=>11110000,'in_stock'=>true,'attrs'=>['store_toman'=>true]]);
        $this->assertSame(fa_num('11,110,000').' تومان', $part->displayPrice());
        $this->assertSame(__('ui.parts_in_stock'), HardwarePresentation::stock($part));
        $this->assertSame('111100000', (string) HardwarePresentation::offer($part)['price']);
        app()->setLocale('fr');
        $this->assertSame('€120.00', $part->displayPrice());
        $this->assertSame('EUR', HardwarePresentation::offer($part)['priceCurrency']);
        $part->price_contact = true;
        $this->assertNull(HardwarePresentation::offer($part));
        $part->attrs = [];
        $part->price_contact = false;
        $this->assertNull($part->localToman());
    }

    public function test_search_cache_is_flushed_and_unknown_compatibility_is_not_a_match(): void
    {
        $item = ServerPart::create(['slug'=>'test-ram-12','category'=>'ram','brand'=>'HPE','active'=>true,
            'condition'=>'catalog','name'=>['en'=>'DDR5 32GB','fa'=>'رم ۳۲ گیگ'],
            'attrs'=>['part_number'=>'P12345-B21'],'compat_gens'=>['gen12']]);
        $service = app(PartFinder::class);
        $key = PartFinder::normalize('P۱۲۳۴۵ B۲۱');
        $this->assertSame([$item->id], $service->ids($key, null, null));
        $this->assertSame([$item->id], $service->ids($key, 'ram', 'gen12'));
        $this->assertSame([], $service->ids($key, null, 'gen11'));
        $item->update(['active'=>false]);
        app(PartsCatalog::class)->flush();
        $this->assertSame([], $service->ids($key, null, null));
    }
}
