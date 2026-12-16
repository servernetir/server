<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostTranslation;
use App\Services\Cloud\ManagedCommunityCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CommunityLandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    public function test_shared_dictionary_structure_has_no_missing_invalid_or_type_drift(): void
    {
        $catalogues = [];
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            foreach (glob(lang_path($locale.'/*.php')) as $file) {
                $catalogues[$locale][basename($file, '.php')] = (static fn ($path) => require $path)($file);
            }
        }
        $sharedGroups = array_intersect_key($catalogues['fa'], $catalogues['en'], $catalogues['tr']);
        $reference = [];
        foreach (['fa', 'en', 'tr'] as $locale) {
            $reference += \Illuminate\Support\Arr::dot(array_intersect_key($catalogues[$locale], $sharedGroups));
        }
        foreach ($catalogues as $locale => $groups) {
            $flat = \Illuminate\Support\Arr::dot($groups);
            $missing = array_diff_key($reference, $flat);
            $extra = array_diff_key($flat, $reference);
            $sharedExtras = array_diff_key(\Illuminate\Support\Arr::dot(array_intersect_key($groups, $sharedGroups)), $reference);
            self::assertSame([], array_keys($sharedExtras), "$locale unexpected keys in shared groups");
            $invalid = array_filter(array_intersect_key($flat, $reference),
                static fn ($value, $key) => is_string($reference[$key]) && trim($reference[$key]) !== ''
                    && (! is_string($value) || trim($value) === ''), ARRAY_FILTER_USE_BOTH);
            $types = array_filter(array_intersect_key($flat, $reference),
                static fn ($value, $key) => gettype($value) !== gettype($reference[$key]), ARRAY_FILTER_USE_BOTH);
            fwrite(STDERR, sprintf(
                "community-census %s groups=%d reference=%d missing=%d extra=%d invalid=%d types=%d\n",
                $locale, count($sharedGroups), count($reference), count($missing), count($extra), count($invalid), count($types)
            ));
            self::assertSame([], array_keys($missing), "$locale missing");
            self::assertSame([], array_keys($invalid), "$locale invalid");
            self::assertSame([], array_keys($types), "$locale types");
        }
    }

    public function test_download_copy_is_native_complete_and_preserves_every_official_url(): void
    {
        $template = file_get_contents(resource_path('views/pages/community.blade.php'));
        preg_match_all("/__\\('community_download\\.([a-z0-9_]+)'\\)/", $template, $matches);
        $keys = array_values(array_unique($matches[1]));
        self::assertCount(23, $keys);
        $english = require lang_path('en/community_download.php');
        $technical = ['windows_arm64', 'android_title', 'linux_flatpak'];

        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            $copy = require lang_path($locale.'/community_download.php');
            self::assertEqualsCanonicalizing($keys, array_keys($copy));
            foreach ($copy as $key => $value) {
                self::assertIsString($value);
                self::assertNotSame('', trim($value));
                self::assertSame(strip_tags($value), $value);
                self::assertSame($value, app('translator')->get('community_download.'.$key, [], $locale, false));
                if ($locale !== 'en' && ! in_array($key, $technical, true)) {
                    self::assertNotSame($english[$key], $value, "$locale $key");
                }
            }
        }

        $response = $this->get('/cloud/community')->assertOk()
            ->assertSee('دانلود برنامهٔ رسمی Fluxer')
            ->assertSee('اعلان‌های Push موبایل')
            ->assertDontSee('community_download.');
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xp = new \DOMXPath($dom);
        $hrefs = [];
        foreach ($xp->query('//*[@id="community-downloads"]//a') as $link) {
            $hrefs[] = $link->getAttribute('href');
        }
        self::assertSame([
            'https://api.fluxer.app/dl/desktop/stable/win32/x64/latest/setup',
            'https://api.fluxer.app/dl/desktop/stable/win32/arm64/latest/setup',
            'https://play.google.com/store/apps/details?id=com.fluxer',
            'https://github.com/fluxerapp/flutter_client/releases',
            'https://web.fluxer.app/',
            'https://fluxer.com/download',
            'https://pkgs.fluxer.com/desktop/stable/win32/x64/latest/portable',
            'https://pkgs.fluxer.com/desktop/stable/win32/arm64/latest/portable',
            'https://fluxer.com/download/android',
            'https://apps.apple.com/app/id6761338365',
            'https://pkgs.fluxer.com/desktop/stable/darwin/arm64/latest/dmg',
            'https://flathub.org/apps/app.fluxer.Fluxer',
        ], $hrefs);
    }

    public function test_intro_and_gallery_text_is_complete_in_every_language_before_expanding_routes(): void
    {
        $template = file_get_contents(resource_path('views/pages/community.blade.php'));
        preg_match_all("/__\\('community_intro\\.([a-z_]+)'\\)/", $template, $matches);
        $keys = array_values(array_unique($matches[1]));
        self::assertCount(31, $keys);
        $english = require lang_path('en/community_intro.php');
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            $copy = require lang_path($locale.'/community_intro.php');
            self::assertEqualsCanonicalizing($keys, array_keys($copy));
            foreach ($copy as $key => $value) {
                self::assertNotSame('', trim($value));
                self::assertSame(strip_tags($value), $value);
                self::assertSame($value, app('translator')->get('community_intro.'.$key, [], $locale, false));
                if ($locale !== 'en') {
                    self::assertNotSame($english[$key], $value, "$locale $key");
                }
            }
        }
        $this->get('/cloud/community')->assertOk()->assertSee('تنظیمات کانال‌های انجمن')
            ->assertSee('تصویر بعدی')->assertDontSee('community_intro.');
    }

    public function test_remaining_page_copy_is_native_complete_and_template_has_no_persian_literals(): void
    {
        $template = file_get_contents(resource_path('views/pages/community.blade.php'));
        $template .= file_get_contents(resource_path('views/pages/community-plan.blade.php'));
        preg_match_all("/__\\('community_page\\.([a-z0-9_]+)'/", $template, $matches);
        $keys = array_values(array_unique($matches[1]));
        self::assertCount(85, $keys);
        self::assertDoesNotMatchRegularExpression('/[\\x{0600}-\\x{06FF}]/u', $template);

        $english = require lang_path('en/community_page.php');
        $sharedTechnical = [
            'schema_provider', 'gallery_number_1', 'gallery_number_2', 'gallery_number_3',
            'location_iran', 'ram_label', 'bot_after', 'step_1_number', 'step_2_number', 'step_3_number',
        ];
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            $copy = require lang_path($locale.'/community_page.php');
            self::assertEqualsCanonicalizing($keys, array_keys($copy));
            foreach ($copy as $key => $value) {
                self::assertIsString($value);
                self::assertNotSame('', trim($value));
                self::assertSame(strip_tags($value), $value);
                self::assertSame($value, app('translator')->get('community_page.'.$key, [], $locale, false));
                preg_match_all('/:[a-z_]+/', $english[$key], $expectedPlaceholders);
                preg_match_all('/:[a-z_]+/', $value, $actualPlaceholders);
                sort($expectedPlaceholders[0]);
                sort($actualPlaceholders[0]);
                self::assertSame($expectedPlaceholders[0], $actualPlaceholders[0], "$locale $key placeholders");
                if ($locale !== 'en' && ! in_array($key, $sharedTechnical, true)) {
                    self::assertNotSame($english[$key], $value, "$locale $key");
                }
            }
        }

        $response = $this->get('/cloud/community')->assertOk()
            ->assertSee('پلن‌های دیسکورد ایرانی با میزبانی ایران')
            ->assertSee('یک سرور برای جمع خودتان')
            ->assertSee('دیسکورد ایرانی برای تیم، بازی و انجمن')
            ->assertSee('سؤالات متداول')
            ->assertSee('جای گفت‌وگوی گروهتان را بسازید')
            ->assertDontSee('community_page.');
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xp = new \DOMXPath($dom);
        self::assertSame(3, $xp->query('//*[@id="community-delivery"]//article')->length);
        self::assertSame(3, $xp->query('//*[@id="community-delivery"]//ol/li')->length);
        self::assertSame(6, $xp->query('//section[@aria-labelledby="community-faq"]//details')->length);
        self::assertSame('/vps/discord', parse_url($xp->evaluate('string((//*[@id="community-seo-guide"]//a)[1]/@href)'), PHP_URL_PATH));
        self::assertSame('/blog/iranian-discord-servers', parse_url($xp->evaluate('string((//*[@id="community-seo-guide"]//a)[2]/@href)'), PHP_URL_PATH));
    }

    public function test_shared_plan_card_renders_model_labels_and_tiers_without_translating_plan_identifiers(): void
    {
        $units = [
            'fa' => ['گیگابایت', 'مگابایت'], 'en' => ['GB', 'MB'], 'tr' => ['gigabayt', 'megabayt'],
            'ru' => ['ГБ', 'МБ'], 'az' => ['giqabayt', 'meqabayt'], 'fr' => ['Go', 'Mo'],
            'ar' => ['غيغابايت', 'ميغابايت'],
        ];
        foreach ($units as $locale => [$gb, $mb]) {
            app()->setLocale($locale);
            $copy = require lang_path($locale.'/community_page.php');
            foreach ([2 => 'start', 4 => 'group', 8 => 'forum'] as $size => $tier) {
                $model = new \App\Models\CloudPlan;
                $model->provider = 'proxmox';
                $model->ram_mb = $size * 1024;
                $model->disk_gb = 40;
                $model->disk_type = 'ssd';
                $plan = ['name' => 'CV-'.$size, 'ram' => $model->ramLabel(), 'disk' => $model->diskLabel(),
                    'cpu' => $size, 'monthly' => 120000];
                $href = '/fixture?plan=cv-'.$size;
                $html = view('pages.community-plan', ['plan' => $plan, 'index' => 0,
                    'single' => $size === 2, 'planHref' => $href])->render();
                $title = $copy['tier_'.$tier];
                foreach ([$title, $copy['tier_'.$tier.'_desc'], $copy['location_iran'], $plan['name'],
                    fa_num($size).' '.$gb, fa_num(40).' '.$gb.' SSD', cloud_price(120000), $copy['term'],
                    str_replace(':count', fa_num($size), $copy['cpu_value']),
                    str_replace(':title', $title, $copy['choose_plan'])] as $expected) {
                    self::assertStringContainsString(e($expected), $html, "$locale $tier");
                }
                self::assertStringContainsString('href="'.$href.'"', $html);
                self::assertSame($size === 2, str_contains($html, 'community-plan-banner'));
                self::assertSame($size === 4, str_contains($html, 'community-plan-balanced'));
                self::assertSame($size === 2 ? 3 : 0, substr_count($html, '<img '));
                self::assertDoesNotMatchRegularExpression('/community_page\.|:title|:count|:size/', $html);
            }

            $render = static fn (string $ram, string $disk) => view('pages.community-plan', [
                'index' => 1, 'single' => false, 'planHref' => '/fixture',
                'plan' => ['name' => '<i>test</i>', 'ram' => $ram, 'disk' => $disk, 'cpu' => 2, 'monthly' => 0],
            ])->render();
            $html = $render('2.5 GB', '40 GB NVME');
            self::assertStringContainsString(fa_num('2.5').' '.$gb, $html);
            self::assertStringContainsString(fa_num(40).' '.$gb.' NVME', $html);
            self::assertStringContainsString(e($copy['not_monthly']), $html);
            self::assertStringContainsString('&lt;i&gt;test&lt;/i&gt;', $html);
            $html = $render('512 MB', '40 GB <unsafe>');
            self::assertStringContainsString(fa_num(512).' '.$mb, $html);
            self::assertStringContainsString('40 GB &lt;unsafe&gt;', $html);
        }
    }

    public function test_storefront_language_menu_and_index_are_complete_in_all_seven_locales(): void
    {
        $paths = ['fa' => '/cloud/community', 'en' => '/en/cloud/community', 'tr' => '/tr/cloud/community',
            'ru' => '/ru/cloud/community', 'az' => '/az/cloud/community',
            'fr' => '/fr/cloud/community', 'ar' => '/ar/cloud/community'];
        $directions = ['fa' => 'rtl', 'en' => 'ltr', 'tr' => 'ltr', 'ru' => 'ltr',
            'az' => 'ltr', 'fr' => 'ltr', 'ar' => 'rtl'];

        foreach ($paths as $locale => $path) {
            $page = $this->get($path)->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$directions[$locale].'">', false)
                ->assertDontSee('community_page.')->assertDontSee('community_intro.')
                ->assertDontSee('community_download.')
                ->assertDontSee('console.servernet.cloud/account/community/order', false);
            $dom = new \DOMDocument();
            @$dom->loadHTML('<?xml encoding="UTF-8">'.$page->getContent());
            $xp = new \DOMXPath($dom);
            self::assertSame(1, $xp->query('//h1')->length, $locale);
            self::assertSame(8, $xp->query('//link[@hreflang]')->length, $locale);
            self::assertSame(['ar', 'az', 'en', 'fa', 'fr', 'ru', 'tr', 'x-default'],
                collect($xp->query('//link[@hreflang]'))->map(fn ($node) => $node->getAttribute('hreflang'))->sort()->values()->all(), $locale);
            self::assertSame($path, parse_url($xp->evaluate('string(//link[@rel="canonical"]/@href)'), PHP_URL_PATH), $locale);
            self::assertSame(1, $xp->query('//div[@data-pane="cloud"]//a[contains(@href,"/cloud/community")]')->length, $locale);
        }

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        foreach ($paths as $path) {
            $sitemap->assertSee($path.'</loc>', false);
        }
    }

    public function test_available_catalog_links_every_locale_to_the_existing_persian_checkout_without_payment_on_get(): void
    {
        config(['community.sales_enabled' => true]);
        $catalog = $this->mock(ManagedCommunityCatalog::class);
        $catalog->shouldReceive('cards')->times(7)->andReturn([[
            'name' => 'CV-fixture', 'slug' => 'cv-fixture', 'location' => 'ir-tehran',
            'cpu' => 2, 'ram' => '4 GB', 'disk' => '40 GB',
            'monthly' => 120000, 'hourly' => 200,
        ]]);
        foreach (['/cloud/community', '/en/cloud/community', '/tr/cloud/community', '/ru/cloud/community',
            '/az/cloud/community', '/fr/cloud/community', '/ar/cloud/community'] as $path) {
            $this->get($path)->assertOk()->assertSee('CV-fixture')
                ->assertSee('https://console.servernet.cloud/account/community/order?plan=cv-fixture', false)
                ->assertSee(cloud_price(120000))->assertDontSee('community-plan-hourly')
                ->assertDontSee('/en/account/community/order', false)
                ->assertDontSee('/tr/account/community/order', false)
                ->assertDontSee('/ru/account/community/order', false)
                ->assertDontSee('/az/account/community/order', false)
                ->assertDontSee('/fr/account/community/order', false)
                ->assertDontSee('/ar/account/community/order', false)
                ->assertSee('community-plan-banner');
        }
        $this->get('/account/community/order')->assertRedirect();
        foreach (['en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            $this->get('/'.$locale.'/account/community/order')->assertNotFound();
        }
    }

    public function test_existing_discord_guide_links_to_the_storefront_in_every_locale(): void
    {
        $slug = 'iranian-discord-servers';
        $post = Post::create(['slug' => $slug, 'type' => 'blog', 'category' => 'hosting',
            'status' => 'published', 'published_at' => now()->subDay()]);
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            PostTranslation::create(['post_id' => $post->id, 'locale' => $locale,
                'title' => 'Community '.$locale, 'content' => '<p>Guide '.$locale.'</p>', 'excerpt' => 'Guide '.$locale]);
        }
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr', 'ru' => '/ru', 'az' => '/az',
            'fr' => '/fr', 'ar' => '/ar'] as $locale => $prefix) {
            $this->get($prefix.'/blog/'.$slug)->assertOk()
                ->assertSee($prefix.'/cloud/community"', false);
        }
    }

}
