<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\Cloud\CloudManager;
use App\Services\Cloud\CloudNaming;
use App\Services\Cloud\SaladClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * زیرساختِ ۶ (GPU) — و سه تلهٔ پولی که هنگامِ ساختش پیدا شدند.
 *
 * ⚠️ هیچ تماسِ واقعی‌ای زده نمی‌شود؛ حسابِ آنها سندباکس ندارد و هر ساختِ گروه
 * پولِ واقعی است. همه با `Http::fake()`.
 */
class CloudSaladGpuTest extends TestCase
{
    use RefreshDatabase;

    private function configure(): void
    {
        // Use the current stored-rate contract; legacy overrides are ignored.
        \Tests\Support\NavasanRates::store(['USD' => 90000, 'EUR' => 100000, 'USDT' => 90000]);

        Setting::putSecret('salad_api_key', 'k-test');
        Setting::put('salad_org', 'servernet');
        Setting::put('salad_project', 'prod');
    }

    /** یک کلاسِ GPU با قیمتِ هر چهار اولویت */
    private function gpuClass(array $over = []): array
    {
        return array_merge([
            'id'          => 'gc-4090',
            'name'        => 'RTX 4090',
            'gpu_count'   => 1,
            'max_vcpu'    => 8,
            'max_ram'     => 30720,
            'max_storage' => 100_000_000_000,
            'is_high_demand' => false,
            'prices'      => [
                ['priority' => 'high', 'price' => '0.500'],
                ['priority' => 'batch', 'price' => '0.100'],
            ],
        ], $over);
    }

    private function fakeClasses(array $rows): void
    {
        Http::fake(['api.salad.com/*' => Http::response(['items' => $rows], 200)]);
    }

    /**
     * 🔴 پیشرفتِ ساخت باید **واقعی** باشد: زیرساخت در current_state.description
     * متنِ «Pulling, N% complete» می‌دهد و همان عدد — نه هیچ حدسی — باید به
     * صفحهٔ مشتری برسد. بی‌این، مشتری یک ساعت روی «در حالِ ساخت»ِ بی‌حرکت
     * نگاه می‌کند و نتیجه می‌گیرد خرید خراب شده (تیکت‌های واقعیِ شهریور ۱۴۰۵).
     */
    public function test_server_status_surfaces_the_real_pull_percent(): void
    {
        $this->configure();

        Http::fake([
            'api.salad.com/*/instances' => Http::response(['items' => []], 200),
            'api.salad.com/*' => Http::response([
                'current_state' => ['status' => 'pending', 'description' => 'Pulling, 24% complete'],
            ], 200),
        ]);

        $r = app(CloudManager::class)->driver('salad')->serverStatus('sn-svc-9');

        $this->assertTrue($r['ok']);
        $this->assertSame('building', $r['status']);
        $this->assertSame(['phase' => 'pulling', 'pull_pct' => 24], $r['build']);
    }

    /** بعد از اتمامِ pull، فاز از state خودِ نمونه می‌آید (تخصیص/دانلود/ساخت) */
    public function test_server_status_surfaces_the_node_phase_after_the_pull(): void
    {
        $this->configure();

        Http::fake([
            'api.salad.com/*/instances' => Http::response([
                // pulling_progress = کسرِ واقعیِ دانلود روی گره (۰..۱)
                'instances' => [['machine_id' => 'm-1', 'state' => 'downloading', 'pulling_progress' => 0.42]],
            ], 200),
            'api.salad.com/*' => Http::response([
                'current_state' => ['status' => 'deploying', 'description' => ''],
            ], 200),
        ]);

        $r = app(CloudManager::class)->driver('salad')->serverStatus('sn-svc-9');

        $this->assertSame('building', $r['status']);
        $this->assertSame(['phase' => 'downloading', 'pull_pct' => 42], $r['build']);
    }

    /**
     * ماشینِ آماده (یا وضعیتِ ناشناخته) ⇒ `build` تهی — قاعدهٔ «عددِ
     * من‌درآوردی ممنوع»: چیزی که زیرساخت نگفته، صفحه هم نشان نمی‌دهد.
     */
    public function test_a_running_machine_has_no_build_detail(): void
    {
        $this->configure();

        Http::fake([
            'api.salad.com/*/instances' => Http::response([
                'instances' => [['machine_id' => 'm-1', 'state' => 'running', 'started' => true,
                    'ready' => true, 'ssh_ip' => '203.0.113.7']],
            ], 200),
            'api.salad.com/*' => Http::response([
                'current_state' => ['status' => 'running', 'description' => ''],
                'networking' => ['dns' => 'ready.salad.cloud'],
            ], 200),
        ]);

        $r = app(CloudManager::class)->driver('salad')->serverStatus('sn-svc-9');

        $this->assertSame('running', $r['status']);
        $this->assertSame('203.0.113.7', $r['ipv4']);
        $this->assertNull($r['build']);
    }

    public function test_the_driver_is_registered_and_resolves(): void
    {
        $d = app(CloudManager::class)->driver('salad');

        $this->assertInstanceOf(SaladClient::class, $d);
        $this->assertSame('salad', $d->slug());
    }

    public function test_a_running_group_waits_for_a_ready_started_instance(): void
    {
        $this->configure();
        foreach ([[], ['state' => 'running', 'ready' => false, 'started' => true],
            ['state' => 'running', 'ready' => true, 'started' => false],
            ['state' => 'starting', 'ready' => true, 'started' => true]] as $node) {
            Http::fake([
                'api.salad.com/*/instances' => Http::response(['instances' => $node ? [$node] : []]),
                'api.salad.com/*' => Http::response(['current_state' => ['status' => 'running'],
                    'networking' => ['dns' => 'ready.salad.cloud']]),
            ]);
            $this->assertSame('building', app(SaladClient::class)->serverStatus('sn-svc-9')['status']);
        }
    }

    public function test_readiness_is_checked_beyond_the_first_instance_with_an_ip(): void
    {
        $this->configure();
        Http::fake([
            'api.salad.com/*/instances' => Http::response(['instances' => [
                ['state' => 'starting', 'ready' => false, 'started' => false, 'ssh_ip' => '203.0.113.7'],
                ['state' => 'running', 'ready' => true, 'started' => true, 'ssh_ip' => '203.0.113.8'],
            ]]),
            'api.salad.com/*' => Http::response(['current_state' => ['status' => 'running'],
                'networking' => ['dns' => 'ready.salad.cloud']]),
        ]);
        $r = app(SaladClient::class)->serverStatus('sn-svc-9');
        $this->assertSame('running', $r['status']);
        $this->assertSame('203.0.113.8', $r['ipv4']);
        $this->assertNull($r['build']);
    }

    public function test_ready_replica_with_invalid_gateway_dns_is_not_ready(): void
    {
        $this->configure();
        Http::preventStrayRequests();
        Http::fake([
            'api.salad.com/*/instances' => Http::response(['instances' => [
                ['state' => 'running', 'started' => true, 'ready' => true],
            ]]),
            'api.salad.com/*' => Http::response(['current_state' => ['status' => 'running'],
                'networking' => ['dns' => 'not-a-provider-host.example.com', 'port' => 11434]]),
        ]);
        $result = app(SaladClient::class)->serverStatus('test-only');
        $this->assertSame('building', $result['status']);
        $this->assertNull($result['hostname']);
        $this->assertSame('gateway', $result['build']['phase']);
        $this->assertFalse(app(SaladClient::class)->gpuDeliveryState('test-only')['ready']);
    }

    public function test_failed_instance_lookup_does_not_deliver_a_running_group(): void
    {
        $this->configure();
        Http::fake([
            'api.salad.com/*/instances' => Http::response(['message' => 'Unavailable'], 503),
            'api.salad.com/*' => Http::response(['current_state' => ['status' => 'running']]),
        ]);
        $r = app(SaladClient::class)->serverStatus('sn-svc-9');
        $this->assertFalse($r['ok']);
        $this->assertSame('unknown', $r['status']);
    }

    public function test_new_comfyui_orders_get_the_full_web_ui_behind_a_jupyter_login(): void
    {
        $this->configure();
        $this->seedPlan();
        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'])]);
        $image = SaladClient::APPS['gpu-comfyui']['ref'];
        $this->assertStringStartsWith(SaladClient::COMFYUI_FULL_REPO.':', $image);
        $r = app(SaladClient::class)->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090', 'image_ref' => $image,
        ]);
        $this->assertTrue($r['ok']);
        $this->assertSame(40, strlen((string) $r['root_password']), 'The Jupyter login token is shown once like gpu-jupyter.');
        Http::assertSent(fn ($req) => data_get($req->data(), 'container.image') === $image
            && data_get($req->data(), 'networking.port') === 8888
            && data_get($req->data(), 'container.environment_variables.NOTEBOOK_ARGS') === '--ip=*'
            && data_get($req->data(), 'container.environment_variables.JUPYTER_TOKEN') === $r['root_password']
            && ! array_key_exists('command', $req->data()['container'])
            && data_get($req->data(), 'readiness_probe.http.path') === '/login'
            && data_get($req->data(), 'readiness_probe.http.port') === 8888);
    }

    public function test_the_legacy_api_comfyui_keeps_its_warmup_probes_and_routes(): void
    {
        $this->configure();
        $this->seedPlan();
        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'])]);
        $r = app(SaladClient::class)->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090',
            'image_ref' => SaladClient::COMFYUI_API_LEGACY_REF,
        ]);
        $this->assertTrue($r['ok']);
        $this->assertNull($r['root_password']);
        Http::assertSent(fn ($req) => data_get($req->data(), 'networking.port') === 3000
            && data_get($req->data(), 'container.environment_variables.HOST') === '::'
            && data_get($req->data(), 'container.environment_variables.PORT') === '3000'
            && data_get($req->data(), 'readiness_probe.http.path') === '/ready'
            && data_get($req->data(), 'readiness_probe.http.port') === 3000
            && data_get($req->data(), 'startup_probe.http.path') === '/health'
            && data_get($req->data(), 'startup_probe.failure_threshold') === 20
            && str_contains(data_get($req->data(), 'container.command.2', ''), '/workflows/sd1.5'));
    }

    public function test_full_comfyui_is_refused_on_pascal_before_allocating_a_gpu(): void
    {
        $this->configure();
        $this->seedPlan();
        \App\Models\CloudPlan::where('provider_ref', 'gc-4090')->update(['gpu_model' => 'GTX 1080 Ti (11 GB)']);
        Http::fake();
        $r = app(SaladClient::class)->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090', 'image_ref' => SaladClient::APPS['gpu-comfyui']['ref'],
        ]);
        $this->assertFalse($r['ok']);
        Http::assertNothingSent();
    }

    public function test_legacy_comfyui_is_rejected_on_blackwell_before_allocating_a_gpu(): void
    {
        $this->configure();
        $this->seedPlan();
        \App\Models\CloudPlan::where('provider_ref', 'gc-4090')->update(['gpu_model' => 'RTX 5060 Ti (16 GB)']);
        Http::fake();
        $r = app(SaladClient::class)->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090',
            'image_ref' => 'saladtechnologies/comfyui:comfy0.3.40-api1.9.0-torch2.7.1-cuda12.6-dreamshaper8',
        ]);
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('سازگار نیست', $r['message']);
        Http::assertNothingSent();
    }

    public function test_default_comfyui_runs_on_blackwell(): void
    {
        $this->configure();
        $this->seedPlan();
        \App\Models\CloudPlan::where('provider_ref', 'gc-4090')->update(['gpu_model' => 'RTX 5060 Ti (16 GB)']);
        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'])]);
        $image = SaladClient::APPS['gpu-comfyui']['ref'];
        $r = app(SaladClient::class)->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090', 'image_ref' => $image,
        ]);
        $this->assertTrue($r['ok']);
        Http::assertSent(fn ($req) => data_get($req->data(), 'container.image') === $image);
    }

    public function test_legacy_comfyui_on_an_older_gpu_keeps_its_original_entrypoint(): void
    {
        $this->configure();
        $this->seedPlan();
        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'])]);
        $image = 'saladtechnologies/comfyui:comfy0.3.40-api1.9.0-torch2.7.1-cuda12.6-dreamshaper8';
        $r = app(SaladClient::class)->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090', 'image_ref' => $image,
        ]);
        $this->assertTrue($r['ok']);
        Http::assertSent(fn ($req) => data_get($req->data(), 'container.image') === $image
            && ! array_key_exists('command', $req->data()['container'])
            && data_get($req->data(), 'networking.port') === 3000);
    }

    /**
     * ⚠️ کلیدِ تنها کافی نیست — هر مسیرِ این API نامِ سازمان را در خودش دارد.
     * بی‌این شرط، درایور «تنظیم‌شده» اعلام می‌شد و هر تماس ۴۰۴ می‌گرفت.
     */
    public function test_a_key_without_an_organisation_is_not_configured(): void
    {
        Setting::putSecret('salad_api_key', 'k-test');

        $this->assertFalse(app(CloudManager::class)->driver('salad')->isConfigured());

        Setting::put('salad_org', 'servernet');

        $this->assertTrue(app(CloudManager::class)->driver('salad')->isConfigured());
    }

    /** GPU tariffs already bundle CPU and RAM; legacy settings must not duplicate them. */
    public function test_gpu_tariff_already_includes_cpu_and_ram(): void
    {
        $this->configure();
        Setting::put('salad_priority', 'high');
        $this->fakeClasses([$this->gpuClass()]);

        Setting::put('salad_vcpu_usd_hour', '1');
        Setting::put('salad_ram_gb_usd_hour', '1');

        $plans = app(CloudManager::class)->driver('salad')->fetchCatalog()['plans'];

        $this->assertCount(1, $plans);

        // Official GPU tariffs include vCPU and RAM; do not add them twice.
        $gpuOnly = $this->eurCentsFor(0.500);
        $withAll = $plans[0]['cost_eur_cents'];

        $this->assertSame($gpuOnly, $withAll);
    }

    /**
     * 🔴 کارمزدِ انتقالِ ارز روی **بهایِ تمام‌شده** می‌نشیند، نه روی قیمتِ فروش.
     *
     * دلاری که واقعاً به حسابِ زیرساخت می‌رسد گران‌تر از نرخِ اسمیِ بازار تمام
     * می‌شود (کارمزدِ حواله، اسپردِ صرافی). تا امروز این تکه هیچ‌جا حساب نمی‌شد،
     * پس حاشیهٔ سودِ واقعی از آنچه فکر می‌کردیم کمتر بود.
     *
     * ⚠️ جای نشستنش تستِ جدایی می‌خواهد: اگر روی قیمتِ فروش بنشیند، کارمزد از
     * جیبِ حاشیه می‌رود و در گزارشِ مالی نامرئی می‌مانَد.
     */
    public function test_the_fx_transfer_fee_raises_the_cost_basis(): void
    {
        $this->configure();
        Setting::put('salad_priority', 'high');
        $this->fakeClasses([$this->gpuClass()]);

        $without = app(CloudManager::class)->driver('salad')->fetchCatalog()['plans'][0]['cost_eur_cents'];

        Setting::put('pricing_fx_fee_pct', '10');
        app()->forgetInstance(CloudManager::class);

        $with = app(CloudManager::class)->driver('salad')->fetchCatalog()['plans'][0]['cost_eur_cents'];

        $this->assertGreaterThan($without, $with, 'کارمزد به بهایِ تمام‌شده اضافه نشد.');

        // ۱۰٪ یعنی حدودِ ۱۰٪ — نه دو برابر، نه بی‌اثر.
        $this->assertEqualsWithDelta($without * 1.10, $with, max(2, $without * 0.005));
    }

    /**
     * ⚠️ پیش‌فرض **صفر** است، نه عددِ حدسی: کارمزدِ هر مسیر فرق دارد و حدسِ ما
     * به‌جای مدیر یعنی قیمتی که هیچ‌کس نمی‌داند از کجا آمده.
     */
    public function test_no_fee_is_assumed_when_the_setting_is_empty(): void
    {
        $this->configure();
        Setting::put('salad_priority', 'high');
        Setting::put('pricing_fx_fee_pct', null);
        $this->fakeClasses([$this->gpuClass()]);

        $plan = app(CloudManager::class)->driver('salad')->fetchCatalog()['plans'][0];

        // بی‌کارمزد، عدد باید دقیقاً همان زنجیرهٔ خام باشد
        $raw = 0.500;

        $this->assertSame($this->eurCentsFor($raw), $plan['cost_eur_cents']);
    }

    /** کمکی: همان زنجیرهٔ تبدیلِ درایور، برای ادعای نسبی */
    private function eurCentsFor(float $usdHour): int
    {
        // ⚠️ همان زنجیرهٔ درایور: **اول** نرخِ دستی، بعد زنده. اگر این‌جا مستقیم
        // نرخِ زنده خوانده شود، در تست صفر می‌دهد و ادعا بی‌معنا می‌شود — همان
        // ناهماهنگیِ فیکسچر که یک بار همین‌جا رخ داد.
        $usdToman = (int) (Setting::get('pricing_usd_rate_override', '0') ?: 0);

        if ($usdToman <= 0) {
            $usdToman = (int) (app(\App\Services\ExchangeRate::class)->toToman('USD') ?? 0);
        }
        $eurToman = (int) app(\App\Services\Cloud\CloudPricing::class)->eurToToman();

        if ($usdToman <= 0 || $eurToman <= 0) {
            return 0;
        }

        return (int) round((($usdHour * SaladClient::HOURS_PER_MONTH * $usdToman) / $eurToman) * 100);
    }

    /**
     * 🔴 دو کارتِ کاملاً متفاوت با vCPU/رم/دیسکِ یکسان نباید یک اسلاگ بگیرند.
     *
     * اسلاگ کلیدِ گروه‌بندیِ `offers()` است و `bestForSlug()` **ارزان‌ترین** را
     * برمی‌دارد ⇒ مشتری پولِ کارتِ گران را می‌داد و کارتِ ارزان تحویل می‌گرفت.
     * همان تلهٔ ثبت‌شدهٔ «ARM و x86 با اسلاگِ یکسان»، این‌بار روی پول.
     */
    public function test_two_different_gpus_never_collapse_into_one_offer(): void
    {
        $a = CloudNaming::planSlug(8, 30720, 100, 'global-gpu', 'shared', 'RTX 4090', 1);
        $b = CloudNaming::planSlug(8, 30720, 100, 'global-gpu', 'shared', 'H100', 1);

        $this->assertNotSame($a, $b, 'دو کارتِ متفاوت اسلاگِ یکسان گرفتند.');
    }

    /**
     * 🔴 گاردِ اسلاگ باید در **مسیرِ واقعی** اجرا شود، نه فقط وقتی تست تابع را
     * مستقیم صدا می‌زند.
     *
     * افزودنِ پارامتر به `planSlug()` کافی نبود: `CloudCatalogSync` آن را پاس
     * نمی‌داد، پس دو کارتِ متفاوت باز هم یک اسلاگ می‌گرفتند و تستِ بالا سبز
     * می‌مانْد در حالی که پروداکشن خراب بود. همان تلهٔ ثبت‌شده — تستی که خودش
     * تابع را صدا می‌زند، سیم‌کشی را نمی‌سنجد.
     *
     * پس این تست از **بیرون** می‌رود: کاتالوگ را می‌سازد و روی ردیف‌های
     * ذخیره‌شده در دیتابیس ادعا می‌کند.
     */
    public function test_the_catalogue_sync_actually_writes_the_gpu_columns(): void
    {
        $this->configure();
        Setting::put('salad_priority', 'high');

        $this->fakeClasses([
            $this->gpuClass(),
            $this->gpuClass(['id' => 'gc-h100', 'name' => 'H100', 'prices' => [
                ['priority' => 'high', 'price' => '2.500'],
            ]]),
        ]);

        app(\App\Services\Cloud\CloudCatalogSync::class)->sync('salad');

        $rows = \App\Models\CloudPlan::where('provider', 'salad')->get();

        $this->assertCount(2, $rows, 'همگام‌ساز پلن‌های GPU را ننوشت.');

        foreach ($rows as $r) {
            $this->assertNotNull($r->gpu_model, 'ستونِ gpu_model خالی ماند — `$fillable` جا افتاده؟');
            $this->assertTrue((bool) $r->is_interruptible, 'پرچمِ قطع‌شدنی ذخیره نشد.');
        }

        // 🔴 و مهم‌ترین ادعا: دو کارتِ متفاوت **در دیتابیس** دو اسلاگ دارند.
        $this->assertCount(2, $rows->pluck('slug')->unique(),
            'دو کارتِ متفاوت در مسیرِ واقعی اسلاگِ یکسان گرفتند — گارد صدا زده نشد.');
    }

    /**
     * ⚠️ و نیمهٔ دیگر: اسلاگِ پلن‌های **بی‌GPU** باید بایت‌به‌بایت دست‌نخورده
     * بماند، وگرنه هر ردیفِ موجود دوباره‌اسلاگ می‌شود و گروه‌بندیِ امروز می‌شکند.
     */
    public function test_plans_without_a_gpu_keep_their_existing_slug(): void
    {
        $this->assertSame(
            CloudNaming::planSlug(2, 4096, 40, 'de-frankfurt'),
            CloudNaming::planSlug(2, 4096, 40, 'de-frankfurt', 'shared', null, null),
        );
    }

    /**
     * 🔴 هر پلنِ این زیرساخت **قطع‌شدنی** است، حتی در بالاترین اولویت.
     *
     * مستنداتِ خودشان صریح‌اند. اگر این پرچم دروغ بگوید، همان صفحه‌ای که سرورِ
     * پایدار می‌فروشد این را هم کنارش می‌گذارد و تعهدِ `/sla` زیرش می‌رود.
     */
    public function test_every_gpu_plan_is_flagged_interruptible(): void
    {
        $this->configure();
        Setting::put('salad_priority', 'high');
        $this->fakeClasses([$this->gpuClass()]);

        foreach (app(CloudManager::class)->driver('salad')->fetchCatalog()['plans'] as $p) {
            $this->assertTrue($p['is_interruptible'], 'پلنِ GPU «پایدار» علامت خورد.');
        }
    }

    /**
     * ⚠️ کلاسی که قیمتِ اولویتِ انتخابی را ندارد **رد** می‌شود، نه ذخیره با صفر.
     * قیمتِ صفر یعنی «رایگان» و `scopeSellable` هم بیرونش نمی‌گذارد اگر بقیه
     * پر باشد — پس فروشِ کارتِ گران به قیمتِ هیچ.
     */
    public function test_a_class_without_a_price_for_our_priority_is_skipped(): void
    {
        $this->configure();
        Setting::put('salad_priority', 'high');

        $this->fakeClasses([
            $this->gpuClass(['id' => 'gc-x', 'name' => 'RTX 3060', 'prices' => [
                ['priority' => 'batch', 'price' => '0.047'],
            ]]),
        ]);

        $out = app(CloudManager::class)->driver('salad')->fetchCatalog();

        $this->assertFalse($out['ok'], 'کلاسِ بی‌قیمت پذیرفته شد.');
        $this->assertSame([], $out['plans']);
    }

    /**
     * 🔴 فهرستِ خالیِ **موفق** یعنی «هیچ کارتی نداریم» و همگام‌ساز همهٔ پلن‌های
     * قبلی را ناموجود می‌کند. ولی خالی معمولاً یعنی «نتوانستیم بپرسیم».
     * همان قاعدهٔ ایمنیِ `CloudInventory`.
     */
    public function test_an_empty_catalogue_is_reported_as_failure_not_as_zero_cards(): void
    {
        $this->configure();
        $this->fakeClasses([]);

        $this->assertFalse(app(CloudManager::class)->driver('salad')->fetchCatalog()['ok']);
    }

    /**
     * 🔴 بی‌ایمیج، تحویل عمداً انجام **نمی‌شود**.
     *
     * کانتینری که بالا بیاید و مشتری راهی به داخلش نداشته باشد، از
     * تحویل‌نشدن بدتر است: پول رفته و سرویس بی‌فایده است.
     */
    public function test_delivery_refuses_when_no_container_image_is_configured(): void
    {
        $this->configure();
        Setting::put('salad_image', null);

        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-1'], 200)]);

        $r = app(CloudManager::class)->driver('salad')
            ->createServer(['name' => 'sn-svc-1', 'plan_ref' => 'gc-4090']);

        $this->assertFalse($r['ok']);
        $this->assertNull($r['ref']);
        Http::assertNothingSent();
    }

    /**
     * ⚠️ ۴۰۴ روی حذف = «از قبل نبود» = موفق — همان قاعدهٔ هر درایورِ دیگر.
     * بی‌آن، سرویسِ خاتمه‌یافته تا ابد در صفِ آزادسازی می‌مانْد.
     */
    public function test_deleting_an_already_gone_group_counts_as_success(): void
    {
        $this->configure();
        Http::fake(['api.salad.com/*' => Http::response(['message' => 'not found'], 404)]);

        $this->assertTrue(app(CloudManager::class)->driver('salad')->deleteServer('sn-svc-9')['ok']);
    }

    /**
     * ⚠️ شکستِ خواندنِ فهرست **صریح** برمی‌گردد، نه فهرستِ خالیِ موفق — وگرنه
     * گزارشِ موجودی می‌گوید همهٔ سرورهای مشتریان ناپدید شده‌اند.
     */
    public function test_a_failed_listing_never_looks_like_zero_servers(): void
    {
        $this->configure();
        Http::fake(['api.salad.com/*' => Http::response(['message' => 'bad key'], 401)]);

        $r = app(CloudManager::class)->driver('salad')->listServers();

        $this->assertFalse($r['ok']);
        $this->assertSame([], $r['servers']);
    }

    /**
     * ⚠️ آنچه این زیرساخت **ندارد** باید صریح false باشد تا رابطِ کاربری
     * دکمهٔ بی‌فایده نسازد و فروشگاه چیزی نفروشد که تحویلش ممکن نیست.
     */
    public function test_capabilities_admit_what_this_provider_cannot_do(): void
    {
        $caps = app(CloudManager::class)->driver('salad')->capabilities();

        foreach (['rebuild', 'reset_password', 'resize', 'console', 'extra_ip', 'ssh_key'] as $k) {
            $this->assertFalse($caps[$k], "توانایی «{$k}» را دارد ادعا می‌کند در حالی که ندارد.");
        }
    }

    /**
     * ⚠️ پیامِ خطا هرگز نباید خودِ کلید را حمل کند — این متن تا لاگ و پنل
     * می‌رود. استثنای شبکه فقط با **نامِ کلاس** گزارش می‌شود.
     */
    public function test_a_transport_failure_never_leaks_the_api_key(): void
    {
        $this->configure();
        Http::fake(fn () => throw new \RuntimeException('connect failed for key k-test'));

        $msg = app(CloudManager::class)->driver('salad')->listServers()['message'];

        $this->assertStringNotContainsString('k-test', $msg);
    }
    /**
     * 🔴 نامِ **پروژه** باید در آزمونِ اتصال سنجیده شود، نه سرِ اولین سفارش.
     *
     * تماسِ `gpu-classes` فقط کلید و **سازمان** را می‌سنجد؛ نامِ پروژه تنها در
     * مسیرِ ساختِ کانتینر ظاهر می‌شود. اگر آزمون آن را نبیند، یک غلطِ تایپی در
     * فرمِ تنظیمات تا لحظه‌ای پنهان می‌مانَد که پولِ مشتری گرفته شده و تحویل
     * شکست می‌خورد — همان الگوی «محافظی که در بدترین لحظه امتحان می‌شود».
     */
    public function test_a_wrong_project_name_fails_the_connection_test(): void
    {
        $this->configure();

        Http::fake([
            // سازمان درست است
            'api.salad.com/api/public/organizations/servernet/gpu-classes'
                => Http::response(['items' => [$this->gpuClass()]], 200),
            // ولی پروژه وجود ندارد
            'api.salad.com/api/public/organizations/servernet/projects/*'
                => Http::response(['message' => 'not found'], 404),
        ]);

        $r = app(SaladClient::class)->testConnection();

        $this->assertFalse($r['ok'], 'پروژهٔ ناموجود «اتصالِ برقرار» گزارش شد.');
        $this->assertStringContainsString('پروژه', $r['message'],
            'پیام نمی‌گوید مشکل از پروژه است — مدیر دنبالِ کلید و سازمان می‌گردد.');
    }

    /** وقتی هر دو درست‌اند، آزمون سبز است و هر دو تماس زده شده */
    public function test_the_connection_test_checks_both_org_and_project(): void
    {
        $this->configure();

        Http::fake([
            'api.salad.com/api/public/organizations/servernet/gpu-classes'
                => Http::response(['items' => [$this->gpuClass()]], 200),
            'api.salad.com/api/public/organizations/servernet/projects/prod/containers'
                => Http::response(['items' => []], 200),
        ]);

        $r = app(SaladClient::class)->testConnection();

        $this->assertTrue($r['ok'], $r['message']);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/gpu-classes'));
        Http::assertSent(fn ($req) => str_contains($req->url(), '/projects/prod/containers'));
    }

    /** پلنی که createServer لازم دارد (درایور مشخصات را از کاتالوگ می‌خوانَد) */
    private function seedPlan(): void
    {
        \App\Models\CloudLocation::firstOrCreate(
            ['code' => 'global-gpu'],
            ['country' => 'XX', 'is_active' => true, 'sort' => 1],
        );
        \App\Models\CloudPlan::create([
            'provider' => 'salad', 'provider_ref' => 'gc-4090',
            'provider_location' => 'global', 'location_code' => 'global-gpu',
            'public_name' => 'RTX 4090', 'slug' => 'cv-8c-30g-100d-global-gpu-rtx-4090',
            'vcpu' => 8, 'ram_mb' => 30720, 'disk_gb' => 100, 'disk_type' => 'ssd',
            'traffic_gb' => 0, 'cpu_kind' => 'shared', 'arch' => 'x86',
            'cost_eur_cents' => 400, 'price_eur_cents' => 600, 'price_irt' => 720000,
            'is_active' => true, 'in_stock' => true,
            'gpu_model' => 'RTX 4090', 'gpu_count' => 1, 'is_interruptible' => true,
        ]);
    }

    /**
     * 🔴 انتخابِ فروشگاه (image_ref) باید بر تنظیمِ سراسری بچربد.
     *
     * پیش از این درایور فقط تنظیمِ مدیر را می‌خواند و انتخابِ مشتری بی‌صدا
     * دور ریخته می‌شد — مشتری Jupyter می‌خرید و Ollama تحویل می‌گرفت.
     */
    public function test_the_customer_chosen_image_beats_the_global_setting(): void
    {
        $this->configure();
        $this->seedPlan();
        Setting::put('salad_image', 'admin/global:latest');

        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'], 200)]);

        $chosen = app(SaladClient::class)->apps()['gpu-ollama']['ref'];

        $r = app(CloudManager::class)->driver('salad')->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090', 'image_ref' => $chosen,
        ]);

        $this->assertTrue($r['ok'], $r['message']);
        Http::assertSent(fn ($req) => data_get($req->data(), 'container.image') === $chosen);
    }

    /**
     * 🔴 دروازه باید با **پورتِ همان برنامه** روشن شود، وگرنه کانتینر بالا
     * می‌آید، GPU مصرف می‌کند و مشتری هیچ نشانی‌ای ندارد — تحویلِ «موفق».
     *
     * auth هم باید false باشد: authِ زیرساخت فقط کلیدِ کلِ حسابِ ما را
     * می‌پذیرد و دادنی به مشتری نیست.
     */
    public function test_the_gateway_opens_on_the_apps_own_port(): void
    {
        $this->configure();
        $this->seedPlan();

        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'], 200)]);

        app(CloudManager::class)->driver('salad')->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090',
            'image_ref' => SaladClient::APPS['gpu-ollama']['ref'],
        ]);

        Http::assertSent(function ($req) {
            $n = data_get($req->data(), 'networking');

            return is_array($n) && $n['port'] === 11434
                && $n['protocol'] === 'http' && $n['auth'] === false;
        });
    }

    /**
     * ⚠️ ایمیجِ ناشناخته (دلخواهِ مدیر) دروازه **نمی‌گیرد** — پورتش را
     * نمی‌دانیم و پورتِ حدسی همان خرابیِ خاموش است از درِ دیگر.
     */
    public function test_an_unknown_image_gets_no_gateway(): void
    {
        $this->configure();
        $this->seedPlan();
        Setting::put('salad_image', 'customer/own-image:v1');

        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'], 200)]);

        app(CloudManager::class)->driver('salad')
            ->createServer(['name' => 'sn-svc-9', 'plan_ref' => 'gc-4090']);

        Http::assertSent(fn ($req) => ! array_key_exists('networking', $req->data()));
    }

    /**
     * 🔴 برنامه‌ای که توکن می‌فهمد (Jupyter) باید توکنِ **اختصاصی** بگیرد و
     * همان توکن به‌عنوانِ root_password برگردد تا پنل یک بار نشانش دهد.
     * بی‌این، نشانیِ عمومیِ بی‌قفل یعنی GPUِ پولیِ مشتری در دستِ هر رهگذر.
     */
    public function test_jupyter_gets_a_per_customer_token(): void
    {
        $this->configure();
        $this->seedPlan();

        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'], 200)]);

        $r = app(CloudManager::class)->driver('salad')->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090',
            'image_ref' => SaladClient::APPS['gpu-jupyter']['ref'],
        ]);

        $this->assertTrue($r['ok'], $r['message']);
        $this->assertNotNull($r['root_password'], 'توکن به پنل برنگشت — مشتری هرگز نمی‌بیندش.');

        Http::assertSent(function ($req) use ($r) {
            $env = data_get($req->data(), 'container.environment_variables', []);

            return ($env['JUPYTER_TOKEN'] ?? null) === $r['root_password']
                && ($env['NOTEBOOK_ARGS'] ?? '') !== '';
        });
    }

    /**
     * ⚠️ ایمیجِ خامِ Ollama پشتِ دروازهٔ IPv6 بی‌صدا جواب نمی‌دهد؛ درایور
     * باید OLLAMA_HOST='::' را خودش تزریق کند (کاری که entrypointِ دستورِ
     * رسمیِ زیرساخت می‌کند).
     */
    public function test_ollama_gets_the_ipv6_binding_it_needs(): void
    {
        $this->configure();
        $this->seedPlan();

        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'], 200)]);

        app(CloudManager::class)->driver('salad')->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090',
            'image_ref' => SaladClient::APPS['gpu-ollama']['ref'],
        ]);

        Http::assertSent(fn ($req) => data_get($req->data(),
            'container.environment_variables.OLLAMA_HOST') === '[::]:11434');
    }

    /**
     * 🔴 entrypointِ ایمیج بی‌`OLLAMA_MODEL_NAME` با exit 1 بیرون می‌زند و کانتینر
     * هرگز آماده نمی‌شود (رخدادِ مهر ۱۴۰۵ — سرورِ آزمایشی ۸۸ ساعت «در حالِ ساخت»).
     * ادعا روی **بدنه‌ای است که واقعاً به زیرساخت می‌رود**، نه روی ثابت.
     */
    public function test_ollama_gets_the_model_its_entrypoint_requires(): void
    {
        $this->configure();
        $this->seedPlan();

        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'], 200)]);

        app(CloudManager::class)->driver('salad')->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090',
            'image_ref' => app(SaladClient::class)->apps()['gpu-ollama']['ref'],
        ]);

        Http::assertSent(fn ($req) => data_get($req->data(),
            'container.environment_variables.OLLAMA_MODEL_NAME') === SaladClient::OLLAMA_PRELOAD_MODEL);
        $this->assertNotSame('', trim(SaladClient::OLLAMA_PRELOAD_MODEL));
    }

    /** کاتالوگ برنامه‌های آماده را به‌عنوانِ ایمیجِ kind=app برمی‌گرداند */
    public function test_the_catalogue_ships_the_app_images(): void
    {
        $this->configure();
        $this->fakeClasses([$this->gpuClass()]);

        $r = app(CloudManager::class)->driver('salad')->fetchCatalog();

        $this->assertTrue($r['ok']);
        $keys = array_column($r['images'], 'key');
        $this->assertContains('gpu-ollama', $keys);
        $this->assertContains('gpu-jupyter', $keys);

        foreach ($r['images'] as $img) {
            $this->assertSame('app', $img['kind']);
        }
    }

    /**
     * 🔴 هر رشتهٔ کاتالوگ باید در ستونش **جا شود**.
     *
     * ستونِ country دو حرفیِ ISO است؛ درایور یک بار متنِ فارسی در آن گذاشت.
     * SQLiteِ محلی طول را چک نمی‌کند و MariaDBِ پروداکشن سینک را کشت
     * (Data too long for column). این تست طول‌ها را روی خودِ خروجیِ درایور
     * می‌سنجد تا شکاف SQLite/MariaDB دیگر پنهانش نکند.
     */
    public function test_catalogue_strings_fit_their_database_columns(): void
    {
        $this->configure();
        $this->fakeClasses([$this->gpuClass()]);

        $r = app(CloudManager::class)->driver('salad')->fetchCatalog();

        $this->assertTrue($r['ok']);

        foreach ($r['locations'] as $loc) {
            $this->assertLessThanOrEqual(2, mb_strlen((string) $loc['country']),
                'country باید کدِ ISOِ دوحرفی باشد، نه متن: '.$loc['country']);
            $this->assertLessThanOrEqual(32, mb_strlen((string) $loc['code']));
        }

        foreach ($r['images'] as $img) {
            $this->assertLessThanOrEqual(96, mb_strlen((string) $img['provider_ref']));
            $this->assertLessThanOrEqual(64, mb_strlen((string) $img['key']));
            $this->assertLessThanOrEqual(96, mb_strlen((string) $img['label']));
        }

        foreach ($r['plans'] as $plan) {
            // slug و public_name را سینک می‌سازد؛ درایور name و ref می‌دهد
            $this->assertLessThanOrEqual(64, mb_strlen((string) $plan['name']));
            $this->assertLessThanOrEqual(96, mb_strlen((string) $plan['provider_ref']));
        }
    }

    /** برچسبِ «شبکهٔ توزیع‌شده» از نقشهٔ کشورها می‌آید، نه از ستونِ country */
    public function test_the_distributed_network_label_still_renders(): void
    {
        $loc = new \App\Models\CloudLocation(['code' => 'global-gpu', 'country' => 'XX']);

        $this->assertStringContainsString('توزیع', $loc->label('fa'));
        $this->assertSame('🌐', $loc->flagEmoji());
    }

    // ═══════ سه قفل از خرابیِ واقعیِ سرویسِ #۶۲ (کدِ ۴۰۰ روی پروداکشن) ═══════

    /**
     * 🔴 کلاسِ بی‌مشخصات (اسپک صفر را مجاز می‌داند و پاسخِ واقعی همین بود)
     * نباید پلنِ «۱ هسته/۱ گیگ» بسازد — clampِ پیش از گارد همین را ساخت و
     * CV-1-1ِ قلابی روی /gpu فروخته شد.
     */
    public function test_a_class_without_limits_gets_sellable_defaults_not_one_core(): void
    {
        $this->configure();
        $this->fakeClasses([$this->gpuClass([
            'max_vcpu' => 0, 'max_ram' => 0, 'max_storage' => 0,
        ])]);

        $r = app(CloudManager::class)->driver('salad')->fetchCatalog();

        $this->assertTrue($r['ok']);
        $plan = $r['plans'][0];

        $this->assertSame(SaladClient::DEFAULT_VCPU, $plan['vcpu']);
        $this->assertSame(SaladClient::DEFAULT_RAM_MB, $plan['ram_mb']);
        $this->assertSame(SaladClient::DEFAULT_DISK_GB, $plan['disk_gb']);
    }

    /**
     * 🔴 storage_amount باید بر پایهٔ GiB برود و هرگز زیرِ کمینهٔ API نیفتد.
     * ضریبِ ده‌دهی برای دیسکِ کوچک زیرِ 1073741824 می‌افتاد ⇒ کدِ ۴۰۰.
     */
    public function test_storage_bytes_use_gib_and_never_fall_below_the_api_minimum(): void
    {
        $this->configure();
        $this->seedPlan();
        \App\Models\CloudPlan::query()->update(['disk_gb' => 1]);

        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'], 200)]);

        app(CloudManager::class)->driver('salad')->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090',
            'image_ref' => SaladClient::APPS['gpu-ollama']['ref'],
        ]);

        Http::assertSent(function ($req) {
            $bytes = (int) data_get($req->data(), 'container.resources.storage_amount', 0);

            return $bytes === SaladClient::GIB && $bytes >= 1_073_741_824;
        });
    }

    /**
     * 🔴 پیامِ ۴۰۰ باید از بدنهٔ problem+json بیرون بیاید، نه «خطای زیرساخت
     * (کدِ 400)»ِ کور — عیب‌یابیِ پروداکشن با پیامِ تخت یک روز طول کشید.
     */
    public function test_a_problem_json_error_surfaces_its_real_reason(): void
    {
        $this->configure();
        $this->seedPlan();

        Http::fake(['api.salad.com/*' => Http::response([
            'title' => 'Validation failed',
            'errors' => ['storage_amount' => ['must be at least 1073741824']],
        ], 400)]);

        $r = app(CloudManager::class)->driver('salad')->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090',
            'image_ref' => SaladClient::APPS['gpu-ollama']['ref'],
        ]);

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('Validation failed', $r['message']);
        $this->assertStringContainsString('1073741824', $r['message']);
    }

    /**
     * 🔴 کارتِ AMD با برنامه‌های CUDA فروخته نمی‌شود.
     *
     * هر سه برنامهٔ آماده بیلدِ CUDAاند و مستنداتِ زیرساخت صریح است که ایمیجِ
     * CUDA روی GPUِ AMD کار نمی‌کند: Ollama روی CPU می‌رود، ComfyUI کرش می‌کند،
     * Jupyter بی‌GPU سالم به‌نظر می‌رسد — و تحویل «موفق» ثبت می‌شد.
     *
     * ⚠️ ادعا روی **ردیف‌های نوشته‌شده در دیتابیس** است، نه روی تابعِ تشخیص.
     *    نسخهٔ اولِ همین اصلاح `\b` را به‌صورتِ کاراکترِ backspace نوشته بود؛
     *    تشخیص همیشه false می‌داد و اصلاح بی‌صدا هیچ کاری نمی‌کرد.
     */
    public function test_amd_cards_are_never_put_on_sale(): void
    {
        $this->configure();
        Setting::put('salad_priority', 'high');

        $this->fakeClasses([
            $this->gpuClass(),
            $this->gpuClass(['id' => 'gc-amd-xtx', 'name' => 'AMD RX 7900 XTX (24GB)']),
            $this->gpuClass(['id' => 'gc-amd-9060', 'name' => 'AMD RX 9060 XT (16GB)']),
        ]);

        app(\App\Services\Cloud\CloudCatalogSync::class)->sync('salad');

        $models = \App\Models\CloudPlan::where('provider', 'salad')->where('is_active', true)->pluck('gpu_model')->all();

        $this->assertSame(['RTX 4090'], $models,
            'پلنِ AMD به فروشگاه رفت؛ برنامه‌های آماده فقط CUDAاند و روی آن کار نمی‌کنند.');
    }

    /** پلنِ AMDِ ازقبل‌فروشی با همان سینکِ بعدی از فروشگاه بیرون می‌رود */
    public function test_an_amd_plan_already_on_sale_is_withdrawn_by_the_next_sync(): void
    {
        $this->configure();
        Setting::put('salad_priority', 'high');

        \App\Models\CloudLocation::firstOrCreate(['code' => 'global-gpu'], ['country' => 'XX', 'is_active' => true]);
        $amd = \App\Models\CloudPlan::create([
            'provider' => 'salad', 'provider_ref' => 'gc-amd-xtx', 'provider_location' => 'global',
            'location_code' => 'global-gpu', 'public_name' => 'AMD RX 7900 XTX',
            'slug' => 'cv-8c-30g-150d-global-gpu-amd-rx-7900-xtx-24gb', 'vcpu' => 8, 'ram_mb' => 30720,
            'disk_gb' => 150, 'disk_type' => 'ssd', 'traffic_gb' => 0, 'cpu_kind' => 'shared', 'arch' => 'x86',
            'cost_eur_cents' => 400, 'price_eur_cents' => 600, 'price_irt' => 600_000,
            'is_active' => true, 'in_stock' => true,
            'gpu_model' => 'AMD RX 7900 XTX (24GB)', 'gpu_count' => 1, 'is_interruptible' => true,
        ]);

        $this->fakeClasses([
            $this->gpuClass(),
            $this->gpuClass(['id' => 'gc-amd-xtx', 'name' => 'AMD RX 7900 XTX (24GB)']),
        ]);

        app(\App\Services\Cloud\CloudCatalogSync::class)->sync('salad');

        $this->assertFalse((bool) $amd->fresh()->is_active,
            'پلنِ AMDِ فعال بعد از سینک هنوز فروخته می‌شود.');
    }

    /** کنار گذاشتن بی‌صدا نیست: مدیر در پیامِ سینک می‌بیند چرا */
    public function test_the_sync_message_says_why_amd_cards_were_left_out(): void
    {
        $this->configure();
        Setting::put('salad_priority', 'high');
        $this->fakeClasses([
            $this->gpuClass(),
            $this->gpuClass(['id' => 'gc-amd-xtx', 'name' => 'AMD RX 7900 XTX (24GB)']),
        ]);

        $msg = (string) app(CloudManager::class)->driver('salad')->fetchCatalog()['message'];

        $this->assertStringContainsString('AMD', $msg);
        $this->assertStringNotContainsString('دادهٔ ناقص', $msg,
            'کارتِ AMD به‌خاطرِ دادهٔ ناقص کنار نرفته؛ پیام باید علتِ واقعی را بگوید.');
    }

    public function test_only_amd_and_radeon_names_count_as_amd(): void
    {
        foreach (['AMD RX 7900 XTX (24GB)', 'AMD RX 9060 XT (16GB)', 'Radeon Pro W7900', 'amd rx 7800 xt'] as $n) {
            $this->assertTrue(\App\Services\Cloud\SaladClient::isAmdGpuClass($n), $n);
        }
        foreach (['RTX 4090', 'RTX 3090 (24 GB)', 'H100', 'GTX 1050 Ti (4 GB)', 'Stable Diffusion Compatible', 'RTX 5090 Ramdisk'] as $n) {
            $this->assertFalse(\App\Services\Cloud\SaladClient::isAmdGpuClass($n), $n);
        }
    }
    public function test_saved_legacy_ollama_orders_get_the_official_image_and_startup_contract(): void
    {
        $this->configure();
        $this->seedPlan();
        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'], 200)]);

        $result = app(SaladClient::class)->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090',
            'image_ref' => 'saladtechnologies/ollama:0.24.0',
        ]);

        $this->assertTrue($result['ok'], $result['message']);
        Http::assertSent(function ($req) {
            $body = $req->data();
            $command = data_get($body, 'container.command', []);
            return $req->method() === 'POST'
                && data_get($body, 'container.image') === 'ollama/ollama:0.40.17'
                && data_get($body, 'networking.port') === 11434
                && data_get($body, 'container.environment_variables.OLLAMA_HOST') === '[::]:11434'
                && array_slice($command, 0, 2) === ['/bin/sh', '-c']
                && str_contains($command[2] ?? '', 'exec ollama serve')
                && str_contains($command[2] ?? '', 'ollama run -- "$OLLAMA_MODEL_NAME"')
                && data_get($body, 'readiness_probe.exec.command') === ['test', '-f', '/tmp/ollama_model_ready'];
        });
        Http::assertNotSent(fn ($req) => $req->method() === 'PATCH');
    }

    public function test_legacy_recipe_orders_also_receive_the_approved_image(): void
    {
        $this->configure();
        $this->seedPlan();
        Http::fake(['api.salad.com/*' => Http::response(['name' => 'sn-svc-9'], 200)]);
        app(SaladClient::class)->createServer([
            'name' => 'sn-svc-9', 'plan_ref' => 'gc-4090',
            'image_ref' => 'saladtechnologies/ollama-llama3.1-recipe:1.0.0',
        ]);
        Http::assertSent(fn ($req) => data_get($req->data(), 'container.image') === 'ollama/ollama:0.40.17');
    }

}
