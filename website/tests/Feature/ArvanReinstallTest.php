<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CloudImage;
use App\Models\CloudInstance;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\CloudProviderOperation;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Cloud\ArvanClient;
use App\Services\Cloud\ArvanReinstall;
use App\Services\Cloud\CloudPower;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ArvanReinstallTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER = 'a2000000-b403-4bb5-8000-649ee0000001';
    private const REGION = 'ir-thr-si1';
    private const OLD = 'a2000000-b403-4bb5-8000-649ee0000002';
    private const LOCAL = 'a2000000-b403-4bb5-8000-649ee0000003';
    private const TARGET = 'a2000000-b403-4bb5-8000-649ee0000004';
    private Service $service;
    private CloudInstance $vm;
    private ArvanReinstall $flow;
    private string $active = self::OLD;
    private string $status = 'ACTIVE';
    private int $response = 202;
    private int $disk = 10;
    private string $address = '198.51.100.10';
    private string $keyName = '';
    private ?string $password = 'test-new-credential';

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('fa');
        Http::preventStrayRequests();
        Setting::putSecret('arvan_api_token', 'Apikey test-key');
        $owner = $this->customer('100101');
        $this->actingAs($owner, 'customer');
        CloudLocation::firstOrCreate(['code' => 'ir-tabriz'], ['country' => 'IR', 'city' => 'Tabriz', 'is_active' => true]);
        CloudImage::create(['provider' => 'arvan', 'provider_ref' => self::LOCAL, 'key' => 'ubuntu-24.04',
            'kind' => 'os', 'family' => 'ubuntu', 'version' => '24.04', 'label' => 'Ubuntu 24.04',
            'arch' => 'x86', 'is_active' => true]);
        $plan = CloudPlan::create(['provider' => 'arvan', 'provider_ref' => 'g2-2-4-40', 'provider_location' => 'ir-thr-c2',
            'location_code' => 'ir-tabriz', 'public_name' => 'VM-2-4', 'slug' => 'vm-2c-4g-40d-ir-tabriz',
            'vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40, 'disk_type' => 'nvme',
            'traffic_gb' => 2048, 'cpu_kind' => 'shared', 'arch' => 'x86', 'cost_eur_cents' => 100,
            'price_eur_cents' => 120, 'price_irt' => 570000, 'is_active' => true]);
        $this->service = Service::create(['customer_id' => $owner->id, 'name' => 'Test VM',
            'currency_code' => 'IRT', 'price' => 570000, 'tax_percent' => 0, 'cycle' => 'monthly',
            'status' => 'active', 'provision_status' => 'done', 'cloud_plan_id' => $plan->id,
            'cloud_image_key' => 'debian-12', 'activated_at' => now(), 'next_due_at' => now()->addMonth(),
            'password' => 'test-old-credential']);
        $this->vm = CloudInstance::create(['service_id' => $this->service->id, 'provider' => 'arvan',
            'provider_ref' => self::REGION.':'.self::SERVER, 'location_code' => 'ir-tabriz', 'image_key' => 'debian-12',
            'hostname' => 'test-vm', 'ipv4' => $this->address, 'status' => 'running',
            'specs' => ['vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40], 'synced_at' => now()]);
        $this->vm->setPassword('test-old-credential');
        $this->vm->save();
        $this->flow = app(ArvanReinstall::class);
        Http::fake(function ($request) {
            $endpoint = '/ecc/v1/regions/'.explode(':', $this->vm->provider_ref, 2)[0];
            $server = $endpoint.'/servers/'.self::SERVER;
            $path = parse_url($request->url(), PHP_URL_PATH);
            if ($request->method() === 'GET') {
                return match ($path) {
                    $endpoint.'/images' => Http::response(['data' => [['name' => 'Ubuntu', 'display' => true,
                        'images' => [['name' => 'Ubuntu 24.04', 'id' => self::TARGET,
                            'disk' => $this->disk, 'ram' => 1024, 'ssh_password' => true]]]]]),
                    $server => Http::response(['data' => ['id' => self::SERVER, 'status' => $this->status,
                        'image' => ['id' => $this->active], 'addresses' => [['addr' => $this->address]],
                        'password' => 'never-import-status-password', 'task_state' => null, 'key_name' => $this->keyName]]),
                    $server.'/actions' => Http::response(['data' => [['action' => 'Rebuild',
                        'start_time' => '2026-03-01T10:00:00Z', 'message' => 'private supplier message']]]),
                    $endpoint.'/reports/'.self::SERVER => Http::response(['data' => ['charts' => ['cpu' => [
                        'categories' => ['2026-03-01T10:00:00Z', 'bad', '2026-03-01T11:00:00Z'],
                        'series' => [['name' => 'private supplier message', 'data' => [3.5, 2, 101]]],
                    ]]]]),
                    default => Http::response([], 404),
                };
            }
            if ($request->method() === 'POST' && in_array($path, [$server.'/rebuild', $server.'/rescue',
                $server.'/unrescue', $server.'/reset-root-password'], true)) {
                if ($this->response !== 202) { return Http::response(['message' => 'private supplier message'], $this->response); }
                return Http::response(['data' => ['id' => self::SERVER, 'status' => 'REBUILD', 'password' => $this->password]], 202);
            }
            return Http::response([], 403);
        });
    }

    private function customer(string $code): Customer
    {
        return Customer::create(['code' => 'SN-'.$code, 'email' => $code.'@example.org',
            'phone' => '09121'.$code, 'password' => bcrypt('secret-pass-123'), 'status' => 'active', 'locale' => 'fa']);
    }

    private function form(): array
    {
        $panel = $this->flow->panel($this->service, $this->vm);
        self::assertContains('ubuntu-24.04', $panel['keys']);
        self::assertStringNotContainsString(self::TARGET, json_encode($panel));
        return ['image' => 'ubuntu-24.04', 'acknowledge' => '1', 'confirm' => 'DELETE',
            'reinstall_token' => $panel['reinstallToken']];
    }

    public function test_owner_page_exposes_safe_recovery_controls_without_technical_identifiers(): void
    {
        $this->withoutExceptionHandling();
        $page = $this->get(lroute('account.cloud.show', $this->service))->assertOk()
            ->assertSee('id="sn-recovery"', false)->assertSee('نصب و بازیابی سرور')
            ->assertSee('name="acknowledge"', false)->assertSee('name="reinstall_token"', false)
            ->assertSee('Ubuntu 24.04')->assertDontSee('test-old-credential')
            ->assertDontSee(self::SERVER)->assertDontSee(self::TARGET)->assertDontSee(self::REGION);
        self::assertDoesNotMatchRegularExpression('/arvan|آروان/iu', $page->getContent());
        Http::assertNotSent(fn ($r) => $r->method() !== 'GET');
    }

    public function test_region_without_rebuild_cannot_offer_or_submit_an_install(): void
    {
        $this->vm->update(['provider_ref' => 'ir-tbz-sh1:'.self::SERVER]);
        $this->service->unsetRelation('cloudInstance');
        $panel = $this->flow->panel($this->service, $this->vm);
        self::assertSame([], $panel['keys']);
        self::assertNotEmpty($panel['reinstallToken']);
        self::assertContains($this->flow->request($this->service, $this->vm, $panel['reinstallToken'], 'rebuild', 'ubuntu-24.04'), ['invalid', 'image']);
        Http::assertNothingSent();
    }

    public function test_owner_rebuilds_same_vm_once_with_fresh_regional_id_and_waits_for_matching_observation(): void
    {
        $old = CloudProviderOperation::create(['provider' => 'arvan', 'action' => 'interface_sample',
            'operation_key' => hash('sha256', 'arvan-interface-v1:'.$this->vm->id),
            'resource_ref' => $this->vm->provider_ref, 'state' => 'observed', 'payload' => ['secret' => str_repeat('a', 64)]]);
        $form = $this->form();
        $url = lroute('account.cloud.rebuild', $this->service);
        $this->post($url, $form)->assertRedirect()->assertSessionHas('ok');
        self::assertSame('pending', ArvanReinstall::state($this->vm->refresh()));
        self::assertFalse($this->vm->hasPassword());
        self::assertNull($this->service->refresh()->password);
        self::assertSame('debian-12', $this->vm->image_key);
        self::assertSame('retired', $old->refresh()->state);
        self::assertArrayNotHasKey('secret', $old->payload);
        self::assertSame('review_required', data_get($this->vm->meta, 'guest_bootstrap.state'));
        self::assertNull(ArvanReinstall::consoleGeneration($this->vm));
        self::assertSame([], app(CloudPower::class)->actions($this->vm));
        self::assertStringNotContainsString($this->password, DB::table('cloud_provider_operations')
            ->where('action', 'server_maintenance')->value('payload'));
        $this->post($url, $form)->assertSessionHasErrors();
        $this->flow->poll($this->service, $this->vm);
        self::assertSame('pending', ArvanReinstall::state($this->vm));
        $this->travel(21)->seconds();
        $this->active = self::TARGET;
        $this->flow->reconcilePending();
        self::assertSame('done', ArvanReinstall::state($this->vm->refresh()));
        self::assertSame('ubuntu-24.04', $this->vm->image_key);
        self::assertSame('ubuntu-24.04', $this->service->refresh()->cloud_image_key);
        self::assertSame($this->password, $this->vm->password());
        self::assertSame($this->password, $this->service->password);
        self::assertSame(self::REGION.':'.self::SERVER, $this->vm->provider_ref);
        self::assertNotSame('initial', ArvanReinstall::consoleGeneration($this->vm));
        $this->post($url, $form)->assertSessionHasErrors();
        $writes = Http::recorded(fn ($r) => $r->method() !== 'GET');
        self::assertCount(1, $writes);
        self::assertSame(['image_id' => self::TARGET], $writes->first()[0]->data());
        self::assertStringEndsWith('/'.self::REGION.'/servers/'.self::SERVER.'/rebuild', $writes->first()[0]->url());
    }

    public function test_forged_target_unconfirmed_foreign_held_and_stale_requests_never_write(): void
    {
        $form = $this->form();
        $url = lroute('account.cloud.rebuild', $this->service);
        $this->post($url, ['confirm' => 'delete'] + $form)->assertSessionHasErrors();
        $this->post($url, ['acknowledge' => '0'] + $form)->assertSessionHasErrors();
        $this->post($url, ['image' => self::TARGET] + $form)->assertSessionHasErrors();
        $this->disk = 80;
        $this->post($url, $form)->assertSessionHasErrors();
        $this->disk = 10;
        $this->address = '198.51.100.11';
        $this->post($url, $form)->assertSessionHasErrors();
        $this->service->update(['status' => 'suspended']);
        $this->post($url, $form)->assertSessionHasErrors();
        $this->actingAs($this->customer('100102'), 'customer')->post($url, $form)->assertNotFound();
        Http::assertNotSent(fn ($r) => $r->method() !== 'GET');
    }

    public function test_lost_receipt_freezes_writes_and_never_resubmits_or_trusts_a_status_password(): void
    {
        $form = $this->form();
        $this->response = 503;
        self::assertSame('pending', $this->flow->request($this->service, $this->vm, $form['reinstall_token'], 'rebuild', $form['image']));
        $this->travel(31)->minutes();
        $this->flow->reconcilePending();
        self::assertSame('review', ArvanReinstall::state($this->vm->refresh()));
        self::assertFalse($this->vm->hasPassword());
        self::assertNull($this->flow->panel($this->service, $this->vm)['reinstallToken']);
        $this->flow->reconcilePending();
        self::assertCount(1, Http::recorded(fn ($r) => $r->method() !== 'GET'));
    }

    public function test_validation_rejection_keeps_existing_access_and_consumes_confirmation(): void
    {
        $form = $this->form();
        $this->response = 422;
        for ($i = 0; $i < 2; ++$i) {
            self::assertSame('invalid', $this->flow->request($this->service, $this->vm, $form['reinstall_token'], 'rebuild', $form['image']));
        }
        self::assertSame('test-old-credential', $this->vm->refresh()->password());
        self::assertCount(1, Http::recorded(fn ($r) => $r->method() !== 'GET'));
    }

    public function test_verified_reinstall_without_password_requires_explicit_access_recovery(): void
    {
        $this->password = null;
        $form = $this->form();
        self::assertSame('pending', $this->flow->request($this->service, $this->vm, $form['reinstall_token'], 'rebuild', $form['image']));
        $this->active = self::TARGET;
        $this->flow->reconcilePending();
        self::assertSame('access', ArvanReinstall::state($this->vm->refresh()));
        self::assertFalse($this->vm->hasPassword());
        $this->password = 'fixture-recovery-secret';
        self::assertSame('done', $this->flow->resetPassword($this->service->refresh(), $this->vm));
        self::assertSame('done', ArvanReinstall::state($this->vm->refresh()));
        self::assertSame($this->password, $this->vm->password());
    }

    public function test_rescue_requires_console_and_only_flips_after_live_confirmation(): void
    {
        $this->vm->update(['provider_ref' => 'ir-tbz-sh1:'.self::SERVER]);
        $this->service->unsetRelation('cloudInstance');
        $panel = $this->flow->panel($this->service, $this->vm);
        self::assertEmpty($panel['keys']);
        $form = ['reinstall_token' => $panel['reinstallToken']];
        self::assertSame('invalid', $this->flow->request($this->service, $this->vm, $form['reinstall_token'], 'enter'));
        Setting::put('arvan_console_worker_enabled', '1');
        Setting::putSecret('arvan_console_worker_key', str_repeat('a', 64));
        Setting::put('arvan_console_worker_socket_path', '/ir-tbz-sh1/websockify');
        self::assertSame('pending', $this->flow->request($this->service, $this->vm, $form['reinstall_token'], 'enter'));
        $this->status = 'RESCUE';
        $this->flow->reconcilePending();
        $panel = $this->flow->panel($this->service, $this->vm);
        self::assertTrue($panel['inRescue']);
        self::assertSame([], app(CloudPower::class)->actions($this->vm));
        self::assertEmpty($panel['keys']);
        self::assertSame('pending', $this->flow->request($this->service, $this->vm, $panel['reinstallToken'], 'exit'));
        $this->status = 'ACTIVE';
        $this->flow->reconcilePending();
        self::assertFalse(ArvanReinstall::inRescue($this->vm));
        self::assertSame('test-old-credential', $this->vm->refresh()->password());
    }

    public function test_on_demand_reports_and_action_history_have_only_safe_fields(): void
    {
        $client = app(ArvanClient::class);
        $report = $client->metrics($this->vm->provider_ref);
        self::assertSame([[strtotime('2026-03-01T10:00:00Z'), 3.5]], $report['series']['cpu']);
        $history = $client->customerActivity($this->vm->provider_ref);
        self::assertSame([['action' => 'rebuild', 'start_time' => '2026-03-01T10:00:00Z', 'success' => null]], $history);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/reports/'.self::SERVER.'?period=1d'));
        Http::assertNotSent(fn ($r) => $r->method() !== 'GET');
    }

    public function test_owner_only_activity_route_returns_a_localized_allowlist_without_upstream_data(): void
    {
        $url = lroute('account.cloud.activity', $this->service);
        $this->getJson($url)->assertOk()->assertExactJson(['items' => [[
            'label' => 'نصب سیستم‌عامل', 'at' => '2026-03-01T10:00:00Z', 'success' => null,
        ]]])->assertDontSee('private supplier message')->assertDontSee(self::SERVER);
        $this->getJson($url)->assertOk();
        $this->actingAs($this->customer('100102'), 'customer')->getJson($url)->assertNotFound();
        self::assertCount(1, Http::recorded(fn ($r) => str_ends_with($r->url(), '/actions')));
        Http::assertNotSent(fn ($r) => $r->method() !== 'GET');
    }

    public function test_non_fa_account_cannot_fetch_options_activity_or_submit_a_previously_valid_form(): void
    {
        $form = $this->form();
        $before = Http::recorded()->count();
        $owner = $this->service->customer;
        $owner->forceFill(['locale' => 'en'])->save();
        $this->actingAs($owner, 'customer');
        $panel = $this->flow->panel($this->service, $this->vm);
        self::assertNull($panel['reinstallToken']);
        self::assertEmpty($panel['keys']);
        self::assertFalse($panel['canRescue']);
        self::assertSame('invalid', $this->flow->request($this->service, $this->vm, $form['reinstall_token'], 'rebuild', $form['image']));
        $this->getJson(lroute('account.cloud.activity', $this->service))->assertNotFound();
        self::assertSame($before, Http::recorded()->count());
    }

    public function test_external_ssh_key_prevents_destructive_change_even_without_local_key_reference(): void
    {
        $form = $this->form();
        $this->keyName = 'external-key';
        self::assertSame('invalid', $this->flow->request($this->service, $this->vm, $form['reinstall_token'], 'rebuild', $form['image']));
        Http::assertNotSent(fn ($r) => $r->method() !== 'GET');
    }

    public function test_lost_reset_response_cannot_restore_an_old_credential(): void
    {
        $this->vm->update(['image_key' => 'ubuntu-24.04']);
        $this->response = 503;
        self::assertSame('access', $this->flow->resetPassword($this->service, $this->vm));
        self::assertFalse($this->vm->refresh()->hasPassword());
        self::assertNull($this->service->refresh()->password);
        self::assertSame('access', ArvanReinstall::state($this->vm));
        $this->flow->reconcilePending();
        self::assertCount(1, Http::recorded(fn ($r) => $r->method() !== 'GET'));
    }
}
