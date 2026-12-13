<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Server;
use App\Models\Service;
use App\Services\Provisioning\HetznerStorageProvisioner;
use App\Services\Provisioning\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * تحویلِ فضای بکاپ/دانلود روی Storage Boxِ هتزنر.
 *
 * ادعاها روی **بدنه و آدرسِ درخواستی که واقعاً به هتزنر می‌رود** هستند، نه روی
 * «تحویل موفق بود». درسِ ثبت‌شدهٔ §۱۰٫۶: در هر دو حالت تحویل موفق است و تفاوت
 * دقیقاً همان‌جاست که تستِ سطحی نمی‌بیندش.
 *
 * ⚠️ هر تست فقط **یک بار** `Http::fake()` می‌زند — استابِ `'*'` همه‌گیر، هر
 * fakeِ بعدی را بی‌صدا بی‌اثر می‌کند (§۸).
 */
class HetznerStorageProvisioningTest extends TestCase
{
    use RefreshDatabase;

    private function server(): Server
    {
        return Server::create([
            'name' => 'فضای بکاپ هتزنر', 'type' => 'hetzner_storage',
            'hostname' => 'api.hetzner.com', 'username' => '', 'api_token' => 'hz-token',
            'status' => 'active', 'verify_tls' => true,
        ]);
    }

    private function service(Server $server, array $over = []): Service
    {
        $c = Customer::create([
            'code' => 'SN-'.random_int(100000, 999999),
            'email' => 'b'.random_int(1000, 99999).'@x.com',
            'phone' => '0912'.random_int(1000000, 9999999),
            'password' => bcrypt('x'), 'status' => 'active', 'locale' => 'fa',
        ]);

        $s = Service::create(array_merge([
            'customer_id' => $c->id, 'server_id' => $server->id,
            'name' => 'هاست بکاپ — BK-500', 'plan' => 'sn_backup_2',
            'currency_code' => 'IRT', 'price' => 530000, 'cycle' => 'monthly',
            'status' => 'active', 'provision_status' => 'pending',
        ], $over));
        \Tests\Support\NavasanRates::store(['EUR' => 100000]);
        \App\Services\Provisioning\HetznerStorageCosts::rememberCatalog(['sn_storage_box_bx11_fsn1' => [
            'type' => 'bx11', 'location' => 'fsn1', 'net_monthly_cents' => 320, 'net_setup_cents' => 0,
            'size' => 1099511627776, 'subaccounts_limit' => 100, 'snapshot_limit' => 10, 'automatic_snapshot_limit' => 10,
        ]], $server->id);
        $i = $s->invoices()->create(['customer_id' => $c->id, 'kind' => 'service', 'currency_code' => 'IRT',
            'subtotal' => $s->price, 'total' => $s->price, 'paid' => $s->price, 'status' => 'paid', 'issued_at' => now()]);
        $i->items()->create(['title' => 'backup', 'quantity' => 1, 'unit_price' => $s->price, 'line_total' => $s->price]);

        return $s;
    }

    private function typesResponse(string $monthly = '3.20')
    {
        return Http::response(['storage_box_types' => [[
            'name' => 'bx11', 'size' => 1099511627776, 'subaccounts_limit' => 100,
            'snapshot_limit' => 10, 'automatic_snapshot_limit' => 10, 'prices' => [[
                'location' => 'fsn1', 'currency' => 'EUR', 'price_monthly' => ['net' => $monthly], 'setup_fee' => ['net' => '0.00'],
            ]],
        ]], 'meta' => ['pagination' => ['last_page' => 1]]]);
    }

    public function test_a_supplier_price_rise_after_payment_blocks_the_legacy_paid_post(): void
    {
        $this->mapPlan();
        $s = $this->service($this->server());
        Http::fake(['*/storage_box_types*' => $this->typesResponse('8.00'), '*' => Http::response(['storage_boxes' => []])]);
        $this->assertFalse((new HetznerStorageProvisioner())->create($s)->ok);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'storage_box_types'));
        Http::assertNotSent(fn ($r) => $r->method() === 'POST');
        $this->assertEmpty($s->fresh()->provision_meta['hetzner_create_attempted_at'] ?? null);
    }

    public function test_an_unpaid_box_cannot_trigger_a_new_supplier_purchase(): void
    {
        $this->mapPlan();
        $s = $this->service($this->server());
        $s->invoices()->update(['status' => 'partial', 'paid' => 1]);
        Http::fake(['*' => Http::response(['storage_boxes' => []])]);
        $this->assertFalse((new HetznerStorageProvisioner())->create($s)->ok);
        Http::assertNotSent(fn ($r) => $r->method() === 'POST');
    }

    private function mapPlan(string $plan = 'sn_backup_2', string $type = 'bx11'): void
    {
        config(['provisioning.hetzner_storage.plans' => [$plan => $type]]);
    }

    private function box(array $over = []): array
    {
        return array_merge([
            'id' => 4711, 'name' => 'sn-svc-1', 'status' => 'active',
            'username' => 'u123456', 'server' => 'u123456.your-storagebox.de',
            'location' => ['name' => 'fsn1'],
            'storage_box_type' => ['name' => 'bx11'],
        ], $over);
    }

    /* ────────────── توکن: همان توکنِ سرورِ ابری کار می‌کند ────────────── */

    /**
     * اسپکِ رسمی می‌گوید توکن از «Console → Project → Security → API Tokens»
     * ساخته می‌شود — همان جایی که `hetzner_api_token` از آن آمده. پس ردیفِ
     * سرور لازم نیست نسخهٔ دومِ همان راز را نگه دارد.
     */
    public function test_it_falls_back_to_the_cloud_token_in_settings(): void
    {
        \App\Models\Setting::putSecret('hetzner_api_token', 'cloud-token');

        $server = Server::create([
            'name' => 'فضای بکاپ', 'type' => 'hetzner_storage',
            'hostname' => 'api.hetzner.com', 'username' => '', 'api_token' => null,
            'status' => 'active', 'verify_tls' => true,
        ]);

        Http::fake(['api.hetzner.com/*' => Http::response(['storage_box_types' => []], 200)]);

        (new \App\Services\Provisioning\HetznerStorageClient($server))->types();

        Http::assertSent(fn ($req) => $req->hasHeader('Authorization', 'Bearer cloud-token'));
    }

    public function test_without_any_token_it_says_so_instead_of_calling_and_getting_a_401(): void
    {
        $server = Server::create([
            'name' => 'فضای بکاپ', 'type' => 'hetzner_storage',
            'hostname' => 'api.hetzner.com', 'username' => '', 'api_token' => null,
            'status' => 'active', 'verify_tls' => true,
        ]);

        Http::fake();

        $r = (new \App\Services\Provisioning\HetznerStorageClient($server))->types();

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('ثبت نشده', $r['reason'],
            '۴۰۱ِ هتزنر آدم را دنبالِ توکنِ باطل می‌فرستد، نه دنبالِ توکنِ نبود.');
        Http::assertNothingSent();
    }

    /**
     * 🔴 رمزی که به مشتری می‌رود باید رمزِ **باکس** باشد، نه رمزی که
     * `ensureCredentials()` پیش از درایور روی سرویس گذاشته.
     *
     * آن متد برای WHM لازم است (دامنه و رمز می‌خواهد) و بی‌قیدوشرط اجرا
     * می‌شود. اگر مسیرِ پذیرش به آن رمز برگردد، مشتری رمزی می‌گیرد که روی
     * باکس کار نمی‌کند — و هیچ خطایی هیچ‌جا ثبت نمی‌شود.
     */
    public function test_the_real_box_password_is_kept_in_the_encrypted_service_column_without_raw_meta(): void
    {
        $this->mapPlan();
        $server = $this->server();
        $service = $this->service($server, ["password" => "PASSWORD-THAT-IS-NOT-THE-BOX"]);

        Http::fake([
            'api.hetzner.com/v1/storage_box_types*' => $this->typesResponse(),
            "api.hetzner.com/v1/storage_boxes?*" => Http::response(["storage_boxes" => []], 200),
            "api.hetzner.com/v1/storage_boxes"   => Http::response(["storage_box" => $this->box(["name" => "sn-svc-".$service->id])], 201),
        ]);

        $r = (new HetznerStorageProvisioner())->create($service);

        $this->assertTrue($r->ok);
        $this->assertNotSame("PASSWORD-THAT-IS-NOT-THE-BOX", $r->password);
        $this->assertSame($r->password, $service->fresh()->password);
        $this->assertArrayNotHasKey('password', (array) $service->fresh()->provision_meta,
            'رمز خام نباید در JSON متادیتا ذخیره شود.');
        $this->assertTrue((bool) ($service->fresh()->provision_meta['hetzner_password_known'] ?? false));
    }

    /* ─────────────── اقتصادِ نگاشت: حذف‌های عمدی ─────────────── */

    /**
     * 🔴 کوچک‌ترین باکسِ هتزنر ۱ ترابایت است (bx11, 3.20 €).
     *
     * BK-100 و BK-500 ارزان‌تر از بهای همان باکس فروخته می‌شوند، پس نگاشتشان
     * یعنی ضرر روی **هر** مشتری و **هر** ماه — و چون تحویل موفق است، هیچ خطایی
     * هیچ‌جا ثبت نمی‌شود. نبودشان در نگاشت یک تصمیم است، نه فراموشی.
     *
     * و پلن‌های دانلود اصلاً قابلِ تحویل نیستند: Storage Box دانلودِ عمومیِ
     * HTTP ندارد (همه‌چیزش پشتِ احراز هویت است) در حالی که صفحهٔ محصول «لینک
     * مستقیم دانلود» وعده می‌دهد — عیناً همان خرابیِ S3.
     */
    public function test_the_plans_that_cannot_be_delivered_profitably_stay_unmapped(): void
    {
        $map = (array) config("provisioning.hetzner_storage.plans");

        foreach (["sn_backup_1", "sn_backup_2"] as $plan) {
            $this->assertArrayNotHasKey($plan, $map,
                "«{$plan}» زیرِ بهای کوچک‌ترین باکسِ هتزنر فروخته می‌شود — نگاشتش یعنی ضررِ ماهانه روی هر مشتری.");
        }

        foreach (array_keys($map) as $plan) {
            $this->assertStringStartsNotWith("sn_download", $plan,
                "Storage Box دانلودِ عمومیِ HTTP ندارد؛ نگاشتِ پلنِ دانلود همان وعدهٔ بی‌پشتوانهٔ S3 را تکرار می‌کند.");
        }
    }

    /* ───────────────────────── ساختِ درست ───────────────────────── */

    public function test_it_creates_a_box_with_the_deterministic_name_on_the_right_host(): void
    {
        $this->mapPlan();
        $server = $this->server();
        $service = $this->service($server);

        Http::fake([
            'api.hetzner.com/v1/storage_box_types*' => $this->typesResponse(),
            'api.hetzner.com/v1/storage_boxes?*' => Http::response(['storage_boxes' => []], 200),
            'api.hetzner.com/v1/storage_boxes'   => Http::response(['storage_box' => $this->box(['name' => 'sn-svc-'.$service->id])], 201),
        ]);

        $r = (new HetznerStorageProvisioner())->create($service);

        $this->assertTrue($r->ok, 'تحویل باید موفق باشد: '.$r->error);
        $this->assertSame('u123456', $r->username);
        $this->assertNotEmpty($r->password);

        Http::assertSent(function ($req) use ($service) {
            if ($req->method() !== 'POST') {
                return false;
            }

            $d = $req->data();

            return str_starts_with($req->url(), 'https://api.hetzner.com/v1/storage_boxes')
                && $req->hasHeader('Authorization', 'Bearer hz-token')
                // نامِ قطعی — تنها چیزی که تلاشِ دوباره را از خریدِ دوباره جدا می‌کند
                && ($d['name'] ?? null) === 'sn-svc-'.$service->id
                && ($d['storage_box_type'] ?? null) === 'bx11'
                && ($d['location'] ?? null) === 'fsn1'
                && strlen((string) ($d['password'] ?? '')) >= 12
                && preg_match('/[!@#$%_-]/', (string) ($d['password'] ?? '')) === 1
                // بی‌این، باکس فقط از داخلِ شبکهٔ هتزنر دیده می‌شود
                && ($d['access_settings']['reachable_externally'] ?? null) === true;
        });
    }

    public function test_a_scalar_created_id_is_persisted_and_the_paid_post_is_never_repeated(): void
    {
        $this->mapPlan();
        $server = $this->server();
        $service = $this->service($server);
        $posts = 0;

        Http::fake(function ($request) use (&$posts) {
            if (str_contains($request->url(), 'storage_box_types')) return $this->typesResponse();
            if ($request->method() === 'POST') {
                $posts++;

                return Http::response([
                    'storage_box' => 672152,
                    'action' => ['id' => 991, 'status' => 'running'],
                ], 202);
            }

            return Http::response(['storage_boxes' => []], 200);
        });

        $first = (new HetznerStorageProvisioner())->create($service);
        $this->assertFalse($first->ok);
        $this->assertSame(672152, $service->fresh()->provision_meta['hetzner_box_id']);
        $this->assertSame(991, $service->fresh()->provision_meta['hetzner_pending_action']);

        $second = (new HetznerStorageProvisioner())->create($service->fresh());
        $this->assertTrue($second->manual);
        $this->assertSame(1, $posts, 'ابهام پاسخ ساخت نباید خرید پولی دوم بسازد.');
    }

    /* ─────────────── «دو بار نخر» — سه محافظ، هرکدام جدا ─────────────── */

    public function test_an_existing_box_with_the_same_name_is_adopted_instead_of_bought_again(): void
    {
        $this->mapPlan();
        $server = $this->server();
        $service = $this->service($server);

        Http::fake(function ($req) use ($service) {
            if ($req->method() === 'GET') {
                return Http::response(['storage_boxes' => [$this->box(['name' => 'sn-svc-'.$service->id])]], 200);
            }

            return Http::response(['action' => ['status' => 'success']], 200);
        });

        $r = (new HetznerStorageProvisioner())->create($service);

        $this->assertTrue($r->ok);
        $this->assertTrue($r->meta['reused'] ?? false);

        /*
        | ادعا دقیقاً «باکسِ دوم خریده نشد» است، نه «هیچ POSTی نرفت».
        | پذیرشِ باکسی که رمزش دستِ ما نیست، عمداً `reset_password` می‌زند —
        | آن POST لازم است، وگرنه مشتری باکسی دارد که هیچ‌کس رمزش را ندارد.
        */
        Http::assertNotSent(fn ($req) => $req->method() === 'POST'
            && rtrim(parse_url($req->url(), PHP_URL_PATH) ?: '', '/') === '/v1/storage_boxes');

        $this->assertNotEmpty($r->password, 'رمزِ بازیابی‌شده باید به مشتری برسد.');
    }

    /**
     * 🔴 «نپرسیدیم» هرگز «نیست» خوانده نمی‌شود.
     *
     * برخلافِ WHM که نامِ تکراری را خودش رد می‌کند، هتزنر باکسِ دوم را
     * می‌سازد و پولش را می‌گیرد. پس اگر نتوانستیم بپرسیم، **نمی‌سازیم**.
     */
    public function test_it_refuses_to_create_when_the_existence_check_could_not_be_answered(): void
    {
        $this->mapPlan();
        $server = $this->server();
        $service = $this->service($server);

        Http::fake(fn () => throw new ConnectionException('timeout'));

        $r = (new HetznerStorageProvisioner())->create($service);

        $this->assertFalse($r->ok);
        Http::assertNotSent(fn ($req) => $req->method() === 'POST');
    }

    /**
     * 🔴 تایم‌اوتِ وسطِ ساخت = ممکن است باکس ساخته شده باشد.
     *
     * همان رخدادِ zhina.shop: «نشنیدیم» را «نه گفت» خواندن یعنی به مشتری
     * می‌گوییم تحویل نشد، در حالی که اجاره‌اش از حساب ما می‌رود.
     */
    public function test_a_timeout_during_create_is_resolved_by_asking_again(): void
    {
        $this->mapPlan();
        $server = $this->server();
        $service = $this->service($server);
        $name = 'sn-svc-'.$service->id;

        $listCall = 0;

        Http::fake(function ($req) use ($name, &$listCall) {
            if (str_contains($req->url(), 'storage_box_types')) return $this->typesResponse();
            if ($req->method() === 'POST') {
                throw new ConnectionException('timeout');
            }

            $listCall++;

            // اولین پرسش: نیست. بعد از تایم‌اوت: هست.
            return Http::response([
                'storage_boxes' => $listCall === 1 ? [] : [$this->box(['name' => $name])],
            ], 200);
        });

        $r = (new HetznerStorageProvisioner())->create($service);

        $this->assertTrue($r->ok, 'باکسی که واقعاً ساخته شده نباید «ناموفق» گزارش شود.');
        $this->assertSame('u123456', $r->username);
        $this->assertNotEmpty($r->password, 'رمزِ همان تلاش باید نگه داشته شود، وگرنه مشتری راهی به باکسش ندارد.');
    }

    /* ───────────────────── نگاشتِ نبود ⇒ دستی، نه پیش‌فرض ───────────────────── */

    public function test_an_unmapped_plan_goes_to_the_manual_queue_and_never_guesses_a_type(): void
    {
        config(['provisioning.hetzner_storage.plans' => []]);
        $server = $this->server();
        $service = $this->service($server, ['plan' => 'sn_backup_9']);

        Http::fake();

        $r = (new HetznerStorageProvisioner())->create($service);

        $this->assertFalse($r->ok);
        $this->assertTrue($r->manual, 'نگاشتِ نبود باید به صفِ دستی برود، نه به یک نوعِ حدسی.');
        Http::assertNothingSent();
    }

    /* ───────────────────────── چرخهٔ عمر ───────────────────────── */

    public function test_suspend_closes_external_access_instead_of_deleting_data(): void
    {
        $server = $this->server();
        $service = $this->service($server, ['provision_meta' => ['hetzner_box_id' => 4711]]);

        $state = ['reachable_externally' => true, 'ssh_enabled' => true, 'samba_enabled' => false, 'webdav_enabled' => true];
        Http::fake(function ($req) use (&$state) {
            if ($req->method() === 'GET') return Http::response(['storage_box' => ['id' => 4711, 'access_settings' => $state]]);
            $state = $req->data();
            return Http::response(['action' => ['status' => 'running']]);
        });

        $r = (new HetznerStorageProvisioner())->suspend($service);

        $this->assertTrue($r->ok);

        Http::assertSent(function ($req) {
            return $req->method() === 'POST'
                && str_contains($req->url(), '/storage_boxes/4711/actions/update_access_settings')
                && ($req->data()['reachable_externally'] ?? null) === false;
        });

        // تعلیق نباید هیچ‌وقت DELETE بزند — دادهٔ مشتریِ بدهکار پاک نمی‌شود
        Http::assertNotSent(fn ($req) => $req->method() === 'DELETE');
    }

    public function test_invalid_or_cross_scoped_existing_snapshot_uses_normal_access_policy(): void
    {
        $server = $this->server();
        $service = $this->service($server, ['username' => 'u123456']);
        $normal = ['reachable_externally' => true, 'ssh_enabled' => true, 'samba_enabled' => false, 'webdav_enabled' => true];
        config(['provisioning.hetzner_storage.access' => $normal]);
        $original = ['driver' => 'hetzner_storage', 'hetzner_box_id' => 4711, 'host' => 'u123456.your-storagebox.de',
            'existing_storage_binding' => ['version' => 1, 'service_id' => $service->id, 'customer_id' => $service->customer_id,
                'server_id' => $server->id, 'box_id' => 4711, 'access_settings' => array_merge($normal, ['samba_enabled' => true])]];
        $state = []; $updates = [];
        Http::fake(function ($request) use (&$state, &$updates) {
            if ($request->method() === 'GET') return Http::response(['storage_box' => ['id' => 4711, 'access_settings' => $state]]);
            $updates[] = $request->data(); $state = $request->data();
            return Http::response(['action' => ['status' => 'running']]);
        });
        foreach (['driver' => 'generic', 'host' => 'u654321.your-storagebox.de',
            'existing_storage_binding.version' => 2, 'existing_storage_binding.customer_id' => $service->customer_id + 1,
            'existing_storage_binding.service_id' => $service->id + 1, 'existing_storage_binding.server_id' => $server->id + 1,
            'existing_storage_binding.box_id' => 4712, 'existing_storage_binding.access_settings.samba_enabled' => 'true',
            'existing_storage_binding.access_settings' => ['reachable_externally' => true],
            'existing_storage_binding.access_settings.extra' => true, 'existing_storage_binding' => null] as $key => $bad) {
            $meta = $original; data_set($meta, $key, $bad);
            $service->forceFill(['provision_meta' => $meta])->save();
            $state = array_fill_keys(array_keys($normal), false);
            $this->assertTrue((new HetznerStorageProvisioner)->unsuspend($service)->ok, $key);
            $this->assertSame($normal, end($updates), $key);
        }
        Http::assertNotSent(fn ($request) => $request->method() === 'DELETE' || str_contains($request->url(), 'reset_password'));
    }

    public function test_access_toggle_requires_valid_readback_before_writing_or_confirming(): void
    {
        $service = $this->service($this->server(), ['provision_meta' => ['hetzner_box_id' => 4711]]);
        Http::fake(['api.hetzner.com/*' => Http::response(['storage_box' => ['id' => 4712,
            'access_settings' => ['reachable_externally' => false, 'ssh_enabled' => false, 'samba_enabled' => false, 'webdav_enabled' => false]]])]);
        $result = (new HetznerStorageProvisioner)->suspend($service);
        $this->assertFalse($result->ok);
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_deleting_a_box_that_is_already_gone_counts_as_success(): void
    {
        $server = $this->server();
        $service = $this->service($server, ['provision_meta' => ['hetzner_box_id' => 4711]]);

        Http::fake(['api.hetzner.com/*' => Http::response(['error' => ['code' => 'not_found', 'message' => 'nope']], 404)]);

        $r = (new HetznerStorageProvisioner())->terminate($service);

        $this->assertTrue($r->ok, 'حذفِ چیزی که نیست باید موفق باشد، وگرنه تا ابد در صفِ تلاشِ دوباره می‌مانَد.');
    }

    public function test_release_deletes_a_half_created_box_even_before_username_assignment(): void
    {
        $server = $this->server();
        $service = $this->service($server, [
            'username' => null,
            'provision_meta' => ['hetzner_box_id' => 4711],
        ]);

        Http::fake(['api.hetzner.com/*' => Http::response(['action' => ['status' => 'success']], 200)]);

        $result = app(ProvisioningService::class)->releaseServer($service);

        $this->assertTrue($result->ok);
        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && str_ends_with($request->url(), '/storage_boxes/4711'));
    }

    public function test_failed_storage_delivery_without_username_is_adopted_by_the_recovery_command(): void
    {
        $this->mapPlan();
        $server = $this->server();
        $service = $this->service($server, [
            'username' => null,
            'password' => 'Known-Storage-Password!9',
            'provision_status' => 'failed',
            'provision_meta' => [
                'hetzner_create_attempted_at' => now()->toIso8601String(),
                'hetzner_password_known' => true,
                'box_type' => 'bx11',
                'location' => 'fsn1',
            ],
        ]);

        Http::fake(['api.hetzner.com/*' => Http::response([
            'storage_boxes' => [$this->box(['name' => 'sn-svc-'.$service->id])],
        ], 200)]);

        $this->artisan('provision:verify-failed')->assertExitCode(0);

        $this->assertSame('done', $service->fresh()->provision_status);
        $this->assertSame('u123456', $service->fresh()->username);
        $this->actingAs($service->customer, 'customer')->get('/account/other')->assertOk()
            ->assertSee('data-box-access')->assertDontSee('Known-Storage-Password!9');
    }

    /* ─────────── تلهٔ `default => WhmProvisioner` در رجیستری ─────────── */

    public function test_the_registry_routes_this_server_type_to_its_own_driver(): void
    {
        $server = $this->server();

        $driver = app(ProvisioningService::class)->driverFor($server);

        $this->assertInstanceOf(HetznerStorageProvisioner::class, $driver,
            'نوعِ تازه بدونِ case در driverFor() بی‌صدا به WHM می‌رود و تحویلش شکست می‌خورد.');
        $this->assertSame('hetzner_storage', $driver->slug());
    }

    /**
     * فهرستِ نوع‌ها در فرمِ `/admin/servers` دستی است و با `Server::TYPES`
     * همگام نمی‌مانَد مگر کسی حواسش باشد. نوعی که در فرم نباشد قابلِ انتخاب
     * نیست — یعنی قابلیتی که ساخته شده ولی از پنل به آن نمی‌شود رسید.
     */
    public function test_every_server_type_is_selectable_in_the_admin_form(): void
    {
        // Read the checkout under test directly. A shared Composer dependency
        // directory may otherwise retain the parent checkout's application path.
        $blade = file_get_contents(__DIR__.'/../../resources/views/admin/partials/server-form.blade.php');

        foreach (Server::TYPES as $type) {
            $this->assertStringContainsString("'".$type."'=>", str_replace(' ', '', $blade),
                "نوعِ «{$type}» در فهرستِ فرمِ سرور نیست و در پنل انتخاب نمی‌شود.");
        }
    }

    private function deliveredBox(): Service
    {
        $server = $this->server();

        return $this->service($server, [
            'username' => 'u123456', 'provision_status' => 'done',
            'password' => 'box-test-only', 'plan' => 'sn_storage_box_bx11_fsn1',
            'provision_meta' => [
                'driver' => 'hetzner_storage', 'box_type' => 'bx11', 'location' => 'fsn1',
                'host' => 'u123456.your-storagebox.de', 'hetzner_box_id' => 4711, 'reused' => true,
                'hetzner_create_attempted_at' => now()->toIso8601String(), 'hetzner_password_known' => true,
                'storage_box_offer' => ['type' => 'bx11', 'location' => 'fsn1', 'server_id' => $server->id],
            ],
        ])->fresh();
    }

    private function liveBox(Service $service): array
    {
        return $this->box(['name' => 'sn-svc-'.$service->id,
            'labels' => ['source' => 'servernet', 'service' => (string) $service->id],
            'access_settings' => ['reachable_externally' => true, 'ssh_enabled' => true, 'webdav_enabled' => true]]);
    }

    public function test_automatic_delivery_reaches_both_service_lists_and_owner_only_reveal(): void
    {
        $s = $this->deliveredBox();
        $box = $this->liveBox($s);
        $url = route('account.services.storage-access', $s, false);
        Http::fake(function ($request) use ($box) {
            $this->assertSame('GET', $request->method());
            $this->assertSame('https://api.hetzner.com/v1/storage_boxes/4711', $request->url());

            return Http::response(['storage_box' => $box]);
        });
        $this->actingAs($s->customer, 'customer');
        foreach (['account.other', 'account.services'] as $name) {
            $this->get(route($name, [], false))->assertOk()->assertSee('data-box-access')
                ->assertSee('data-box-show')->assertDontSee('data-box-preview')
                ->assertSee($url)->assertSee('u123456.your-storagebox.de')->assertSee('storage-box-access.js')
                ->assertDontSee('box-test-only')->assertDontSee($s->getRawOriginal('password'));
        }
        Http::assertNothingSent();
        $this->getJson($url)->assertStatus(405);
        $this->post($url)->assertNotFound();
        $result = $this->postJson($url)->assertOk()
            ->assertExactJson(['port' => 23, 'webdav' => true, 'password' => 'box-test-only']);
        $this->assertTrue($result->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($result->headers->hasCacheControlDirective('private'));
        $this->assertDatabaseHas('activity_logs', ['customer_id' => $s->customer_id, 'action' => 'password_reveal']);
        $this->assertStringNotContainsString('box-test-only', json_encode(session()->all()));
        $this->assertSame($s->getRawOriginal(), $s->fresh()->getRawOriginal());
        $this->get('/account/other')->assertDontSee('box-test-only');
        Http::assertSentCount(1);
    }

    public function test_storage_reveal_rejects_nonowners_and_impersonation_before_remote_reads(): void
    {
        Http::fake();
        $s = $this->deliveredBox();
        $url = route('account.services.storage-access', $s, false);
        $this->postJson($url)->assertRedirect()->assertDontSee('box-test-only');
        $this->actingAs($this->service($s->server)->customer, 'customer');
        $this->get('/account/other')->assertOk()->assertDontSee('u123456.your-storagebox.de');
        $this->postJson($url)->assertNotFound();
        $this->actingAs($s->customer, 'customer')->withSession(['impersonator_id' => 1]);
        foreach (['account.other', 'account.services'] as $name) {
            $this->get(route($name, [], false))->assertOk()
                ->assertSee('data-box-preview')->assertSee(__('storage-access.title'))
                ->assertSee(__('storage-access.show'))->assertSee(__('storage-access.preview'))
                ->assertSee('class="pnl-btn" disabled', false)
                ->assertDontSee('data-box-access')->assertDontSee('data-box-show')
                ->assertDontSee('storage-box-access.js')->assertDontSee($url)
                ->assertDontSee($s->username)->assertDontSee('your-storagebox.de')
                ->assertDontSee('box-test-only')->assertDontSee($s->getRawOriginal('password'));
        }
        $this->postJson($url)->assertNotFound();
        $s->forceFill(['password' => null])->save();
        $this->get('/account/other')->assertOk()->assertSee(__('storage-access.pending'))
            ->assertDontSee('data-box-preview')->assertDontSee('data-box-access');
        Http::assertNothingSent();
    }

    public function test_storage_reveal_never_falls_through_from_legacy_or_incomplete_delivery(): void
    {
        Http::fake();
        $s = $this->deliveredBox();
        $meta = $s->provision_meta;
        $owner = $s->customer_id;
        foreach (['existing_storage_binding' => null, 'hetzner_password_known' => 1, 'driver' => 'whm',
            'host' => 'u123456.your-storagebox.de.test', 'hetzner_box_id' => '0', 'manual_action' => ['action' => 'suspend'],
            'storage_box_offer' => ['server_id' => 99], 'hetzner_pending_action' => 42] as $key => $value) {
            $s->provision_meta = [$key => $value] + $meta;
            $this->assertNull(\App\Support\StorageBoxConnection::automatic($s, $owner), $key);
        }
        $s->provision_meta = $meta;
        $this->actingAs($s->customer, 'customer');
        foreach ([['status' => 'suspended'], ['status' => 'terminated'], ['provision_status' => 'failed'],
            ['password' => null], ['username' => 'u321']] as $fields) {
            $s->forceFill($fields + ['status' => 'active', 'provision_status' => 'done',
                'password' => 'fixture-only', 'username' => 'u123456'])->save();
            $this->postJson(route('account.services.storage-access', $s, false))->assertNotFound();
        }
        $this->get('/account/other')->assertOk()->assertSee(__('storage-access.pending'))->assertDontSee('data-box-access');
        Http::assertNothingSent();
    }

    public function test_storage_reveal_needs_live_identity_and_strict_external_access(): void
    {
        $s = $this->deliveredBox();
        $box = $this->liveBox($s);
        $responses = Http::sequence()->push(['error' => ['message' => 'upstream-test-only']], 503);
        foreach (['id' => 4712, 'name' => 'sn-svc-0', 'labels' => [], 'status' => 'creating',
            'username' => 'u9', 'server' => 'u9.your-storagebox.de', 'storage_box_type' => ['name' => 'bx21'],
            'location' => ['name' => 'hel1'], 'access_settings' => ['reachable_externally' => 'true']] as $key => $value) {
            $responses->push(['storage_box' => [$key => $value] + $box]);
        }
        Http::fake(['api.hetzner.com/*' => $responses]);
        for ($i = 0; $i < 10; $i++) {
            $this->assertNull(\App\Support\StorageBoxConnection::protocols($s, $s->customer_id));
        }
        Http::assertSentCount(10);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'password_reveal']);
    }

    public function test_storage_reveal_api_failure_is_generic_and_can_be_retried_without_changing_the_service(): void
    {
        $s = $this->deliveredBox();
        Http::fake(['api.hetzner.com/*' => Http::sequence()
            ->push(['error' => ['message' => 'private-upstream-message']], 503)
            ->push(['storage_box' => $this->liveBox($s)])]);
        $this->actingAs($s->customer, 'customer');
        $url = route('account.services.storage-access', $s, false);
        $this->postJson($url)->assertStatus(409)->assertExactJson(['ok' => false]);
        $this->postJson($url)->assertOk()->assertJsonPath('password', 'box-test-only');
        $this->assertSame($s->getRawOriginal(), $s->fresh()->getRawOriginal());
        Http::assertSentCount(2);
    }

    public function test_storage_reveal_uses_only_enabled_protocols_and_rechecks_after_provider_read(): void
    {
        $s = $this->deliveredBox();
        $box = $this->liveBox($s);
        $box['access_settings'] = ['reachable_externally' => true, 'ssh_enabled' => 'true', 'webdav_enabled' => 1];
        $calls = 0;
        Http::fake(function () use ($box, $s, &$calls) {
            if (++$calls === 2) {
                $s->update(['status' => 'suspended']);
            }

            return Http::response(['storage_box' => $box]);
        });
        $this->actingAs($s->customer, 'customer');
        $url = route('account.services.storage-access', $s, false);
        $this->postJson($url)->assertOk()->assertExactJson(['port' => 22, 'webdav' => false, 'password' => 'box-test-only']);
        $this->postJson($url)->assertStatus(409)->assertExactJson(['ok' => false]);
    }
}
