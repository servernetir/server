<?php

namespace Tests\Feature;

use App\Support\SalesGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class SalesGuideTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    private const LOCALES = ['fa','en','tr','ru','az','fr','ar'];

    public function test_named_sales_routes_and_translations_are_complete_and_scoped(): void
    {
        $routes = preg_split('/\s+/', trim(<<<'PAGES'
/cloud /cloud/ai-infrastructure /cloud/block-storage /cloud/bmaas /cloud/cdn
/cloud/community /cloud/ddos-protection /cloud/iaas /cloud/kubernetes /cloud/n8n
/cloud/object-storage /cloud/storage-box /dedicated/auction /dedicated/budget /dedicated/canada
/dedicated/cloud /dedicated/custom /dedicated/ecommerce /dedicated/finland /dedicated/france
/dedicated/germany /dedicated/hetzner /dedicated/iran /dedicated/iran-infrastructure /dedicated/managed
/dedicated/ovh /dedicated/usa /domain/backorder /domain/ir /domain/persian
/domain/popular-tlds /domain/premium /domain/reseller /domains /domains/transfer
/gpu /hosting/backup /hosting/download /hosting/email /hosting/linux
/hosting/python /hosting/reseller-directadmin /hosting/reseller-linux /hosting/reseller-windows /hosting/reseller-wordpress
/hosting/windows /hosting/woocommerce /hosting/wordpress /services/devops /services/licenses
/services/licenses/backuply /services/licenses/cloudlinux /services/licenses/cpanel /services/licenses/cpanel-dedicated /services/licenses/cpanel-dedicated-bundle
/services/licenses/cpanel-vps-bundle /services/licenses/cpanel-vps-lite /services/licenses/cpguard /services/licenses/directadmin /services/licenses/directadmin-bundle
/services/licenses/directadmin-reseller /services/licenses/imunify360 /services/licenses/jetbackup /services/licenses/kernelcare /services/licenses/litespeed
/services/licenses/litespeed-4-core /services/licenses/litespeed-8-core /services/licenses/litespeed-x-core /services/licenses/osm /services/licenses/plesk-linux-dedicated
/services/licenses/plesk-linux-dedicated-bundle /services/licenses/plesk-linux-vps /services/licenses/plesk-linux-vps-bundle /services/licenses/sitepad /services/licenses/softaculous
/services/licenses/virtfusion /services/licenses/virtualizor /services/licenses/webuzo /services/licenses/webuzo-bundle /services/licenses/whm-reseller
/services/licenses/whmcs /services/licenses/whmsonic /services/licenses/wp-squared /services/more /services/premium-support
/services/security /services/site-builder /services/ssl /services/wordpress-care /solutions
/solutions/ai-agents /solutions/bpmn-designer /solutions/bpmn-erp /solutions/cloud-phone /solutions/infrastructure
/solutions/managed /solutions/remote /solutions/seo-services /solutions/web-design /vps/cloud
/vps/discord /vps/international /vps/linux /vps/trading /vps/turkiye
/vps/windows
/ai /ai/studio /transactional-email
PAGES));
        $original = require lang_path('en/sales-guide.php');
        foreach (self::LOCALES as $lang) {
            $copy = require lang_path($lang.'/sales-guide.php');
            self::assertSame(array_keys($original), array_keys($copy));
            foreach (['selected','fits'] as $label) self::assertStringContainsString(':n', $copy[$label]);
            $prefix = $lang === 'fa' ? '' : '/'.$lang;
            $extra = $lang === 'fa' ? [] : ['/vps/crypto','/vps/no-kyc'];
            foreach ([...$routes,...$extra] as $path) {
                $page = SalesGuide::page($prefix.$path, $lang);
                self::assertNotNull($page, $prefix.$path);
                self::assertCount(3, $page['links']);
                foreach ($page['links'] as $key => $link) {
                    self::assertCount(2, $copy[$key]);
                    self::assertNotEmpty(trim($copy[$key][1]));
                    self::assertTrue(str_starts_with($link, $prefix.'/') || str_starts_with($link, '#'), $lang.' '.$link);
                }
            }
            foreach (['/account/order','/admin','/vps/germany','/vps/hourly','/vps/iran','/services/licenses/checkout','/checkout','/services/licenses/unknown','/tools','/login'] as $path) {
                self::assertNull(SalesGuide::page($prefix.$path, $lang));
            }
        }
        self::assertNull(SalesGuide::page('/vps/crypto','fa'));
        self::assertNull(SalesGuide::page('/fr/cloud','tr'));
    }

    public function test_translated_product_pages_and_real_storage_markup(): void
    {
        Http::preventStrayRequests();
        $pilots = ['ru','az','fr','ar'];
        config(['international-market.enabled_locales' => 'ru,az',
            'international-market.home_only_locales' => ['fr','ar'],
            'international-market.console_store_locales' => $pilots]);
        foreach (array_keys(config('international-market')) as $key) {
            if (str_starts_with($key, 'shared_') && str_ends_with($key, '_locales')) {
                config(['international-market.'.$key => $pilots]);
            }
        }
        $this->seedCatalogPricing();
        // Keep the real route, template, currencies and order links. Supply four deterministic capacities.
        View::composer('pages.storage-catalog', function ($view) {
            $view->with('rows', collect([100,200,300,400])->map(function ($size) {
                $p = new class($size) {
                    public string $slug;
                    public function __construct(int $size) { $this->slug = 'block-storage-'.$size; }
                    public function displayName(): string { return $this->slug; }
                };
                return ['product' => $p, 'meta' => ['location' => 'fsn1', 'size_gb' => $size],
                    'quote' => ['irt' => $size*2500], 'ready' => $size !== 300];
            }));
        });
        foreach (self::LOCALES as $lang) {
            $prefix = $lang === 'fa' ? '' : '/'.$lang;
            $pages = ['cloud/block-storage','hosting/windows','services/licenses/cpanel','cloud/n8n','services/devops','domain/popular-tlds','gpu'];
            // Some installations also register more VPS variants in the public pilot menu.
            if (!in_array($lang, $pilots, true) || in_array('/vps/windows', array_column(\App\Support\InternationalMarket::menuProducts(), 'path'), true)) {
                $pages[] = 'vps/windows';
            }
            foreach ($pages as $slug) {
                $path = $prefix.'/'.$slug;
                $response = $this->get('https://servernet.cloud'.$path);
                self::assertSame(200, $response->status(), $path);
                $html = $response->getContent();
                self::assertStringContainsString('lang="'.$lang.'"', $html, $path);
                self::assertSame(1, substr_count($html, 'id="sg-guide"'), $path);
                self::assertStringContainsString(e(trans('sales-guide.heading', [], $lang)), $html, $path);
                self::assertStringContainsString('assets/js/sales-guide.js', $html, $path);
                self::assertStringContainsString('assets/css/sales-guide.css', $html, $path);
                self::assertStringNotContainsString('sales-guide.heading', $html, $path);
                foreach (SalesGuide::page($path,$lang)['links'] as $href) {
                    self::assertStringContainsString('href="'.$href.'" data-growth-placement="sales-guide"', $html, $path);
                }
                if ($slug !== 'cloud/block-storage') continue;
                self::assertSame(4, substr_count($html, 'data-storage-capacity='), $path);
                self::assertSame(3, substr_count($html, 'class="sn-storage-buy"'), $path);
                if ($dir = getenv('SALES_PREVIEW_DIR')) {
                    file_put_contents($dir.'/'.$lang.'-storage.html', $html, LOCK_EX);
                }
            }
        }
    }
}
