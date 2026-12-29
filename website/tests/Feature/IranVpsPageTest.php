<?php

namespace Tests\Feature;

use App\Http\Controllers\Account\CloudStoreController;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\Customer;
use App\Models\CustomerProfile;
use App\Models\Setting;
use App\Services\Cloud\CloudPricingSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

/** Persian storefront, verified ordering, truthful empty states and a bounded query count. */
class IranVpsPageTest extends TestCase
{
    use RefreshDatabase, SeedsCatalogPricing;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.gtm.enabled' => false]);
        Setting::put('pricing_rate_override', '100000');
        $this->seedCatalogPricing();
    }

    private function tehran(): CloudLocation
    {
        return CloudLocation::create([
            'code' => 'ir-tehran', 'country' => 'IR', 'city' => 'Tehran',
            'is_active' => true, 'sort' => 0,
        ]);
    }

    /**
     * پلنِ فروختنی. مشخصات و قیمت **هم‌جهت** بالا می‌روند تا `CloudDominance`
     * هیچ‌کدام را مغلوب نشمارد؛ وگرنه تست چیزی را می‌سنجید که روی صفحه نیست.
     */
    private function plan(int $n, string $loc = 'ir-tehran', array $over = []): CloudPlan
    {
        return CloudPlan::create(array_merge([
            'provider'      => 'arvan',
            'provider_location' => $loc,
            'provider_ref'  => 'provider-fixture-'.$loc.'-'.$n,
            'location_code' => $loc,
            'slug'          => 'cv-'.$n.'c-'.(2 * $n).'g-'.(20 * $n).'d-'.$loc,
            'public_name'   => 'CV-'.$n.'-'.(2 * $n),
            'vcpu'          => $n,
            'ram_mb'        => $n * 2048,
            'disk_gb'       => 20 * $n,
            'disk_type'     => 'nvme',
            'traffic_gb'    => 1000 * $n,
            'cpu_kind'      => 'shared',
            'arch'          => 'x86',
            'cost_eur_cents'  => 100 * $n,
            'price_eur_cents' => 200 * $n,
            'price_irt'       => 500000 * $n,
            'is_active'     => true, 'in_stock' => true, 'admin_disabled' => false,
        ], $over));
    }

    public function test_the_iran_page_shows_real_rows_when_stock_is_sellable(): void
    {
        $this->tehran();
        $plan = $this->plan(2, 'ir-tehran', ['public_name' => 'ArvanCloud 2C']);

        $response = $this->get('/vps/iran')->assertOk()
            ->assertSee('id="ir-vps-picker"', false)
            ->assertSee('data-city="ir-tehran"', false)
            ->assertSee('تهران')
            ->assertSee('data-monthly="1000000"', false)
            ->assertSee(fa_num(number_format(1_000_000)).' تومان')
            ->assertSee('ServerNet VPS')
            ->assertDontSee('ArvanCloud')
            ->assertDontSee($plan->provider_ref)
            ->assertSee(__('ui.iran_purchase_verify'))
            ->assertDontSee('plan='.$plan->slug, false)
            ->assertDontSee(__('vps-catalog.unavailable'));

        $rows = $response->viewData('vpsRows');
        $this->assertCount(1, $rows);
        $this->assertSame($plan->slug, $rows[0]['slug']);
        $this->assertNull($rows[0]['monthly_url']);
        $this->assertNull($rows[0]['hourly_url']);
        $this->assertSame(lroute('account.verify'), $rows[0]['verification_url']);
    }

    public function test_shahkar_is_required_for_the_link_to_the_exact_offer(): void
    {
        $this->tehran();
        $plan = $this->plan(2);
        $owner = Customer::create(['email' => 'iran-page@example.test', 'phone' => '09000000000',
            'status' => 'active', 'locale' => 'fa']);
        CustomerProfile::create(['customer_id' => $owner->id, 'is_default' => true,
            'type' => 'individual', 'status' => 'verified', 'email' => $owner->email, 'mobile' => $owner->phone]);
        $this->actingAs($owner, 'customer');
        $this->get('/vps/iran')->assertOk()->assertSee(__('ui.iran_purchase_verify'))
            ->assertDontSee('plan='.$plan->slug, false);

        $owner->identityVerification()->create([
            'national_id_enc' => 'synthetic', 'national_id_hash' => hash('sha256', $owner->email),
            'birth_date' => '1990-01-01', 'mobile' => $owner->phone, 'status' => 'verified', 'shahkar_matched' => true,
        ]);
        $response = $this->get('/vps/iran')->assertOk()
            ->assertSee('location=ir-tehran&plan='.$plan->slug.'&cycle=monthly');
        $row = $response->viewData('vpsRows')[0];
        $this->assertNull($row['verification_url']);
        $this->assertSame(lroute('account.cloud.store').'?location=ir-tehran&plan='.$plan->slug.'&cycle=monthly', $row['monthly_url']);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('services', 0);
    }

    public function test_the_iran_page_does_not_prune_a_sellable_dominated_plan(): void
    {
        $this->tehran();
        $this->plan(4, 'ir-tehran', ['public_name' => 'CV-LARGE', 'price_irt' => 1_370_000]);
        $this->plan(2, 'ir-tehran', ['public_name' => 'CV-SMALL', 'price_irt' => 2_740_000]);

        $response = $this->get('/vps/iran')->assertOk()->assertSeeInOrder(['CV-LARGE', 'CV-SMALL']);
        $this->assertSame([1_370_000, 2_740_000], array_column($response->viewData('vpsRows'), 'monthly'));
        $this->assertSame(2, substr_count($response->getContent(), '<tr data-vps-row'));
    }

    public function test_the_plan_table_is_visible_without_the_reveal_observer(): void
    {
        $this->tehran();
        $this->plan(2);

        // The interactive picker is enhanced by JavaScript. The purchase table is server-rendered.
        $html = $this->get('/vps/iran')->assertOk()->assertSee('data-min-cpu', false)
            ->assertSee('data-min-ram', false)->getContent();
        $this->assertMatchesRegularExpression('~<table class="vpsc-table plan-table"><thead>.*?<tbody id="vpsc-results">\s*<tr data-vps-row~s', $html);
        $this->assertDoesNotMatchRegularExpression('~<(?:section|div|table)\b[^>]*class="[^"]*vpsc-(?:plans|catalog|table)[^"]*"[^>]*(?:hidden|reveal)~', $html);
    }

    public function test_the_marketing_page_price_exactly_matches_the_cloud_plan_price(): void
    {
        $this->tehran();
        Setting::put('pricing_baseline_rate', '100000');
        Setting::put('pricing_rate_override', '105700');
        $this->seedCatalogPricing(105700);
        $plan = $this->plan(2, 'ir-tehran', ['price_irt' => 880_000]);
        $this->assertSame(880_000, CloudStoreController::priceForCycle($plan, 'monthly'));

        $this->get('/vps/iran')->assertOk()
            ->assertSee(fa_num(number_format(880_000)).' تومان')
            ->assertDontSee(fa_num(number_format(930_000)).' تومان')
            ->assertSee('data-monthly="880000"', false)
            ->assertSee('"priceCurrency":"IRR"', false)
            ->assertSee('"price":"8800000"', false);
    }

    private function assertNoOffers(): void
    {
        $message = __('vps-catalog.unavailable', [], 'fa');
        $this->assertNotSame('vps-catalog.unavailable', $message);
        $this->get('/vps/iran')->assertOk()
            ->assertViewHas('vpsRows', [])
            ->assertSee($message)
            ->assertSee('id="pricing"', false)
            ->assertDontSee('id="ir-vps-picker"', false)
            ->assertDontSee('<tr data-vps-row', false)
            ->assertDontSee('data-monthly=', false)
            ->assertDontSee('location=ir-tehran', false)
            ->assertDontSee(fa_num(number_format(490_000)).' تومان');
    }

    public function test_a_country_with_no_sellable_stock_says_so_instead_of_going_silent(): void
    {
        $this->tehran();
        $this->plan(2, 'ir-tehran', ['price_irt' => 0]);
        $this->plan(3, 'ir-tehran', ['in_stock' => false]);
        $this->plan(4, 'ir-tehran', ['admin_disabled' => true]);
        $this->assertNoOffers();
    }

    public function test_missing_pricing_snapshot_cannot_surface_a_stale_offer(): void
    {
        $this->tehran();
        $this->plan(2);
        Setting::put(CloudPricingSnapshot::KEY, null);
        $this->assertNoOffers();
    }

    public function test_the_plans_section_is_never_left_empty(): void
    {
        config(['catalog.vps.iran.plans' => []]);
        $this->assertNoOffers();
    }

    // ───────── ۳) تکثیرِ پرس‌وجو: کندی‌ای که به صفحهٔ سفید ختم می‌شود ─────────

    /**
     * 🔴 تعدادِ پرس‌وجو نباید با تعدادِ ردیف‌ها رشد کند.
     *
     * پیش از رفع، هر ردیف دو بار `Setting::get()` می‌خورد و هر بار یک
     * `Schema::hasTable('settings')` می‌زد؛ یعنی ۳۶ ردیفِ بیشتر ⇒ ~۷۲
     * پرس‌وجوی بیشتر. سنجشِ محلیِ واقعی روی همین صفحه: ۱۴۵ پرس‌وجو برای ۳۰
     * ردیف، در برابر ۱۵ بعد از رفع.
     *
     * ⚠️ این تست عمداً **اختلاف** را می‌سنجد نه عددِ مطلق را: عددِ مطلق با هر
     * قابلیتِ تازه‌ای عوض می‌شود و تست را شکننده می‌کند، ولی «به ازای هر ردیف
     * یک پرس‌وجو» یک باگ است در هر عددی.
     */
    public function test_the_page_does_not_run_a_query_per_plan_row(): void
    {
        $this->tehran();

        for ($i = 2; $i <= 5; $i++) {
            $this->plan($i);
        }

        $small = $this->countQueriesForIranPage(4);

        for ($i = 6; $i <= 41; $i++) {
            $this->plan($i);
        }

        $big = $this->countQueriesForIranPage(40);

        $this->assertLessThanOrEqual(5, $big - $small,
            "پرس‌وجوها با ردیف‌ها رشد می‌کنند: {$small} برای ۴ ردیف و {$big} برای ۴۰ ردیف. "
            .'یعنی صفحهٔ ایران با ۱۵۱ ردیف صدها رفت‌وبرگشتِ اضافه می‌زند.');
    }

    private function countQueriesForIranPage(int $expectedRows): int
    {
        // یک بازدیدِ گرم‌کننده تا کشِ درون‌درخواستیِ کانتینر مقصر شمرده نشود
        $this->get('/vps/iran')->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $html = $this->get('/vps/iran')->assertOk()->getContent();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($expectedRows, substr_count($html, '<tr data-vps-row'),
            'تعدادِ ردیف‌ها آن چیزی نیست که تست فرض کرده — سنجش بی‌معنا می‌شود');

        return $count;
    }

    // ───────── محافظِ خودِ لایهٔ تنظیمات ─────────

    /**
     * ⚠️ `Setting` از `Eloquent\Model` ارث می‌برد و آن‌جا `all($columns = ['*'])`
     * از قبل هست. اگر کسی حافظهٔ درون‌درخواستی را دوباره `all()` بنامد، PHP یک
     * خطای **زمانِ کامپایل** می‌دهد: کلاس اصلاً بار نمی‌شود و کلِ پردازه — نه
     * فقط این متد — می‌میرد. همین یک فراخوانی برای گرفتنش کافی است.
     */
    public function test_the_settings_memo_does_not_clash_with_eloquent_all(): void
    {
        // خودِ همین فراخوانی محافظِ اصلی است: اگر نامِ متد با متدِ ایستای
        // Eloquent تصادم کند، کلاس اصلاً بار نمی‌شود و تست «Premature end of
        // PHP process» می‌دهد، نه شکستِ ادعا.
        $this->assertIsArray(Setting::cached());
        $this->assertArrayNotHasKey('cloud_traffic_unlimited', Setting::cached());

        Setting::put('cloud_traffic_unlimited', '1');

        $this->assertSame('1', Setting::get('cloud_traffic_unlimited'),
            'حافظهٔ درون‌درخواستی بعد از نوشتن پاک نشده — مقدارِ کهنه برمی‌گردد');

        Setting::put('cloud_traffic_unlimited', null);

        $this->assertNull(Setting::get('cloud_traffic_unlimited'));
    }
}
