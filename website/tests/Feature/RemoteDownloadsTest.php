<?php

namespace Tests\Feature;

use App\Services\RemoteRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemoteDownloadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seven_languages_offer_local_versioned_files_before_the_guide(): void
    {
        cache()->put('remote_release', ['version' => '0', 'files' => [], 'ok' => false], 60);
        $release = new RemoteRelease;
        $this->assertSame(RemoteRelease::PLATFORMS, array_keys($release->downloads()));
        foreach (['','/en','/tr','/ru','/fr','/ar','/az'] as $prefix) {
            if (in_array($prefix, ['', '/en', '/tr'], true)) {
                $html = $this->get($prefix.'/solutions/remote')->assertOk()->getContent();
            } else {
                $locale = substr($prefix, 1);
                app()->setLocale($locale);
                request()->attributes->set(\App\Support\LocalizedPublicDetails::class.'.locale', $locale);
                $html = app(\App\Http\Controllers\SolutionController::class)->show('remote')->render();
            }
            $this->assertStringNotContainsString('remote.servernet.cloud', $html);
            $this->assertSame(4, substr_count($html, ' download="servernet-remote-'));
            $this->assertSame(2, substr_count($html, 'class="rm-view '));
            $this->assertStringContainsString('SoftwareApplication', $html);
            $this->assertStringContainsString('id="rm-ipa"', $html);
            $this->assertStringContainsString('id="sx-guide"', $html);
            foreach ($release->downloads() as $platform => $file) {
                $this->assertStringContainsString('href="'.$file['url'].'"', $html);
                $this->assertStringContainsString($file['sha256'], $html);
                $this->assertStringContainsString(RemoteRelease::VERSION, $file['file']);
                $this->assertLessThan(strpos($html, 'id="sx-guide"'), strpos($html, 'data-os="'.$platform.'"'));
            }
        }
    }

    public function test_the_menu_links_to_the_page_without_offering_a_download(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('/solutions/remote', $html);
        $this->assertStringNotContainsString('servernet-remote-1.4.9-windows-x64.zip', $html);
    }
}
