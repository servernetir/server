<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\IdentityVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * جستجوی زندهٔ مشتری — نتیجه از **کلِ** جدول، نه از صفحهٔ جاری.
 *
 * ═══ نقصی که این را لازم کرد ═══
 *
 * 🔴 فهرستِ مشتریان صفحه‌بندی‌شده است و جستجو فقط با زدنِ Enter و بارگذاریِ
 * دوبارهٔ صفحه کار می‌کرد. مدیری که نامِ یک مشتری را می‌دانست باید تایپ
 * می‌کرد، Enter می‌زد، صبر می‌کرد — و اگر مشتری در صفحهٔ دیگری بود، همان
 * چرخه دوباره. حالا حین تایپ، از کلِ جدول پاسخ می‌آید.
 *
 * ⚠️ نقطهٔ JSON روی `/admin/*` است، پس تلهٔ ثبت‌شدهٔ پروژه این‌جا زنده است:
 * `$request->validate()` روی این مسیرها ۳۰۲ HTML می‌دهد نه ۴۲۲ JSON.
 */
class AdminCustomerLiveSearchTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 100000;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function customer(?string $first = null, ?string $last = null, array $attrs = []): Customer
    {
        $sequence = ++$this->sequence;
        $c = Customer::create(array_merge([
            'code' => 'SN-'.$sequence,
            'email' => 'l'.$sequence.'@example.com',
            'password' => bcrypt('secret-pass-123'), 'status' => 'active',
        ], $attrs));

        if ($first !== null) {
            IdentityVerification::create([
                'customer_id' => $c->id, 'first_name' => $first, 'last_name' => $last ?? '',
                'national_id_enc' => 'enc-'.$c->id, 'national_id_hash' => hash('sha256', (string) $c->id),
                'birth_date' => '1370-01-01', 'mobile' => $c->phone ?? '0912'.(1000000 + $sequence),
                'shahkar_matched' => true, 'status' => 'verified', 'provider' => 'zohal',
            ]);
        }

        return $c;
    }

    /** 🔴 نامِ خانوادگی ⇒ همان مشتری، به‌صورت JSON. */
    public function test_it_finds_a_customer_by_family_name(): void
    {
        $c = $this->customer('علی', 'رضایی');
        $this->customer('مریم', 'کریمی');

        $r = $this->actingAs($this->admin())->getJson('/admin/customers/search?q='.urlencode('رضایی'));

        $r->assertOk()->assertJsonPath('ok', true);
        $this->assertCount(1, $r->json('results'));
        $this->assertSame($c->code, $r->json('results.0.code'));
        $this->assertSame('علی رضایی', $r->json('results.0.name'));
    }

    /** Arabic and Persian yeh/kaf variants must find the same customer. */
    public function test_persian_name_search_matches_arabic_yah_in_stored_identity(): void
    {
        $c = $this->customer('نصير', 'اكبري');
        $r = $this->actingAs($this->admin())->getJson('/admin/customers/search?q='.urlencode('نصیر'));
        $r->assertOk();
        $this->assertSame($c->code, $r->json('results.0.code'));
    }

    public function test_arabic_name_search_matches_persian_yah_in_stored_identity(): void
    {
        $c = $this->customer('نصیر', 'اکبری');
        $r = $this->actingAs($this->admin())->getJson('/admin/customers/search?q='.urlencode('نصير'));
        $r->assertOk();
        $this->assertSame($c->code, $r->json('results.0.code'));
    }

    /** نامِ کامل (نام + فامیل) — همان جستجویی که هر مدیری طبیعتاً می‌زند. */
    public function test_a_full_name_matches_across_two_columns(): void
    {
        $c = $this->customer('سارا', 'محمدی');
        $this->customer('سارا', 'احمدی');

        $r = $this->actingAs($this->admin())->getJson('/admin/customers/search?q='.urlencode('سارا محمدی'));

        $this->assertCount(1, $r->json('results'));
        $this->assertSame($c->code, $r->json('results.0.code'));
    }

    /** 🔴 ارقامِ فارسی — مدیر «۰۹۱۲…» تایپ می‌کند، ستون لاتین است. */
    public function test_persian_digits_match_a_latin_phone(): void
    {
        $c = $this->customer(null, null, ['phone' => '09121234567']);

        $r = $this->actingAs($this->admin())->getJson('/admin/customers/search?q='.urlencode('۰۹۱۲۱۲۳'));

        $this->assertSame($c->code, $r->json('results.0.code'));
    }

    /**
     * 🔴 نتیجه از کلِ جدول می‌آید، نه از صفحهٔ اول.
     *
     * این هستهٔ خواسته است: مشتری‌ای که در صفحهٔ پنجمِ فهرست است هم باید
     * حین تایپ بیاید. ۴۰ مشتری می‌سازیم (بیش از یک صفحهٔ ۳۰تایی) و دنبالِ
     * **قدیمی‌ترین** می‌گردیم — آنکه در نمای پیش‌فرض آخر از همه است.
     */
    public function test_results_span_beyond_the_first_page(): void
    {
        $target = $this->customer('بهرام', 'قدیمی');

        for ($i = 0; $i < 40; $i++) {
            $this->customer('نفر', 'تازه'.$i);
        }

        $r = $this->actingAs($this->admin())->getJson('/admin/customers/search?q='.urlencode('قدیمی'));

        $this->assertSame($target->code, $r->json('results.0.code'),
            'مشتریِ خارج از صفحهٔ اول پیدا نشد — جستجو هنوز صفحه‌ای است');
    }

    /**
     * ⚠️ سقفِ نتایج ثابت است و `total` واقعیت را می‌گوید.
     *
     * بدونِ `total`، کاربر ۱۲ نتیجه می‌بیند و «نبودنِ» مشتریِ سیزدهم را
     * «وجود ندارد» می‌خوانَد.
     */
    public function test_the_result_list_is_capped_but_reports_the_true_total(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->customer('همنام', 'یکسان');
        }

        $r = $this->actingAs($this->admin())->getJson('/admin/customers/search?q='.urlencode('یکسان'));

        $this->assertCount(12, $r->json('results'), 'سقفِ نتایج رعایت نشد');
        $this->assertSame(20, $r->json('total'), 'تعدادِ واقعی گزارش نشد');
    }

    /** ⚠️ کمتر از دو نویسه: کلِ جدول کشیده نشود. */
    public function test_a_single_character_returns_nothing(): void
    {
        $this->customer('الف', 'ب');

        $r = $this->actingAs($this->admin())->getJson('/admin/customers/search?q=ا');

        $r->assertOk()->assertJsonPath('short', true);
        $this->assertSame([], $r->json('results'));
    }

    /**
     * 🔴 پاسخ همیشه JSON است — نه ریدایرکتِ HTML.
     *
     * تلهٔ `shouldRenderJsonWhen(api/*)`: اگر روزی این متد به
     * `$request->validate()` برگردد، این ادعا قرمز می‌شود.
     */
    public function test_a_weird_query_still_answers_in_json(): void
    {
        $r = $this->actingAs($this->admin())->getJson('/admin/customers/search?q='.urlencode('!!@@##'));

        $r->assertOk()->assertJsonPath('ok', true);
        $this->assertSame([], $r->json('results'));
    }

    /** پشتیبان اجازه دارد؛ نویسنده نه. */
    public function test_the_endpoint_follows_the_same_role_boundary(): void
    {
        $this->customer('علی', 'رضایی');

        $this->actingAs(User::factory()->create(['role' => 'support']))
            ->getJson('/admin/customers/search?q='.urlencode('رضایی'))->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'author']))
            ->getJson('/admin/customers/search?q='.urlencode('رضایی'))->assertForbidden();
    }

    /** رابط: کادر و فهرستِ زنده و اسکریپتش روی صفحه‌اند. */
    public function test_the_page_ships_the_live_search_widget(): void
    {
        $html = $this->actingAs($this->admin())->get('/admin/customers')->assertOk()->getContent();

        $this->assertStringContainsString('id="cs-q"', $html);
        $this->assertStringContainsString('id="cs-drop"', $html);
        $this->assertStringContainsString('/admin/customers/search', $html, 'اسکریپتِ جستجوی زنده روی صفحه نیست');
    }

    public function test_customer_month_grid_is_read_only_for_staff(): void
    {
        $path = '/admin/jdate?y=1403&m=12';
        $this->get($path)->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => 'author']))->getJson($path)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'support']))->getJson($path)
            ->assertOk()->assertJsonCount(30, 'cells')->assertJsonPath('cells.29.iso', '2025-03-20');
        $this->get('/admin/calendar')->assertForbidden();
        $c = $this->customer();
        $this->post('/admin/customers/'.$c->id.'/status', ['status' => 'suspended'])->assertForbidden();
        $this->assertSame('active', $c->refresh()->status);
        $this->actingAs($this->admin())->getJson($path)->assertOk()->assertJsonPath('ok', true);
    }

    public function test_active_service_filter_agrees_with_search_and_keeps_invoice_sort(): void
    {
        $a = $this->customer(null, null, ['phone' => '+905551234567']);
        $b = $this->customer(null, null, ['phone' => '۰۹۱۲۱۲۳۴۵۶۷']);
        $create = fn ($c, $status) => \App\Models\Service::create([
            'customer_id' => $c->id, 'status' => $status, 'name' => 'Fixture',
            'billing_mode' => 'cycle', 'cycle' => 'monthly', 'currency_code' => 'IRT', 'price' => 100,
        ]);
        $create($a, 'active');
        $create($b, 'awaiting_provision');
        $internal = $create($b, 'active');
        config(['billing.internal_service_ids' => [$internal->id]]);
        $page = $this->actingAs($this->admin())->get('/admin/customers?sort=invoices&service=with')->assertOk();
        $this->assertSame([$a->id], $page->viewData('customers')->pluck('id')->all());
        $this->assertSame(1, $page->viewData('overview')['active_services']);
        $this->assertSame('tr', $page->viewData('customers')->first()->phone_country['iso']);
        $this->assertEqualsCanonicalizing(['ir', 'tr'], $page->viewData('overview')['countries']->pluck('iso')->all());
        $others = $this->get('/admin/customers?service=without&from=2026-02-31')->assertOk();
        $this->assertSame([$b->id], $others->viewData('customers')->pluck('id')->all());
        $this->assertSame('', $others->viewData('filters')['from']);
        $this->getJson('/admin/customers/search?q='.$b->code)->assertOk()->assertJsonPath('results.0.services', 0);
    }

    public function test_owner_internal_metadata_is_excluded_but_spoofed_customer_metadata_is_not(): void
    {
        $owner = $this->customer();
        $ordinary = $this->customer();
        config([
            'billing.internal_service_ids' => [],
            'billing.complimentary_services.customer_id' => $owner->id,
            'billing.complimentary_services.customer_code' => $owner->code,
        ]);
        $create = fn ($c) => \App\Models\Service::create([
            'customer_id' => $c->id, 'status' => 'active', 'name' => 'Fixture',
            'billing_mode' => 'cycle', 'cycle' => 'monthly', 'currency_code' => 'IRT', 'price' => 100,
            'provision_meta' => [
                'internal_infrastructure' => true,
                'internal_infrastructure_customer' => $c->id,
            ],
        ]);
        $create($owner);
        $create($ordinary);
        $this->actingAs($this->admin());
        $page = $this->get('/admin/customers?service=with')->assertOk();
        $this->assertSame([$ordinary->id], $page->viewData('customers')->pluck('id')->all());
        $this->assertSame(1, $page->viewData('overview')['active_services']);
        $this->get('/admin/customers?service=without')->assertOk()
            ->assertViewHas('customers', fn ($customers) => $customers->pluck('id')->all() === [$owner->id]);
        $this->getJson('/admin/customers/search?q='.$owner->code)->assertOk()
            ->assertJsonPath('results.0.services', 0);
        $this->getJson('/admin/customers/search?q='.$ordinary->code)->assertOk()
            ->assertJsonPath('results.0.services', 1);
    }
}
