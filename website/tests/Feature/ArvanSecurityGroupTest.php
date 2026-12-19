<?php

namespace Tests\Feature;

use App\Models\CloudImage;
use App\Models\CloudPlan;
use App\Models\Setting;
use App\Services\Cloud\ArvanClient;
use App\Services\Cloud\CloudProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * ساختِ سرورِ آروان: گروهِ امنیتی اجباری است.
 *
 * ═══ حادثهٔ واقعی (۹ شهریور ۱۴۰۵) ═══
 *
 * 🔴 مشتری سرور خرید، پول رفت، و تحویل نشد — با این پیام از آروان:
 * «At least one firewall should be selected». پیلودِ ما هیچ‌وقت
 * `security_groups` نمی‌فرستاد، پس **هر** سفارشِ آروان شکست می‌خورد. چند روز
 * تکرار شد و کارفرما گفت «هی این اتفاق می‌افتد».
 *
 * ⚠️ و دو برابر بد: چون این پیام در فهرستِ خطاهای «ساختاری» نبود، قرنطینهٔ
 * خودکار پلن‌ها را از فروش برنداشت و مشتریِ بعدی هم همان شکست را خرید.
 */
class ArvanSecurityGroupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();                                   // کشِ کشفِ گروه بین تست‌ها نشت نکند
        Setting::putSecret('arvan_api_token', 'Apikey test-123');
        // Match the manually provisioned production claim table in isolated databases.
        $schema = \Illuminate\Support\Facades\Schema::class;
        if (! $schema::hasTable('arvan_create_attempts')) {
            $schema::create('arvan_create_attempts', function ($table) {
                $table->char('operation_key', 64)->primary();
                $table->string('region');
                $table->string('hostname');
                $table->timestamp('created_at');
            });
        }
    }

    /**
     * پاسخ‌های جعلیِ آروان.
     *
     * @param  array<int,array<string,mixed>>  $groups  گروه‌های امنیتیِ موجود
     */
    private function fakeArvan(array $groups, ?callable $onCreate = null): void
    {
        // 🔴 کشِ کشف (شبکه و گروهِ امنیتی) بینِ تست‌ها نشت می‌کرد: نتیجهٔ یک
        //    سناریو سناریوی بعدی را آلوده می‌کرد و شکستِ ساختگی می‌ساخت.
        Cache::flush();
        Http::swap(new Factory);

        Http::fake(['napi.arvancloud.ir/*' => function ($request) use ($groups, $onCreate) {
            $url = $request->url();

            if (str_contains($url, '/networks')) {
                return Http::response(['data' => [[
                    'id' => 'net-public', 'name' => 'public', 'enable_gateway' => true,
                ]]], 200);
            }

            if (str_contains($url, '/images')) {
                // ⚠️ ایمیج‌های این منطقه — شناسهٔ منطقهٔ دیگر این‌جا نیست
                return Http::response(['data' => [[
                    'name' => 'Ubuntu',
                    'images' => [['id' => 'img-si1-2404', 'name' => '24.04']],
                ]]], 200);
            }

            if (str_contains($url, '/securities') || str_contains($url, '/security-groups')) {
                return Http::response(['data' => $groups], 200);
            }

            if (str_contains($url, '/servers') && $request->method() === 'POST') {
                if ($onCreate !== null) {
                    $onCreate($request);
                }

                $sg = $request['security_groups'] ?? null;

                // 🔴 رفتارِ واقعیِ آروان: بی‌گروهِ امنیتی رد می‌کند
                if (blank($sg)) {
                    return Http::response(['message' => 'At least one firewall should be selected'], 422);
                }

                /*
                | 🔴 و شکلش هم مهم است: عنصر باید آبجکتِ `name` باشد.
                | رشتهٔ شناسه همان «Unmarshal type error»ی است که واقعاً گرفتیم.
                */
                if (! is_array($sg[0] ?? null) || blank($sg[0]['name'] ?? null)) {
                    return Http::response(['message' => 'Bad Request',
                        'code' => 400,
                        'errors' => ['security_groups' => ['expected=abrak.securityGroupName, got=string']],
                    ], 400);
                }

                // قراردادِ واقعیِ API: کلید `name` است، اما مقدار باید ID یکی
                // از گروه‌های همین منطقه باشد؛ نام و real_name پیدا نمی‌شوند.
                $knownIds = array_values(array_filter(array_map(
                    static fn (array $group): string => (string) ($group['id'] ?? ''),
                    $groups,
                )));

                if (! in_array((string) $sg[0]['name'], $knownIds, true)) {
                    return Http::response([
                        'message' => 'Requested firewall was not found',
                        'errors' => [],
                    ], 400);
                }

                return Http::response(['data' => [
                    'id' => 'srv-1', 'name' => 'x', 'status' => 'ACTIVE', 'password' => 'p',
                ]], 200);
            }

            return Http::response(['data' => []], 200);
        }]);
    }

    private function spec(): array
    {
        return [
            'name' => 'vps-test', 'plan_ref' => 'flavor-1', 'location_ref' => 'ir-thr-c2',
            'image_ref' => 'img-1', 'disk_gb' => 25,
        ];
    }

    /** 🔴 هستهٔ رفع: درخواستِ ساخت باید گروهِ امنیتی حمل کند. */
    public function test_the_create_request_carries_a_security_group(): void
    {
        $sent = null;
        $this->fakeArvan(
            [['id' => 'sg-default', 'name' => 'default', 'real_name' => 'arDefault', 'default' => true]],
            function ($request) use (&$sent) {
                $sent = $request['security_groups'] ?? null;
            },
        );

        $r = app(ArvanClient::class)->createServer($this->spec());

        $this->assertSame([['name' => 'sg-default']], $sent,
            'شناسهٔ گروهِ امنیتی داخل آبجکتِ name فرستاده نشد — آروان سفارش را رد می‌کند');
        $this->assertTrue($r['ok'], 'ساخت ناموفق ماند: '.($r['message'] ?? ''));
    }

    /** گروهِ `default` بر بقیه مقدم است، حتی اگر اول فهرست نباشد. */
    public function test_the_default_group_wins_over_order(): void
    {
        $sent = null;
        $this->fakeArvan([
            ['id' => 'sg-other', 'name' => 'custom'],
            ['id' => 'sg-def', 'name' => 'default', 'real_name' => 'arDefault', 'default' => true],
        ], function ($request) use (&$sent) {
            $sent = $request['security_groups'] ?? null;
        });

        app(ArvanClient::class)->createServer($this->spec());

        $this->assertSame([['name' => 'sg-def']], $sent);
    }

    /** بی‌گروهِ default، اولین گروهِ موجود — بهتر از شکست است. */
    public function test_it_falls_back_to_the_first_group(): void
    {
        $sent = null;
        $this->fakeArvan(
            [['id' => 'sg-only', 'name' => 'my-rules']],
            function ($request) use (&$sent) {
                $sent = $request['security_groups'] ?? null;
            },
        );

        app(ArvanClient::class)->createServer($this->spec());

        $this->assertSame([['name' => 'sg-only']], $sent);
    }

    /**
     * 🔴🔴 API خام، ID را داخلِ کلیدِ `name` می‌خواهد.
     *
     * پاسخِ واقعیِ گروهِ پیش‌فرض: `{"name":"default","real_name":"arDefault"}`.
     * provider رسمی آروان ابتدا `arDefault` را resolve می‌کند و ID را در بدنه
     * می‌فرستد. نام/real_name باعث «Requested firewall was not found» می‌شود.
     */
    public function test_it_sends_the_provider_id_not_either_name(): void
    {
        $sent = null;
        $this->fakeArvan(
            [['id' => 'sg1', 'name' => 'default', 'real_name' => 'arDefault', 'default' => true]],
            function ($request) use (&$sent) {
                $sent = $request['security_groups'] ?? null;
            },
        );

        app(ArvanClient::class)->createServer($this->spec());

        $this->assertSame([['name' => 'sg1']], $sent,
            'نام یا real_name به‌جای شناسه فرستاده شد — آروان گروه را پیدا نمی‌کند');
    }

    /** نبودِ real_name اهمیتی ندارد؛ قرارداد به ID متکی است. */
    public function test_it_uses_the_id_when_real_name_is_absent(): void
    {
        $sent = null;
        $this->fakeArvan(
            [['id' => 'sg1', 'name' => 'my-group']],
            function ($request) use (&$sent) {
                $sent = $request['security_groups'] ?? null;
            },
        );

        app(ArvanClient::class)->createServer($this->spec());

        $this->assertSame([['name' => 'sg1']], $sent);
    }

    /** ردیفِ بی‌شناسه نباید با نامِ ظاهراً معتبر وارد سفارش شود. */
    public function test_a_group_without_an_id_does_not_reach_the_create_endpoint(): void
    {
        $called = false;
        $this->fakeArvan(
            [['name' => 'default', 'real_name' => 'arDefault', 'default' => true]],
            function () use (&$called) {
                $called = true;
            },
        );

        $r = app(ArvanClient::class)->createServer($this->spec());

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('firewall', $r['message']);
        $this->assertFalse($called, 'نامِ گروه بدون ID به endpoint ساخت رسید');
    }

    /** نامِ دستی بدون امکان resolve شدن نباید به API ساخت نشت کند. */
    public function test_an_unresolved_manual_name_fails_closed(): void
    {
        Setting::put('arvan_security_group', 'servernet');
        $called = false;
        Cache::flush();
        Http::swap(new Factory);

        Http::fake(['napi.arvancloud.ir/*' => function ($request) use (&$called) {
            $url = $request->url();
            if ($request->method() === 'GET' && str_contains($url, '/servers')) {
                return Http::response(['data' => []]);
            }

            if (str_contains($url, '/networks')) {
                return Http::response(['data' => [['id' => 'net-public', 'enable_gateway' => true]]], 200);
            }

            if (str_contains($url, '/images')) {
                return Http::response(['data' => [['name' => 'Ubuntu', 'images' => [
                    ['id' => 'img-si1-2404', 'name' => '24.04'],
                ]]]], 200);
            }

            if (str_contains($url, '/servers') && $request->method() === 'POST') {
                $called = true;
            }

            return Http::response(['message' => 'region endpoint unavailable'], 404);
        }]);

        $r = app(ArvanClient::class)->createServer($this->spec());

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('firewall', $r['message']);
        $this->assertFalse($called, 'نامِ resolve‌نشده به درخواست واقعی ساخت رسید');
    }

    /** UUID دستی در زمان خرابی endpoint، راه فرار کنترل‌شدهٔ مدیر است. */
    public function test_an_explicit_manual_uuid_can_be_used_when_discovery_is_unavailable(): void
    {
        $uuid = 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee';
        Setting::put('arvan_security_group', $uuid);
        $sent = null;
        Cache::flush();
        Http::swap(new Factory);

        Http::fake(['napi.arvancloud.ir/*' => function ($request) use (&$sent) {
            $url = $request->url();
            if ($request->method() === 'GET' && str_contains($url, '/servers')) {
                return Http::response(['data' => []]);
            }

            if (str_contains($url, '/networks')) {
                return Http::response(['data' => [['id' => 'net-public', 'enable_gateway' => true]]], 200);
            }

            if (str_contains($url, '/images')) {
                return Http::response(['data' => [['name' => 'Ubuntu', 'images' => [
                    ['id' => 'img-si1-2404', 'name' => '24.04'],
                ]]]], 200);
            }

            if (str_contains($url, '/servers') && $request->method() === 'POST') {
                $sent = $request['security_groups'] ?? null;

                return Http::response(['data' => ['id' => 'srv-1', 'status' => 'ACTIVE']], 200);
            }

            return Http::response(['message' => 'region endpoint unavailable'], 404);
        }]);

        $r = app(ArvanClient::class)->createServer($this->spec());

        $this->assertTrue($r['ok']);
        $this->assertSame([['name' => $uuid]], $sent);
    }

    /**
     * ⚠️ هیچ گروهی نبود ⇒ پیامِ روشنِ خودمان، نه ارسالِ درخواستِ ناقص.
     *
     * پیامِ گنگِ زنجیره («At least one firewall…») به مدیر نمی‌گوید چه کند؛
     * این می‌گوید.
     */
    public function test_no_group_at_all_fails_with_an_actionable_message(): void
    {
        $called = false;
        $this->fakeArvan([], function () use (&$called) {
            $called = true;
        });

        $r = app(ArvanClient::class)->createServer($this->spec());

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('firewall', $r['message'], 'پیام به مدیر نمی‌گوید چه بسازد');
        $this->assertFalse($called, 'درخواستِ ناقص فرستاده شد — سهمیهٔ API بی‌دلیل سوخت');
    }

    /**
     * 🔴 خطای اعتبارسنجی باید **قابلِ اقدام** برسد، نه «Bad Request».
     *
     * آروان جزئیات را در `errors` می‌گذارد (نگاشتِ فیلد→پیام). شکلِ قبلی فقط
     * `message` و `errors.0` را می‌دید، پس روی این شکل هیچ پیدا نمی‌کرد و
     * مدیر فقط «Bad Request» می‌دید — یعنی یک دورِ کاملِ عیب‌یابیِ کور.
     */
    public function test_a_validation_error_reaches_the_admin_readable(): void
    {
        Cache::flush();
        Http::swap(new Factory);

        Http::fake(['napi.arvancloud.ir/*' => function ($request) {
            $url = $request->url();

            if (str_contains($url, '/networks')) {
                return Http::response(['data' => [['id' => 'n1', 'name' => 'public', 'enable_gateway' => true]]], 200);
            }

            if (str_contains($url, '/securities') || str_contains($url, '/security-groups')) {
                return Http::response(['data' => [['id' => 'sg1', 'name' => 'arDefault', 'default' => true]]], 200);
            }

            if (str_contains($url, '/servers') && $request->method() === 'POST') {
                return Http::response([
                    'errors' => ['disk_size' => ['حجمِ دیسک برای این پلن مجاز نیست']],
                ], 400);
            }

            return Http::response(['data' => []], 200);
        }]);

        $r = app(ArvanClient::class)->createServer($this->spec());

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('disk_size', $r['message'],
            'نامِ فیلدِ خطادار به مدیر نرسید — همان «Bad Request»ِ کور');
        $this->assertStringNotContainsString('نامشخص', $r['message']);
    }

    /**
     * 🔴 ایمیجِ منطقهٔ دیگر باید به معادلِ همین منطقه ترجمه شود.
     *
     * حادثهٔ سرویسِ #۹۳: کاتالوگِ ما ایمیج را بی‌منطقه ذخیره می‌کند، پس برای
     * سفارشِ `ir-thr-si1` شناسه‌ای از منطقهٔ دیگر رفت — و آروان به‌جای پیامِ
     * ایمیج، «Requested firewall was not found» داد.
     */
    public function test_an_image_from_another_region_is_translated(): void
    {
        CloudImage::create([
            'provider' => 'arvan', 'provider_ref' => 'img-OTHER-region', 'key' => '24-04',
            'kind' => 'os', 'family' => 'ubuntu', 'version' => '24.04',
            'label' => '24.04', 'arch' => 'x86', 'min_disk_gb' => 10, 'is_active' => true,
        ]);

        $sent = null;
        $this->fakeArvan(
            [['id' => 'sg1', 'name' => 'servernet', 'real_name' => 'servernet']],
            function ($request) use (&$sent) {
                $sent = $request['image_id'] ?? null;
            },
        );

        $spec = $this->spec();
        $spec['image_ref'] = 'img-OTHER-region';

        app(ArvanClient::class)->createServer($spec);

        $this->assertSame('img-si1-2404', $sent,
            'شناسهٔ منطقهٔ دیگر ترجمه نشد — آروان پیامِ گمراه‌کننده می‌دهد');
    }

    /** ⚠️ شناسهٔ معتبرِ همین منطقه دست‌نخورده می‌مانَد. */
    public function test_a_valid_image_is_left_alone(): void
    {
        $sent = null;
        $this->fakeArvan(
            [['id' => 'sg1', 'name' => 'servernet', 'real_name' => 'servernet']],
            function ($request) use (&$sent) {
                $sent = $request['image_id'] ?? null;
            },
        );

        $spec = $this->spec();
        $spec['image_ref'] = 'img-si1-2404';

        app(ArvanClient::class)->createServer($spec);

        $this->assertSame('img-si1-2404', $sent);
    }

    /**
     * 🔴 خطای فایروال باید فروش را **متوقف** کند.
     *
     * تا امروز در فهرستِ خطاهای ساختاری نبود، پس پلن‌ها در فروش می‌ماندند و
     * مشتریِ بعدی همان شکست را می‌خرید. قاعدهٔ کارفرما: یا حتماً تحویل شود،
     * یا اصلاً برای فروش موجود نباشد.
     */
    public function test_a_firewall_error_quarantines_the_provider(): void
    {
        $plan = CloudPlan::create([
            'provider' => 'arvan', 'provider_ref' => 'f1', 'provider_location' => 'ir-thr-c2',
            'location_code' => 'ir-tehran', 'public_name' => 'CV-1-1',
            'slug' => 'cv-1c-1g-25d-ir-'.random_int(1, 99999),
            'vcpu' => 1, 'ram_mb' => 1024, 'disk_gb' => 25, 'disk_type' => 'ssd',
            'traffic_gb' => 1024, 'cpu_kind' => 'shared', 'arch' => 'x86',
            'cost_eur_cents' => 300, 'price_eur_cents' => 400, 'price_irt' => 880000,
            'is_active' => true, 'in_stock' => true,
        ]);

        $m = new \ReflectionMethod(CloudProvisioner::class, 'quarantineProvider');
        $m->setAccessible(true);
        $m->invokeArgs(app(CloudProvisioner::class), [$plan, 'At least one firewall should be selected']);

        $this->assertTrue((bool) $plan->fresh()->admin_disabled,
            'خطای فایروال فروش را نبست — مشتریِ بعدی همان شکست را می‌خرد');
    }
}
