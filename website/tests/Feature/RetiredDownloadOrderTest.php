<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RetiredDownloadOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_retired_public_download_links_keep_the_market_and_drop_old_parameters(): void
    {
        Http::preventStrayRequests();
        foreach (['', '/en', '/tr'] as $prefix) {
            foreach (range(1, 5) as $number) {
                $this->get("https://servernet.cloud{$prefix}/order/download-{$number}?cycle=annual")
                    ->assertStatus(301)
                    ->assertRedirect("https://servernet.cloud{$prefix}/hosting/download");
            }
            $this->get("https://servernet.cloud{$prefix}/order/download-9999")->assertNotFound();
        }
        Http::assertNothingSent();
    }
}
