<?php

namespace Tests\Feature;

use App\Http\Controllers\Account\CloudStoreController;
use App\Support\PanelText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class CloudStoreLabelCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_image_labels_match_direct_translation_across_locales_and_catalogue_changes(): void
    {
        Http::preventStrayRequests();
        $items = collect([(object) ['key' => 'linux', 'label' => 'Ubuntu 24.04'],
            (object) ['key' => 'app', 'label' => trans('customer-flow.setup', [], 'fa')]]);
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar', 'en'] as $locale) {
            app()->setLocale($locale);
            $expected = $items->mapWithKeys(fn ($row) => [$row->key => PanelText::text($row->label)])->all();
            $this->assertSame($expected, CloudStoreController::localizedImageLabels($items));
            $this->assertSame($expected, CloudStoreController::localizedImageLabels($items));
        }
        $items->first()->label = 'Ubuntu 26.04';
        $this->assertSame('Ubuntu 26.04', CloudStoreController::localizedImageLabels($items)['linux']);
        $this->assertSame([], CloudStoreController::localizedImageLabels(collect()));
    }
}
