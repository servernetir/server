<?php

namespace Tests\Feature;

use App\Models\CloudLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CloudLocationDirectLinksTest extends TestCase
{
    use RefreshDatabase;

    /** A city with a country page redirects there, so the strip links to the final page. */
    public function test_location_strip_links_to_the_final_country_page(): void
    {
        $city = ['country' => 'DE', 'is_active' => true];
        CloudLocation::query()->forceCreate($city + ['code' => 'de-falkenstein', 'city' => 'Falkenstein', 'sort' => 1]);

        foreach (['fa' => '', 'en' => '/en'] as $locale => $prefix) {
            app()->setLocale($locale);
            $html = view('partials.cloud-locations-links')->render();
            $this->assertSame(1, preg_match('~<a class="loc" href="([^"]+)"~', $html, $match));
            $this->assertStringEndsWith($prefix.'/vps/germany', $match[1]);
            $this->get($prefix.'/cloud/de-falkenstein')->assertRedirect($match[1]);
        }
    }
}
