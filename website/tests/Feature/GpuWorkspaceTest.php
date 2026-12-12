<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\CloudLocation;
use App\Models\Setting;
use App\Services\Cloud\GpuWorkspace;
use App\Services\Cloud\SaladClient;
use Illuminate\Support\Facades\Http;

class GpuWorkspaceTest extends CloudProvisionTest
{
    private function notebook(): array
    {
        Http::preventStrayRequests();
        Setting::put('salad_branded_domain', 'servernet.cloud');
        Setting::putSecret('salad_gateway_secret', 'only-for-tests');
        Setting::putSecret('salad_api_key', 'fake-provider-key');
        Setting::put('salad_org', 'testing');
        Setting::put('salad_project', 'sample');
        CloudLocation::firstOrCreate(['code' => 'global-gpu'], ['country' => 'XX', 'is_active' => true, 'sort' => 1]);
        $plan = $this->plan('salad', ['provider_ref' => 'gc-1', 'provider_location' => 'global',
            'location_code' => 'global-gpu', 'gpu_model' => 'RTX 4090', 'gpu_count' => 1, 'is_interruptible' => true]);
        $service = $this->service($plan, ['cloud_image_key' => 'gpu-jupyter', 'status' => 'active', 'provision_status' => 'done']);
        $i = CloudInstance::create(['service_id' => $service->id, 'provider' => 'salad',
            'provider_ref' => 'sn-svc-'.$service->id, 'location_code' => 'global-gpu',
            'image_key' => 'gpu-jupyter', 'hostname' => 'sample-notebook.salad.cloud',
            'ipv4' => '203.0.113.12', 'status' => 'running', 'ready_notified_at' => now()]);
        $i->setPassword('notebook-fixture');
        $i->save();
        $this->actingAs($service->customer, 'customer');

        return [$service, $i, route('account.cloud.reveal', $service)];
    }

    public function test_private_launch_and_separate_api_reveal(): void
    {
        [$s, $i, $url] = $this->notebook();
        $token = $i->accessToken();
        $this->get(route('account.cloud.show', $s))->assertOk()->assertSee('id="gpu-workspace"', false)
            ->assertSee('gpu-workspace.js')->assertDontSee('notebook-fixture')->assertDontSee($token)
            ->assertDontSee('?sn_token=')->assertDontSee('ssh root')->assertDontSee('203.0.113.12')
            ->assertDontSee('salad.cloud')->assertDontSee(__('ui.cs_gpu_gate_token'));
        $this->get(route('account.services'))->assertOk()->assertSee('JupyterLab')->assertDontSee('sample-notebook');
        $expected = 'https://g-sample-notebook.servernet.cloud/lab?sn_token='.$token;
        $this->postJson($url, ['workspace' => 'open'])->assertOk()->assertExactJson(['url' => $expected]);
        $this->postJson($url, ['workspace' => 'api'])->assertOk()->assertExactJson(['gateway' => $token]);
        $this->assertFalse((bool) $i->fresh()->password_seen);
        $launch = $this->postJson($url, ['workspace' => 'launch'])->assertOk()
            ->assertExactJson(['url' => $expected, 'password' => 'notebook-fixture'])
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertSessionMissing('revealed_root_password_'.$i->id);
        $this->assertStringContainsString('no-store', $launch->headers->get('Cache-Control'));
        $this->assertTrue((bool) $i->fresh()->password_seen);
        $this->postJson($url, ['workspace' => 'password'])->assertOk()->assertExactJson(['password' => 'notebook-fixture']);
    }

    public function test_notebook_access_denies_another_owner_off_suspended_mismatched_target_and_wrong_app(): void
    {
        [$s, $i, $url] = $this->notebook();
        $this->actingAs($this->customer(), 'customer')->postJson($url, ['workspace' => 'launch'])->assertNotFound();
        $this->actingAs($s->customer, 'customer');
        $i->update(['status' => 'off']);
        $this->postJson($url, ['workspace' => 'launch'])->assertStatus(409);
        $this->post($url)->assertSessionHasErrors()->assertSessionMissing('revealed_root_password_'.$i->id);
        $i->update(['status' => 'running']);
        $s->update(['status' => 'suspended']);
        $this->postJson($url, ['workspace' => 'api'])->assertStatus(409);
        $s->update(['status' => 'active']);
        $i->update(['hostname' => 'example.invalid']);
        $this->postJson($url, ['workspace' => 'open'])->assertStatus(409);
        $i->update(['image_key' => 'gpu-ollama']);
        $this->postJson($url, ['workspace' => 'launch'])->assertNotFound();
        $this->assertFalse((bool) $i->fresh()->password_seen);
    }

    public function test_missing_gate_and_foreign_host_fail_closed(): void
    {
        [$s, $i, $url] = $this->notebook();
        Setting::put('salad_branded_domain', 'example.invalid');
        $this->assertNull(GpuWorkspace::origin($s, $i));
        Setting::put('salad_branded_domain', 'servernet.cloud');
        Setting::putSecret('salad_gateway_secret', '');
        $this->postJson($url, ['workspace' => 'launch'])->assertStatus(409)->assertDontSee('notebook-fixture');
    }

    private function node(): array
    {
        return ['id' => '35d43c5b-1e3c-4826-863f-3f53bf284953', 'state' => 'running', 'started' => true,
            'ready' => true, 'ssh_ip' => '8.8.8.8', 'ssh_port' => 22117,
            'ssh_host_key_fingerprint' => 'SHA256:'.str_repeat('A', 43), 'cpu_percent' => 124.55,
            'memory_usage_mb' => 1200, 'memory_usage_percent' => 45];
    }

    public function test_private_target_is_live_and_public_usage_excludes_connection_data(): void
    {
        [$s, $i] = $this->notebook();
        $group = ['name' => $i->provider_ref, 'current_state' => ['status' => 'running'],
            'networking' => ['dns' => $i->hostname]];
        Http::fake([
            'api.salad.com/*/instances' => Http::sequence()->push(['instances' => [$this->node()]])
                ->push(['instances' => []])->push(['instances' => [$this->node()]]),
            'api.salad.com/*' => Http::response($group),
        ]);
        $driver = app(SaladClient::class);
        $this->assertSame(22117, $driver->resolveSshTarget($i)['port']);
        $this->assertNull($driver->resolveSshTarget($i));
        $response = $this->getJson(route('account.cloud.status', $s))->assertOk();
        $response->assertJsonPath('ipv4', null)->assertJsonPath('gpu_usage.cpu', 124.6)
            ->assertJsonPath('gpu_usage.ram_mb', 1200)->assertDontSee('ssh_ip')->assertDontSee('8.8.8.8')
            ->assertDontSee('22117')->assertDontSee('SHA256:')->assertDontSee('fake-provider-key');
        Http::assertSentCount(6);
    }

    public function test_an_incomplete_or_ambiguous_endpoint_is_not_a_usable_target(): void
    {
        $node = $this->node();
        foreach ([[], [$node, $node], [['ready' => false] + $node], [['started' => false] + $node],
            [['state' => 'starting'] + $node], [['ssh_ip' => '127.0.0.1'] + $node], [['ssh_port' => 65536] + $node],
            [['ssh_host_key_fingerprint' => null] + $node], [['id' => 'bad'] + $node]] as $bad) {
            $this->assertNull(GpuWorkspace::sshTarget($bad));
        }
        $this->assertSame(['cpu' => null, 'ram_mb' => null, 'ram_percent' => 0.0],
            GpuWorkspace::usage(['memory_usage_mb' => -5, 'memory_usage_percent' => 0, 'ssh_ip' => '8.8.8.8']));
    }

    public function test_live_ed25519_suffix_is_normalized_without_accepting_arbitrary_suffixes(): void
    {
        $node = $this->node();
        $digest = $node['ssh_host_key_fingerprint'];
        foreach (['', ' (ED25519)'] as $suffix) {
            $node['ssh_host_key_fingerprint'] = $digest.$suffix;
            $this->assertSame($digest, GpuWorkspace::sshTarget([$node])['fingerprint']);
        }
        foreach ([' (unknown)', ' (ED25519) extra', ' (ED25519)'.PHP_EOL] as $suffix) {
            $node['ssh_host_key_fingerprint'] = $digest.$suffix;
            $this->assertNull(GpuWorkspace::sshTarget([$node]));
        }
    }

    public function test_language_parity(): void
    {
        $base = array_keys(require lang_path('fa/gpu-workspace.php'));
        foreach (['en', 'tr', 'az', 'ru', 'fr', 'ar'] as $lang) {
            $this->assertSame($base, array_keys(require lang_path($lang.'/gpu-workspace.php')));
        }
    }
}
