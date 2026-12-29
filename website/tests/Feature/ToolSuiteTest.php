<?php

namespace Tests\Feature;

use App\Http\Controllers\LookupController;
use App\Http\Controllers\SolutionController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\WebToolsController;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ToolSuiteTest extends TestCase
{
    private const PAGES = [
        'dns', 'network', 'email', 'blacklist', 'global-ping', 'speedtest', 'ip', 'domain-ideas',
        'global-http', 'pagespeed', 'meet', 'app-builder', 'remote', 'bpmn-designer', 'solutions', 'webtools',
    ];

    public function test_visible_guidance_and_accessible_controls_in_all_locales(): void
    {
        Http::preventStrayRequests();
        cache()->put('remote_release', ['version' => null, 'files' => [], 'ok' => false], 300);
        $tips = [];
        foreach (['fa', 'en', 'tr', 'az', 'ru', 'ar', 'fr'] as $locale) {
            app()->setLocale($locale);
            if (in_array($locale, ['az', 'ru', 'ar', 'fr'], true)) {
                request()->attributes->set(\App\Support\LocalizedPublicDetails::class.'.locale', $locale);
            }
            $sx = require resource_path('content/tool-suite.php');
            $this->assertCount(16, $sx['tips']);
            foreach (self::PAGES as $key) {
                $page = match ($key) {
                    'webtools' => app(WebToolsController::class)->index(),
                    'solutions' => app(SolutionController::class)->index(),
                    'remote', 'bpmn-designer' => app(SolutionController::class)->show($key),
                    'dns', 'network' => app(LookupController::class)->hub($key, request()),
                    'email', 'blacklist', 'global-ping', 'global-http', 'pagespeed' => app(LookupController::class)->show($key, request()),
                    default => app(ToolController::class)->show($key, request()),
                };
                $html = $page->render();
                $id = $locale.'-'.$key;
                $tips[$key][] = $sx['tips'][$key];
                $this->assertSame(1, substr_count($html, '<h1'), $id);
                $this->assertSame(1, substr_count($html, 'data-snx="'.$key.'"'), $id);
                $this->assertTrue(str_contains($html, e($sx['tips'][$key])), $id);
                $this->assertTrue(str_contains($html, 'aria-label="'.e($sx['motion']).'"'), $id);
                $this->assertSame(1, substr_count($html, 'assets/js/tool-suite.js'), $id);
                $this->assertSame(1, substr_count($html, 'assets/css/tool-suite.css'), $id);
                $this->assertFalse(str_contains($html, '>ui.tl_'), $id);
                if ($key === 'app-builder') {
                    $this->assertFalse(str_contains($html, '"price":"0","priceCurrency":"IRR"'), $id);
                }
                if ($out = getenv('TOOLS_RENDER_DIR')) {
                    file_put_contents($out.'/'.$id.'.html', $html);
                }
            }
        }
        foreach ($tips as $key => $translations) {
            $this->assertCount(7, array_unique($translations), $key);
        }
    }

    public function test_shared_templates_leave_other_tools_alone(): void
    {
        foreach (['whois', 'seo'] as $key) {
            $html = app(ToolController::class)->show($key, request())->render();
            $this->assertFalse(str_contains($html, 'data-snx='));
            $this->assertTrue(str_contains($html, 'data-insight="'.$key.'"'));
        }
    }
}
