<?php

namespace Tests\Feature;

use App\Models\CloudImage;
use App\Models\CloudInstance;
use App\Models\CloudLocation;
use App\Models\Setting;
use App\Services\Cloud\CloudProvisioner;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * تحویلِ انتها-به-انتهای GPU — همان مسیری که «شکست در تحویل» گزارش شد.
 *
 * از فیکسچرهای CloudProvisionTest ارث می‌برد و همان CloudProvisioner واقعی را
 * می‌دواند؛ فقط HTTP جعلی است. اگر این سبز باشد، خطِ لولهٔ خودِ ما تا لحظهٔ
 * تماسِ API سالم است و شکستِ واقعی از پاسخِ زیرساخت (حساب/سهمیه/بدنه) می‌آید.
 */
class GpuDeliveryE2eTest extends CloudProvisionTest
{
    use \Tests\Support\ExercisesStoreLocales;

    public static function localizedApplications(): iterable
    {
        foreach (self::salesLocales() as $locale => [$language]) {
            foreach (self::gpuApps() as [$app, $port]) {
                yield $locale.' '.$app => [$app, $port, $language];
            }
        }
    }

    public static function gpuApps(): array
    {
        return [['gpu-comfyui', 8888], ['gpu-ollama', 11434], ['gpu-jupyter', 8888]];
    }

    public static function rejectedPurchaseCases(): array
    {
        return [['price'], ['capacity'], ['unavailable'], ['changed-form']];
    }

    #[DataProvider('rejectedPurchaseCases')]
    public function test_purchase_failure_keeps_the_wallet_and_creates_no_order(string $reason): void
    {
        [$plan, $fixture] = $this->seedGpu();
        $customer = $fixture->customer;
        $fixture->delete();
        $credit = max(100000, $plan->hourlyStartMinIrt() * 2);
        \App\Models\CreditEntry::create([
            'customer_id' => $customer->id, 'currency_code' => 'IRT', 'amount' => $credit,
            'balance_after' => $credit, 'reason' => 'topup', 'source_type' => \App\Models\Customer::class,
            'source_id' => $customer->id, 'note' => 'isolated quote fixture',
        ]);
        Http::fake(['api.salad.com/*/availability/*' => Http::response(['available_gpu_high' => 1]),
            'api.salad.com/*' => Http::response(['items' => [[
            // A high-demand flag alone is valid. A withdrawn class cannot be quoted.
            'id' => $reason === 'capacity' ? 'withdrawn-replacement' : $plan->provider_ref,
            'is_high_demand' => false,
            'prices' => [['priority' => 'high', 'price' => $reason === 'price' ? '99' : '0.001']],
        ]]], $reason === 'unavailable' ? 503 : 200)]);
        $this->actingAs($customer, 'customer')->post(route('account.cloud.store.place'), [
            'location' => 'global-gpu', 'plan' => $plan->slug, 'image' => 'gpu-ollama',
            'cycle' => 'monthly', 'billing_mode' => 'hourly',
            'gpu_request_key' => str_repeat('r', 40),
            'quoted_hourly_irt' => $reason === 'changed-form' ? $plan->hourlyIrt() - 100 : $plan->hourlyIrt(),
        ])->assertRedirect()->assertSessionHasErrors('plan');
        $this->assertSame($credit, $customer->creditBalance('IRT'));
        $this->assertSame(0, \App\Models\Service::where('customer_id', $customer->id)->count());
        $this->assertSame(0, \App\Models\CreditEntry::where('customer_id', $customer->id)->where('amount', '<', 0)->count());
    }

    #[DataProvider('localizedApplications')]
    public function test_paid_checkout_runs_the_queue_and_delivers_each_gpu_application(string $key, int $port, string $language): void
    {
        [$plan, $fixture] = $this->seedGpu();
        $customer = $fixture->customer;
        $fixture->delete();
        CloudImage::updateOrCreate(['provider' => 'salad', 'key' => $key], [
            'provider_ref' => app(\App\Services\Cloud\SaladClient::class)->apps()[$key]['ref'],
            'kind' => 'app', 'family' => $key, 'label' => $key, 'arch' => 'x86', 'is_active' => true,
        ]);
        $credit = max(100000, $plan->hourlyStartMinIrt() * 2);
        \App\Models\CreditEntry::create([
            'customer_id' => $customer->id, 'currency_code' => 'IRT', 'amount' => $credit,
            'balance_after' => $credit, 'reason' => 'topup', 'source_type' => \App\Models\Customer::class,
            'source_id' => $customer->id, 'note' => 'isolated checkout fixture',
        ]);
        $ready = false;
        $creates = 0;
        $sent = null;
        Http::fake(function ($request) use (&$ready, &$creates, &$sent) {
            if (str_contains($request->url(), '/availability/')) {
                return Http::response(['available_gpu_high' => 2]);
            }
            if (str_ends_with($request->url(), '/gpu-classes')) {
                return Http::response(['items' => [[
                    'id' => 'a1b2c3d4-0000-0000-0000-000000000001',
                    'is_high_demand' => false,
                    'prices' => [['priority' => 'high', 'price' => '0.001']],
                ]]]);
            }
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/containers')) {
                $creates++;
                $sent = $request->data();
                return Http::response(['name' => $sent['name']], 201);
            }
            if (str_ends_with($request->url(), '/instances')) {
                return Http::response(['instances' => [['state' => 'running', 'started' => true, 'ready' => $ready]]]);
            }
            return Http::response(['current_state' => ['status' => 'running'], 'networking' => ['dns' => 'checkout.salad.cloud']]);
        });
        $this->actingAs($customer, 'customer');
        $action = $this->orderFormAction($language, [
            'location' => 'global-gpu', 'plan' => $plan->slug,
        ]);
        $this->post($action, [
            'location' => 'global-gpu', 'plan' => $plan->slug, 'image' => $key,
            'gpu_request_key' => str_repeat('z', 40), 'quoted_hourly_irt' => $plan->hourlyIrt(),
            'cycle' => 'monthly', 'billing_mode' => 'hourly',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $service = \App\Models\Service::where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame(\App\Services\Cloud\GpuCapacityOrders::WAIT, $service->provision_status);
        $this->assertSame('awaiting_provision', $service->status);
        $this->assertSame($credit, $customer->creditBalance('IRT'));
        $this->artisan('cloud:advance-gpu-capacity')->assertSuccessful();
        $this->assertSame('pending', $service->fresh()->provision_status);
        $this->assertSame(0, $creates);
        $this->artisan('provision:run')->assertSuccessful();
        $this->assertSame(1, $creates);
        $this->assertSame($port, data_get($sent, 'networking.port'));
        $this->getJson(route('account.cloud.status', $service))->assertOk()->assertJson(['ready' => false]);
        $ready = true;
        // Customer polls run every 30 seconds; expire the 20-second provider cache.
        $this->assertSame($credit, $customer->creditBalance('IRT'));
        $this->travel(30)->seconds();
        $this->artisan('cloud:advance-gpu-capacity')->assertSuccessful();
        $this->assertSame($credit - $plan->hourlyIrt(), $customer->creditBalance('IRT'));
        app(CloudProvisioner::class)->syncInstances();
        $this->getJson(route('account.cloud.status', $service))->assertOk()->assertJson(['ready' => true]);
        $page = $this->get(route('account.cloud.show', $service))->assertOk();
        if ($key === 'gpu-comfyui') {
            $instance = $service->fresh()->cloudInstance;
            $password = data_get($sent, 'container.environment_variables.JUPYTER_TOKEN');
            $this->assertNotEmpty($password);
            $this->assertSame($password, $instance->password());
            $this->assertNotSame($password, $instance->root_password_enc);
            $page->assertSee('ComfyUI · JupyterLab')->assertSee('Manager')->assertDontSee($password);
            $this->postJson(route('account.cloud.reveal', $service), ['workspace' => 'launch'])
                ->assertOk()->assertExactJson(['password' => $password,
                    'url' => 'https://g-checkout.servernet.cloud/lab?sn_token='.$instance->accessToken()]);
        }
        $this->assertTrue($service->fresh()->cloudInstance->isDelivered());
        $this->assertSame('checkout.salad.cloud', $service->fresh()->cloudInstance->hostname);
        $this->assertSame('g-checkout.servernet.cloud', $service->fresh()->cloudInstance->accessHost());
        if ($key === 'gpu-comfyui') {
            $this->assertSame('g-checkout.servernet.cloud', $service->fresh()->domain);
        }
        $this->artisan('provision:run')->assertSuccessful();
        $this->assertSame(1, $creates, 'Repeating the scheduler must not allocate a second GPU.');
    }

    public function test_customer_status_poll_saves_the_gateway_before_claiming_delivery(): void
    {
        [$plan, $service] = $this->seedGpu();
        Http::fake(function ($request) {
            if ($request->method() === 'POST') {
                return Http::response(['name' => 'sn-gpu-poll'], 201);
            }
            if (str_ends_with($request->url(), '/instances')) {
                return Http::response(['instances' => [['state' => 'running', 'started' => true, 'ready' => true]]]);
            }
            return Http::response(['current_state' => ['status' => 'running'], 'networking' => ['dns' => 'poll.salad.cloud']]);
        });
        $this->assertTrue(app(CloudProvisioner::class)->provision($service));
        $service->refresh()->cloudInstance->update(['hostname' => 'sn-gpu-poll', 'ipv4' => null]);
        $this->actingAs($service->customer, 'customer')->getJson(route('account.cloud.status', $service))
            ->assertOk()->assertJson(['ready' => true, 'stage' => 'ready']);
        $this->assertSame('poll.salad.cloud', $service->fresh()->cloudInstance->hostname);
    }

    #[DataProvider('gpuApps')]
    public function test_every_gpu_app_waits_for_readiness_and_delivers_without_an_ssh_ip(string $key, int $port): void
    {
        [$plan, $service] = $this->seedGpu();
        $ref = app(\App\Services\Cloud\SaladClient::class)->apps()[$key]['ref'];
        CloudImage::firstOrCreate(['provider' => 'salad', 'key' => $key], [
            'provider_ref' => $ref, 'kind' => 'app', 'family' => $key,
            'label' => $key, 'arch' => 'x86', 'is_active' => true,
        ]);
        $service->update(['cloud_image_key' => $key]);
        $ready = false;
        $sent = null;
        Http::fake(function ($request) use (&$ready, &$sent) {
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/containers')) {
                $sent = $request->data();
                return Http::response(['name' => $sent['name']], 201);
            }
            if (str_ends_with($request->url(), '/instances')) {
                return Http::response(['instances' => [['state' => 'running', 'started' => true, 'ready' => $ready]]]);
            }
            return Http::response(['current_state' => ['status' => 'running'], 'networking' => ['dns' => 'gpu-test.salad.cloud']]);
        });
        $this->assertTrue(app(CloudProvisioner::class)->provision($service));
        $instance = $service->fresh()->cloudInstance;
        $this->assertSame($port, data_get($sent, 'networking.port'));
        $this->assertNotEmpty($sent['readiness_probe'] ?? null);
        app(CloudProvisioner::class)->syncInstances();
        $instance->refresh();
        $this->assertFalse($instance->isDelivered());
        $this->assertNull($instance->ready_notified_at);
        $ready = true;
        app(CloudProvisioner::class)->syncInstances();
        $instance->refresh();
        $this->assertNull($instance->ipv4);
        $this->assertSame('gpu-test.salad.cloud', $instance->hostname);
        $this->assertTrue($instance->readyForNotice());
        $this->assertTrue($instance->isDelivered());
        $this->assertSame('g-gpu-test.servernet.cloud', $service->fresh()->domain);
    }

    private function seedGpu(): array
    {
        \Tests\Support\NavasanRates::store(['USD' => 90000, 'EUR' => 100000, 'USDT' => 90000]);
        app(\App\Services\Cloud\CloudPricingSnapshot::class)->publish([90000, 100000, 90000]);
        Setting::put('salad_branded_domain', 'servernet.cloud');
        Setting::putSecret('salad_gateway_secret', 'only-for-tests');
        Setting::put('salad_priority', 'high');
        Setting::putSecret('salad_api_key', 'k-test');
        Setting::put('salad_org', 'servernet');
        Setting::put('salad_project', 'prod');
        Setting::put('pricing_rate_override', '100000');
        Setting::put('pricing_usd_rate_override', '90000');

        CloudLocation::firstOrCreate(['code' => 'global-gpu'],
            ['country' => 'XX', 'is_active' => true, 'sort' => 1]);

        // همان ردیفی که cloud:sync از APPS می‌نویسد
        CloudImage::create([
            'provider' => 'salad',
            'provider_ref' => \App\Services\Cloud\SaladClient::APPS['gpu-ollama']['ref'],
            'key' => 'gpu-ollama', 'kind' => 'app', 'family' => 'gpu-ollama',
            'label' => 'Ollama', 'arch' => 'x86', 'is_active' => true,
        ]);

        $plan = $this->plan('salad', [
            'provider_ref' => 'a1b2c3d4-0000-0000-0000-000000000001',
            'provider_location' => 'global', 'location_code' => 'global-gpu',
            'public_name' => 'RTX 4090', 'slug' => 'cv-8c-30g-100d-global-gpu-rtx-4090',
            'vcpu' => 8, 'ram_mb' => 30720, 'disk_gb' => 50,
            'cost_hour_eur_micro' => 15000, 'gpu_model' => 'RTX 4090', 'gpu_count' => 1, 'is_interruptible' => true,
        ]);

        $service = $this->service($plan, [
            'cloud_image_key' => 'gpu-ollama',
            'cycle' => 'hourly',
        ]);

        return [$plan, $service];
    }

    /**
     * 🔴 مسیرِ کاملِ تحویل: سفارشِ ساعتیِ GPU با برنامهٔ انتخابی باید بدونِ
     * هیچ شکستِ درون-خطی به تماسِ ساختِ کانتینر برسد و نمونه ثبت شود.
     */
    public function test_a_gpu_order_provisions_end_to_end(): void
    {
        [$plan, $service] = $this->seedGpu();

        $sent = null;

        Http::fake(function ($request) use (&$sent) {
            $url = $request->url();

            if (str_contains($url, '/containers') && $request->method() === 'POST') {
                $sent = $request->data();

                return Http::response(['name' => $sent['name'] ?? 'sn-svc-x',
                    'current_state' => ['status' => 'pending']], 201);
            }

            // serverStatus بعد از ساخت
            if (str_contains($url, '/instances')) {
                return Http::response(['instances' => [[
                    'machine_id' => 'm-1', 'state' => 'running',
                    'ssh_ip' => '203.0.113.77', 'started' => true, 'ready' => true,
                ]]], 200);
            }

            if (str_contains($url, '/containers/')) {
                return Http::response(['name' => 'sn-svc-'.request()->id,
                    'current_state' => ['status' => 'running'],
                    'networking' => ['dns' => 'demo.salad.cloud']], 200);
            }

            return Http::response(['items' => []], 200);
        });

        $ok = app(CloudProvisioner::class)->provision($service);

        $service->refresh();
        $instance = CloudInstance::where('service_id', $service->id)->first();

        $this->assertTrue($ok, 'تحویل شکست خورد: '
            .(string) ($instance?->last_error ?? data_get($service->provision_meta, 'error', '—'))
            .' | provision_status='.$service->provision_status);

        $this->assertNotNull($sent, 'هیچ تماسِ ساختی به زیرساخت نرفت.');
        $this->assertSame(app(\App\Services\Cloud\SaladClient::class)->apps()['gpu-ollama']['ref'],
            data_get($sent, 'container.image'), 'ایمیجِ انتخابیِ مشتری فرستاده نشد.');
        $this->assertSame(11434, data_get($sent, 'networking.port'), 'دروازه با پورتِ برنامه روشن نشد.');
        $this->assertNotNull($instance);
        $this->assertNotNull($instance->provider_ref, 'شناسهٔ گروه ثبت نشد.');

        /*
        | IP این زیرساخت در پاسخِ ساخت نیست؛ بعد از تخصیصِ نمونه می‌آید و
        | کرونِ cloud:sync-instances می‌نشاندش — پس همان مسیر را می‌دوانیم.
        */
        app(CloudProvisioner::class)->syncInstances();
        $instance->refresh();

        $this->assertSame('203.0.113.77', $instance->ipv4, 'IP از سینکِ وضعیت ننشست.');
        $this->assertSame('demo.salad.cloud', $instance->hostname,
            'نشانیِ دروازه در hostname ننشست — مشتری چیزی برای وصل‌شدن ندارد.');
    }

    /**
     * 🔴 مسیرِ وضعیتِ پنل باید پیشرفتِ **واقعیِ** ساخت را رد کند: درصدِ
     * «Pulling, N%» عیناً از زیرساخت به JSON صفحه برسد. بی‌این، مشتریِ GPU
     * تا یک ساعت روی مرحلهٔ بی‌حرکتِ «در حالِ ساخت» می‌مانَد و فکر می‌کند
     * خرید خراب شده — همان تیکت‌های واقعی.
     */
    public function test_the_status_endpoint_streams_the_real_build_progress(): void
    {
        [$plan, $service] = $this->seedGpu();

        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, '/containers') && $request->method() === 'POST') {
                return Http::response(['name' => $request->data()['name'] ?? 'sn-svc-x',
                    'current_state' => ['status' => 'pending']], 201);
            }

            if (str_contains($url, '/instances')) {
                // هنوز هیچ گره‌ای تخصیص نگرفته — وسطِ فازِ pulling
                return Http::response(['instances' => []], 200);
            }

            if (str_contains($url, '/containers/')) {
                return Http::response([
                    'current_state' => ['status' => 'pending', 'description' => 'Pulling, 37% complete'],
                ], 200);
            }

            return Http::response(['items' => []], 200);
        });

        $this->assertTrue(app(CloudProvisioner::class)->provision($service));

        $this->actingAs($service->customer, 'customer')
            ->getJson(route('account.cloud.status', $service))
            ->assertOk()
            ->assertJson([
                'ready' => false,
                'stage' => 'preparing',
                'build' => ['phase' => 'pulling', 'pull_pct' => 37],
            ]);
    }
}
