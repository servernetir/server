<?php

namespace Tests\Feature;

use App\Services\InternalLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

class InternalLinkCommercialTargetsTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    public function test_python_fit_links_only_use_complete_shared_destinations(): void
    {
        Http::preventStrayRequests();
        $locales = ['ru', 'az', 'fr', 'ar'];
        config([
            'international-market.enabled_locales' => implode(',', $locales),
            'international-market.shared_home_locales' => $locales,
            'international-market.shared_gpu_locales' => ['ru', 'fr'],
            'international-market.shared_hourly_locales' => ['az', 'fr'],
        ]);

        $labels = [
            'ru' => 'на английском',
            'az' => 'ingilis dilində',
            'fr' => 'en anglais',
            'ar' => 'بالإنجليزية',
        ];

        foreach ($labels as $locale => $label) {
            app()->setLocale($locale);
            $html = view('partials.seo-python-fit')->render();
            $this->assertSame(1, preg_match('~<section[^>]+id="python-fit"[^>]*>.*?</section>~s', $html, $match));
            $section = $match[0];

            foreach ([
                'gpu' => ['/gpu', ['ru', 'fr']],
                'vps.hourly' => ['/vps/hourly', ['az', 'fr']],
                'domain.search' => ['/domains', []],
            ] as $routeName => [$path, $sharedLocales]) {
                $shared = in_array($locale, $sharedLocales, true);
                $url = $shared ? 'https://servernet.cloud/'.$locale.$path : route('en.'.$routeName);
                $anchor = '~<a href="'.preg_quote(e($url), '~').'"([^>]*)>(.*?)</a>~s';
                $this->assertSame(1, preg_match($anchor, $section, $link), $locale.' '.$routeName);
                if ($shared) {
                    $this->assertStringNotContainsString('data-handoff-lang', $link[1]);
                    $this->assertStringNotContainsString($label, $link[2]);
                } else {
                    $this->assertStringContainsString('data-handoff-lang="en"', $link[1]);
                    $this->assertStringContainsString(e($label), $link[2]);
                }
            }
            $this->assertStringContainsString('href="#pricing"', $section);
        }
    }

    public function test_cloud_article_inventory_can_link_directly_to_hourly_and_gpu_pages_in_all_languages(): void
    {
        Http::preventStrayRequests();
        $this->seedCatalogPricing();
        $links = app(InternalLinks::class);
        $rows = collect($links->inventory('cloud'))->keyBy('url');

        foreach (['/vps/hourly', '/gpu'] as $path) {
            $this->assertTrue($rows->has($path));
            $html = '<a href="'.$path.'">'.$rows[$path]['anchor'].'</a>';
            foreach (['fa', 'en', 'tr'] as $locale) {
                $target = ($locale === 'fa' ? '' : '/'.$locale).$path;
                $localized = $links->localize($html, $locale);
                $this->assertStringContainsString('href="'.$target.'"', $localized);
                $this->assertSame($localized, $links->sanitize($localized));
                $this->get($target)->assertOk();
            }
        }
    }
}
