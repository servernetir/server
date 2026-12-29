<?php

namespace Tests\Feature;

use App\Support\InternationalMarket;
use App\Support\PublicMenuPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class PersianCloudGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_foreign_guides_cannot_render_the_persian_vps_landing_page(): void
    {
        Http::preventStrayRequests();
        $this->assertArrayNotHasKey('guidevpsiran', PublicMenuPages::definitions());
        $this->assertNotContains('/vps/iran', array_column(InternationalMarket::pageDefinitions(), 'path'));
        foreach (['en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            $this->get('/'.$locale.'/vps/iran')
                ->assertNotFound()
                ->assertDontSee('id="ir-vps-picker"', false)
                ->assertDontSee('ir-tehran');
            $this->get('/'.$locale.'/vps/iran?lang=fa&panel_lang=fa')->assertNotFound();
        }
    }
}
