<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\ReportController;
use App\Http\Controllers\ToolController;
use App\Models\AuditReport;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Use real shared GET views, with a synthetic report and no site audit or mail. */
class AuditLocaleRenderTest extends TestCase
{
    use RefreshDatabase;

    private const DIRECTIONS = [
        'fa' => 'rtl', 'en' => 'ltr', 'tr' => 'ltr', 'ru' => 'ltr',
        'az' => 'ltr', 'fr' => 'ltr', 'ar' => 'rtl',
    ];

    private const REVIEW = ['ru', 'az', 'fr', 'ar'];

    private const FIXTURE_PREFIX = '/__test-audit-render';

    /** Fail before a migration if this is not an isolated fixture database. */
    protected function beforeRefreshingDatabase(): void
    {
        self::assertTrue($this->app->environment('testing'));
        self::assertSame('sqlite', config('database.default'));
        self::assertSame('sqlite', config('database.connections.sqlite.driver'));
        self::assertSame(':memory:', config('database.connections.sqlite.database'));
        self::assertEmpty(config('database.connections.sqlite.url'));
        self::assertSame('array', config('cache.default'));
        self::assertSame('array', config('session.driver'));
        self::assertSame('array', config('mail.default'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();

        // Review-only routes: these verify copy through the shared production
        // controller/view, not availability or activation of localized URLs.
        foreach (self::REVIEW as $locale) {
            Route::prefix(self::FIXTURE_PREFIX.'/'.$locale)
                ->name('audit-render-fixture.'.$locale.'.')
                ->middleware(['web', 'locale:'.$locale])
                ->group(function (): void {
                    Route::get('/tools/{slug}', [ToolController::class, 'show'])->name('tools');
                    Route::get('/report/{token}', [ReportController::class, 'show'])->name('report');
                });
        }
    }

    public function test_tool_and_report_render_the_same_complete_native_metadata(): void
    {
        $this->withoutExceptionHandling();
        $categories = config('tools.categories');
        $audience = config('tools.audience');
        $checks = config('tools.checks');
        $fixes = require resource_path('content/audit-fixes.php');
        self::assertCount(7, $categories);
        self::assertNotEmpty($checks);
        self::assertNotEmpty($fixes);
        $fixture = [
            'ok' => true, 'url' => 'https://example.test', 'host' => 'example.test',
            'overall' => 62, 'grade' => 'C', 'scores' => ['seo' => 60],
            'weights' => ['seo' => 1], 'meta' => ['title' => 'Example'],
            'checks' => ['seo' => [['key' => 'title', 'status' => 'fail']]],
            'plan' => [], 'counts' => ['fail' => 1, 'warn' => 0, 'pass' => 0], 'vitals' => null,
        ];

        foreach (self::DIRECTIONS as $locale => $dir) {
            // Read native entries directly, rather than deriving the expected
            // data using lc(), __(), or AuditViewData's fallback behaviour.
            $expected = ['cats' => [], 'checks' => [], 'fixes' => []];
            foreach ($categories as $key => $category) {
                self::assertArrayHasKey($locale, $category, $locale.'/'.$key);
                self::assertArrayHasKey($locale, $audience[$key], $locale.'/'.$key.'/audience');
                $expected['cats'][$key] = [
                    'icon' => $category['icon'], 't' => $category[$locale], 'who' => $audience[$key][$locale],
                ];
            }
            foreach ($checks as $key => $row) {
                self::assertArrayHasKey($locale, $row, $locale.'/'.$key);
                $expected['checks'][$key] = $row[$locale];
            }
            foreach ($fixes as $key => $row) {
                self::assertArrayHasKey($locale, $row, $locale.'/'.$key.'/fix');
                $expected['fixes'][$key] = array_filter($row[$locale], fn ($value) => $value !== null && $value !== '');
            }

            $prefix = in_array($locale, self::REVIEW, true)
                ? self::FIXTURE_PREFIX.'/'.$locale
                : ($locale === 'fa' ? '' : '/'.$locale);
            $tool = $this->get($prefix.'/tools/seo')->assertOk()->assertViewIs('pages.tool');
            $toolHtml = $tool->getContent();
            $toolDom = $this->assertSharedView($toolHtml, $locale, $dir, 'tool');
            self::assertSame(1.0, $toolDom->evaluate('count(//form[@id="seo-form"])'), $locale.'/existing form');
            $visible = $toolDom->query('//section[@aria-labelledby="ti-categories"]/ul/li');
            self::assertCount(count($categories), $visible, $locale.'/all visible dimensions');
            foreach (array_values($expected['cats']) as $index => $category) {
                self::assertSame($category['t'], $toolDom->evaluate('normalize-space(b)', $visible->item($index)), $locale.'/title');
                self::assertSame($category['who'], $toolDom->evaluate('normalize-space(small)', $visible->item($index)), $locale.'/audience');
            }
            $toolMeta = $this->seoMeta($toolHtml);
            foreach ($expected as $group => $map) {
                self::assertSame($map, $toolMeta[$group], $locale.'/tool/'.$group);
            }

            $report = AuditReport::fromAudit($fixture, 'tool', null, $locale);
            self::assertNotNull($report);
            $page = $this->get($prefix.'/report/'.$report->token)->assertOk()->assertViewIs('pages.report');
            $reportHtml = $page->getContent();
            $reportDom = $this->assertSharedView($reportHtml, $locale, $dir, 'report');
            self::assertSame(0.0, $reportDom->evaluate('count(//form[@id="seo-form"])'), $locale.'/report mode');
            self::assertStringContainsString('example.test', $reportDom->evaluate('normalize-space(//h1)'));
            self::assertStringContainsString('window.AUDIT_DATA', $reportHtml);
            $reportMeta = $this->seoMeta($reportHtml);
            foreach ($expected as $group => $map) {
                self::assertSame($map, $reportMeta[$group], $locale.'/report/'.$group);
                self::assertSame($toolMeta[$group], $reportMeta[$group], $locale.'/shared/'.$group);
            }
            // Existing privacy headers are unchanged. No token from a real
            // report, consultation submission or mail delivery is needed.
            $page->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            $page->assertHeader('Referrer-Policy', 'no-referrer');
            self::assertStringContainsString('private', $page->headers->get('Cache-Control'));
            self::assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        }

        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    private function assertSharedView(string $html, string $locale, string $dir, string $mode): DOMXPath
    {
        $dom = new DOMDocument();
        self::assertTrue($dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $xpath = new DOMXPath($dom);
        self::assertSame($locale, $xpath->evaluate('string(/html/@lang)'), $locale.'/'.$mode.'/lang');
        self::assertSame($dir, $xpath->evaluate('string(/html/@dir)'), $locale.'/'.$mode.'/dir');
        self::assertSame(1.0, $xpath->evaluate('count(//*[@id="seo-results"])'), $locale.'/'.$mode.'/shared results');
        self::assertSame(1.0, $xpath->evaluate('count(//*[@id="audit-cats"])'), $locale.'/'.$mode.'/shared categories');
        self::assertSame(1.0, $xpath->evaluate('count(//*[@id="audit-detail"])'), $locale.'/'.$mode.'/shared details');
        self::assertStringContainsString('assets/js/tools.js', $html);
        self::assertDoesNotMatchRegularExpression('/\bui\.(?:tl|au|rp)_[a-z0-9_]+\b/', $html, $locale.'/'.$mode.'/raw key');

        return $xpath;
    }

    private function seoMeta(string $html): array
    {
        self::assertSame(1, preg_match('~<script>\s*window\.SEO_META\s*=\s*(\{[^\r\n]*\});\s*(?:window\.AUDIT_DATA\s*=|</script>)~', $html, $match));

        return json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
    }
}
