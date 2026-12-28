<?php

namespace Tests\Feature;

use Tests\TestCase;

class HostingSearchTitlesTest extends TestCase
{
    private const LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const PAGES = ['wordpress', 'woocommerce', 'download', 'email', 'backup',
        'reseller-wordpress', 'reseller-linux', 'reseller-directadmin', 'reseller-windows'];

    public function test_every_language_has_a_distinct_search_title_and_a_full_description(): void
    {
        foreach (self::LOCALES as $locale) {
            $copy = require lang_path($locale.'/hosting-titles.php');
            $this->assertSame(self::PAGES, array_keys($copy), $locale);
            $this->assertCount(count(self::PAGES), array_unique(array_column($copy, 'title')), $locale);
            foreach ($copy as $slug => $seo) {
                $this->assertLessThanOrEqual(55, mb_strlen($seo['title']), "$locale/$slug");
                $this->assertGreaterThan(105, mb_strlen($seo['description']), "$locale/$slug");
                $this->assertLessThanOrEqual(168, mb_strlen($seo['description']), "$locale/$slug");
            }
        }
    }

    public function test_the_pages_use_the_copy_without_changing_the_visible_heading(): void
    {
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            foreach (self::PAGES as $slug) {
                $seo = trans('hosting-titles.'.$slug, [], $locale);
                $this->get($prefix.'/hosting/'.$slug)->assertOk()
                    ->assertSee('<title>'.e($seo['title']), false)
                    ->assertSee('name="description" content="'.e($seo['description']).'"', false)
                    ->assertSee(config("hosting.products.$slug.$locale.hero_t"));
            }
        }
    }

    public function test_copy_written_in_config_wins(): void
    {
        config(['hosting.products.backup.en.seo_t' => 'Configured backup title']);
        $this->get('/en/hosting/backup')->assertOk()->assertSee('<title>Configured backup title', false);
    }

    /** The capacity and account ranges in the copy must follow the plans on sale. */
    public function test_ranges_match_the_plans(): void
    {
        foreach (['wordpress' => ['5 GB', '200 GB'], 'woocommerce' => ['10 GB', '250 GB'], 'download' => ['25 GB', '1 TB'],
            'email' => ['10 GB', '100 GB'], 'backup' => ['100 GB', '10 TB']] as $slug => [$first, $last]) {
            $plans = config("hosting.products.$slug.plans");
            $this->assertStringStartsWith($first, $plans[0]['specs'][0], $slug);
            $this->assertStringStartsWith($last, end($plans)['specs'][0], $slug);
        }
        foreach (['reseller-wordpress' => [25, 250], 'reseller-linux' => [25, 250],
            'reseller-directadmin' => [10, 100], 'reseller-windows' => [25, 250]] as $slug => [$first, $last]) {
            $plans = config("hosting.products.$slug.plans");
            $this->assertStringStartsWith($first.' ', $plans[0]['specs'][1]['en'], $slug);
            $this->assertStringStartsWith($last.' ', end($plans)['specs'][1]['en'], $slug);
        }
    }
}
