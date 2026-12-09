<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Cloud\ManagedCommunityDelivery;
use App\Services\Cloud\ProxmoxClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CommunityDeliveryBoundaryTest extends TestCase
{
    use RefreshDatabase;

    private const HOOK = 'local:snippets/servernet-community-media';
    private const IP = '10.10.10.60';
    private const DESC = 'managed-by=servernet service=42 application=community community-ip=10.10.10.60 media-ip=9.9.9.9 media-port=28060';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Setting::putSecret('proxmox_token_secret', 'fixture-control-token');
        config(['community.template_vmid' => 9050, 'community.release_version' => 'v1-fixture',
            'community.media_hook' => self::HOOK, 'community.media_port_base' => 28000,
            'community.media_public_ip' => '9.9.9.9', 'community.private_subnet' => '10.10.10.0/24']);
    }

    private function spec(): array
    {
        return ['name' => 'sn-svc-42', 'managed_application' => 'community', 'image_ref' => '9050',
            'labels' => ['snet-service' => '42'], 'ram_mb' => 4096, 'vcpu' => 2, 'disk_gb' => 40,
            'community_vm_password' => 'test-only-generated-password'];
    }

    private function pendingInstance(array $meta = []): CloudInstance
    {
        $customer = Customer::create(['email' => 'buyer@example.test', 'password' => 'test-password',
            'status' => 'active', 'locale' => 'fa']);
        $service = new Service(['customer_id' => $customer->id, 'name' => 'گفت‌وگوی سرورنت',
            'price' => 1000000, 'currency_code' => 'IRT', 'cycle' => 'monthly', 'tax_percent' => 0,
            'status' => 'awaiting_provision', 'provision_status' => 'running', 'cloud_image_key' => 'community',
            'provision_meta' => ['application' => 'community']]);
        $service->id = 42;
        $service->save();
        $instance = CloudInstance::create(['service_id' => $service->id, 'provider' => 'proxmox', 'image_key' => 'community',
            'location_code' => 'ir-tehran', 'status' => 'building', 'meta' => $meta]);
        $instance->setPassword($this->spec()['community_vm_password']);
        $instance->save();
        return $instance;
    }

    public function test_clone_requires_release_and_hook_and_pins_reserved_identity_in_the_clone_request(): void
    {
        $instance = $this->pendingInstance();
        $template = ['template' => 1, 'description' => 'servernet-community-template=older', 'hookscript' => self::HOOK];
        $clone = [];
        Http::fake(function ($request) use (&$template, &$clone) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $payload = match (true) {
                str_ends_with($path, '/cluster/nextid') => 154,
                str_ends_with($path, '/qemu'), str_ends_with($path, '/lxc') => [],
                str_ends_with($path, '/nodes/ir/status') => ['memory' => ['free' => 16 * 1024 ** 3]],
                str_ends_with($path, '/qemu/9050/config') => $template,
                str_ends_with($path, '/qemu/9050/clone') => 'UPID:test',
                default => throw new \RuntimeException('Unexpected fixture request '.$path),
            };
            if ($request->method() !== 'GET') {
                $this->assertStringEndsWith('/qemu/9050/clone', $path);
                $clone[] = $request->data();
            }
            return Http::response(['data' => $payload]);
        });
        $driver = app(ProxmoxClient::class);
        $this->assertFalse($driver->createServer($this->spec())['ok']);
        $template['description'] = 'servernet-community-template=v1-fixture';
        $template['hookscript'] = 'local:snippets/unrelated';
        $this->assertFalse($driver->createServer($this->spec())['ok']);
        $this->assertSame([], $clone);
        $template['hookscript'] = self::HOOK;
        $result = $driver->createServer($this->spec());
        $this->assertTrue($result['ok'], $result['message']);
        $this->assertSame('building', $result['status']);
        $this->assertSame('154', (string) $result['ref']);
        $this->assertSame(self::IP, $result['ipv4']);
        $this->assertEquals(['vmid' => 154, 'ip' => self::IP], $instance->fresh()->meta['community_reservation']);
        $this->assertCount(1, $clone);
        $this->assertSame('sn-svc-42', $clone[0]['name']);
        $this->assertStringContainsString('community-ip='.self::IP, $clone[0]['description']);
        $this->assertStringContainsString('service=42', $clone[0]['description']);
        $this->assertStringContainsString('media-port=28060', $clone[0]['description']);
    }

    public function test_existing_name_can_only_resume_the_matching_customer_reservation(): void
    {
        $this->pendingInstance(['community_reservation' => ['vmid' => 154, 'ip' => self::IP]]);
        $config = ['name' => 'sn-svc-42', 'description' => str_replace('service=42', 'service=777', self::DESC)];
        $inventoryId = 154;
        Http::fake(function ($request) use (&$config, &$inventoryId) {
            $this->assertSame('GET', $request->method());
            $rows = str_ends_with($request->url(), '/qemu')
                ? [['vmid' => $inventoryId, 'name' => 'sn-svc-42']] : $config;
            return Http::response(['data' => $rows]);
        });
        $driver = app(ProxmoxClient::class);
        $this->assertFalse($driver->createServer($this->spec())['ok']);
        $config['description'] = str_replace('community-ip='.self::IP, 'community-ip=10.10.10.61', self::DESC);
        $this->assertFalse($driver->createServer($this->spec())['ok']);
        $config['description'] = self::DESC;
        $inventoryId = 155;
        $this->assertFalse($driver->createServer($this->spec())['ok']);
        $inventoryId = 154;
        $replay = $driver->createServer($this->spec());
        $this->assertTrue($replay['ok']);
        $this->assertSame('154', (string) $replay['ref']);
        $this->assertSame(self::IP, $replay['ipv4']);
    }

    public function test_outstanding_reservation_cannot_clone_an_unpaid_service_or_use_an_unbound_vm_password(): void
    {
        $instance = $this->pendingInstance(['community_reservation' => ['vmid' => 154, 'ip' => self::IP]]);
        Http::fake();
        $driver = app(ProxmoxClient::class);
        $mismatched = $this->spec();
        $mismatched['community_vm_password'] = 'another-service-vm-password';
        $this->assertFalse($driver->createServer($mismatched)['ok']);
        $instance->service->update(['status' => 'pending']);
        $this->assertFalse($driver->createServer($this->spec())['ok']);
        Http::assertNothingSent();
    }

    public function test_lost_clone_reply_and_delayed_inventory_reuse_the_same_persisted_vmid_and_ip(): void
    {
        $instance = $this->pendingInstance();
        $cloneIds = [];
        $listed = false;
        Http::fake(function ($request) use (&$cloneIds, &$listed, $instance) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            if (str_ends_with($path, '/clone')) {
                $this->assertSame('POST', $request->method());
                $requestId = (int) $request['newid'];
                $this->assertEquals(['vmid' => $requestId, 'ip' => self::IP], $instance->fresh()->meta['community_reservation']);
                $this->assertStringContainsString('community-ip='.self::IP, $request['description']);
                $cloneIds[] = $requestId;
                return Http::response([], 503);
            }
            $this->assertSame('GET', $request->method());
            $data = match (true) {
                str_ends_with($path, '/qemu') => $listed ? [['vmid' => 154, 'name' => 'sn-svc-42']] : [],
                str_ends_with($path, '/lxc') => [],
                str_ends_with($path, '/cluster/nextid') => $cloneIds ? 197 : 154,
                str_ends_with($path, '/nodes/ir/status') => ['memory' => ['free' => 16 * 1024 ** 3]],
                str_ends_with($path, '/qemu/9050/config') => ['template' => 1,
                    'description' => 'servernet-community-template=v1-fixture', 'hookscript' => self::HOOK],
                str_ends_with($path, '/qemu/154/config') => ['name' => 'sn-svc-42', 'description' => self::DESC],
                default => throw new \RuntimeException('Unexpected fixture request '.$path),
            };
            return Http::response(['data' => $data]);
        });
        $driver = app(ProxmoxClient::class);
        $this->assertTrue($driver->createServer($this->spec())['transient']);
        $this->assertTrue($driver->createServer($this->spec())['transient']);
        $this->assertSame([154, 154], $cloneIds);
        $listed = true;
        $replay = $driver->createServer($this->spec());
        $this->assertTrue($replay['ok'], $replay['message']);
        $this->assertSame(154, (int) $replay['ref']);
        $this->assertSame(self::IP, $replay['ipv4']);
        $this->assertCount(2, $cloneIds);
    }

    public function test_prepare_reads_back_hardware_disk_and_running_state_and_retries_only_the_same_guest(): void
    {
        $cfg = ['name' => 'sn-svc-42', 'description' => self::DESC, 'hookscript' => self::HOOK, 'lock' => 'clone',
            'scsi0' => 'local:vm-154-disk-0,size=20G', 'cores' => 2, 'memory' => 4096,
            'balloon' => 0, 'ciuser' => 'root', 'ipconfig0' => 'ip=10.10.10.60/24,gw=10.10.10.1'];
        $power = 'stopped';
        $writes = [];
        Http::fake(function ($request) use (&$cfg, &$power, &$writes) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            if ($request->method() !== 'GET') {
                $writes[] = [$path, $request->data()];
                return Http::response(['data' => null]);
            }
            return Http::response(['data' => str_ends_with($path, '/status/current') ? ['status' => $power] : $cfg]);
        });
        $instance = new CloudInstance(['provider' => 'proxmox', 'provider_ref' => '154', 'service_id' => 42,
            'ipv4' => self::IP, 'image_key' => 'community', 'meta' => [
                'community_reservation' => ['vmid' => 154, 'ip' => self::IP]],
            'specs' => ['vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40]]);
        $instance->setPassword('test-only-vm-secret');
        $media = ManagedCommunityDelivery::mediaFor(self::IP);
        $driver = app(ProxmoxClient::class);
        $advance = fn () => $driver->prepareCommunity($instance, $media);
        $this->assertFalse($advance());
        $this->assertSame([], $writes);
        unset($cfg['lock']);
        $this->assertFalse($advance());
        $this->assertStringEndsWith('/qemu/154/config', $writes[0][0]);
        $this->assertSame('test-only-vm-secret', $writes[0][1]['cipassword']);
        $this->assertStringContainsString('community-configured=1', $writes[0][1]['description']);
        $cfg = array_merge($cfg, $writes[0][1]);
        $this->assertFalse($advance());
        $this->assertStringEndsWith('/qemu/154/resize', $writes[1][0]);
        $this->assertSame('40G', $writes[1][1]['size']);
        $cfg['scsi0'] = 'local:vm-154-disk-0,size=40G';
        $this->assertFalse($advance());
        $this->assertStringEndsWith('/qemu/154/status/start', $writes[2][0]);
        $power = 'running';
        $this->assertTrue($advance());
        $this->assertCount(3, $writes);
    }

    public function test_only_the_delivered_owner_can_request_the_initial_application_password(): void
    {
        $makeCustomer = fn ($email) => Customer::create(['email' => $email, 'password' => 'test-password',
            'status' => 'active', 'locale' => 'fa']);
        $owner = $makeCustomer('owner@example.test');
        $service = Service::create(['customer_id' => $owner->id, 'name' => 'گفت‌وگوی سرورنت',
            'price' => 1000000, 'currency_code' => 'IRT', 'cycle' => 'monthly', 'tax_percent' => 0,
            'status' => 'awaiting_provision', 'provision_status' => 'running', 'cloud_image_key' => 'community',
            'provision_meta' => ['application' => 'community']]);
        $secret = 'fixture-app-owner-secret';
        $instance = CloudInstance::create(['service_id' => $service->id, 'provider' => 'proxmox',
            'provider_ref' => '154', 'ipv4' => self::IP, 'image_key' => 'community', 'location_code' => 'ir-tehran',
            'status' => 'running', 'meta' => ['public_domain' => 'chat-fixture.example.test', 'community' => [
                'state' => 'ready', 'password_enc' => Crypt::encryptString($secret)]]]);
        $instance->setPassword('fixture-clone-root-password');
        $instance->save();
        $url = route('account.cloud.community-access', $service, false);
        $this->actingAs($owner, 'customer')->post($url)->assertNotFound();
        $this->post(route('account.cloud.reveal', $service, false))->assertSessionMissing('revealed_root_password_'.$instance->id);
        $service->update(['status' => 'active', 'provision_status' => 'done']);
        $this->actingAs($makeCustomer('other@example.test'), 'customer')->post($url)->assertNotFound();
        $reveal = $this->actingAs($owner, 'customer')->post($url);
        $reveal->assertOk()->assertSee($secret);
        $this->assertStringContainsString('no-store', $reveal->headers->get('Cache-Control'));
        $this->assertArrayNotHasKey('community', $instance->toArray()['meta']);
        $this->get(route('account.cloud.show', $service, false))->assertDontSee($secret);
    }
}
