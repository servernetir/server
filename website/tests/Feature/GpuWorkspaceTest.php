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

    public function test_full_comfyui_launch_is_private_and_legacy_groups_keep_their_guide(): void
    {
        [$s, $i, $url] = $this->notebook();
        $s->update(['cloud_image_key' => 'gpu-comfyui']);
        $i->update(['image_key' => 'gpu-comfyui']);
        $this->assertTrue(GpuWorkspace::isFullComfy($i));
        $this->get(route('account.cloud.show', $s))->assertOk()->assertSee('id="gpu-workspace"', false)
            ->assertSee('ComfyUI · JupyterLab')->assertSee('Manager')->assertSee('Terminal')
            ->assertDontSee('notebook-fixture')->assertDontSee($i->accessToken())
            ->assertDontSee('/workflow/sd1.5')->assertDontSee('sample-notebook.salad.cloud');
        $this->get(route('account.services'))->assertOk()->assertSee('ComfyUI · JupyterLab')
            ->assertDontSee('notebook-fixture')->assertDontSee('sample-notebook');
        $response = $this->postJson($url, ['workspace' => 'launch'])->assertOk()
            ->assertExactJson(['url' => 'https://g-sample-notebook.servernet.cloud/lab?sn_token='.$i->accessToken(),
                'password' => 'notebook-fixture']);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->actingAs($this->customer(), 'customer')->postJson($url, ['workspace' => 'launch'])->assertNotFound();
        $i->setPassword(null);
        $this->assertFalse(GpuWorkspace::isNotebook($i));
        $i->fill(['image_key' => 'gpu-jupyter', 'meta' => ['gpu_app_ui' => 'comfyui-full']]);
        $this->assertTrue(GpuWorkspace::isFullComfy($i));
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

    public function test_broker_needs_owner_opt_in_signed_nonce_and_exact_allocation(): void
    {
        [$s, $i] = $this->notebook();
        $url = route('account.cloud.gpu-ssh', $s);
        $fp = 'SHA256:'.str_repeat('C', 43);
        $grant = ['action' => 'allow', 'fingerprint' => $fp];
        $this->post($url, $grant)->assertNotFound();
        $pair = sodium_crypto_sign_keypair();
        config(['gpu_ssh.services' => (string) $s->id, 'gpu_ssh.host' => 'fixture.servernet.cloud',
            'gpu_ssh.port' => '2244', 'gpu_ssh.host_pin' => 'SHA256:'.str_repeat('B', 43),
            'gpu_ssh.broker_verify_key' => base64_encode(sodium_crypto_sign_publickey($pair))]);
        $this->actingAs($this->customer(), 'customer')->post($url, $grant)->assertNotFound();
        $this->actingAs($s->customer, 'customer');
        $this->withSession(['impersonator_id' => 999])->post($url, $grant)->assertNotFound();
        session()->forget('impersonator_id');
        $this->post($url, ['action' => 'allow', 'fingerprint' => 'invalid'])->assertSessionHasErrors('gpu_ssh');
        $this->get(route('account.cloud.show', $s))->assertOk()->assertSee('gpu-ssh-fingerprint')
            ->assertDontSee('fixture.servernet.cloud');
        $group = ['name' => $i->provider_ref, 'current_state' => ['status' => 'running'],
            'networking' => ['dns' => $i->hostname]];
        $node = $this->node();
        Http::fake([
            'api.salad.com/*/instances' => Http::sequence()->push(['instances' => [$node]])
                ->push(['instances' => [$node]])
                ->push(['instances' => [['id' => '35d43c5b-1e3c-4826-863f-3f53bf284954'] + $node]]),
            'api.salad.com/*' => Http::response($group),
        ]);
        $request = function (string $body, bool $valid = true) use ($pair) {
            $sig = sodium_crypto_sign_detached($body, sodium_crypto_sign_secretkey($pair));

            return $this->call('POST', '/system/gpu-ssh-lease', [], [], [], [
                'CONTENT_TYPE' => 'text/plain', 'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_BROKER_SIGNATURE' => $valid ? base64_encode($sig) : 'invalid',
            ], $body);
        };
        $make = static fn ($fingerprint, $service, $age = 0) => "gpu-ssh-v1\n".(time() - $age)."\n"
            .bin2hex(random_bytes(16))."\ngpu-".$service."\n".$fingerprint;
        $request($make($fp, $s->id))->assertForbidden();
        Http::assertNothingSent();
        $this->post($url, $grant)->assertRedirect();
        $this->post($url, ['action' => 'allow', 'fingerprint' => 'SHA256:'.str_repeat('D', 43)])
            ->assertSessionHasErrors('gpu_ssh');
        $this->get(route('account.cloud.show', $s))->assertOk()->assertSee($fp)
            ->assertSee('gpu-'.$s->id.'@fixture.servernet.cloud')->assertDontSee('8.8.8.8');
        $body = $make($fp, $s->id);
        $request($body, false)->assertForbidden();
        $request($make($fp, $s->id, 60))->assertForbidden();
        $request($make('SHA256:'.str_repeat('D', 43), $s->id))->assertForbidden();
        $request($make($fp, $s->id + 1))->assertForbidden();
        $request($body)->assertOk()->assertJsonPath('service', 'gpu-'.$s->id)
            ->assertJsonPath('address', '8.8.8.8:22117')->assertJsonPath('key', $fp)
            ->assertDontSee('notebook-fixture')->assertDontSee('fake-provider-key');
        $request($body)->assertForbidden();
        $request($make($fp, $s->id))->assertForbidden();
        $s->update(['status' => 'suspended']);
        $request($make($fp, $s->id))->assertForbidden();
        $this->post($url, ['action' => 'revoke'])->assertRedirect();
        $s->update(['status' => 'active']);
        $request($make($fp, $s->id))->assertForbidden();
        Http::assertSentCount(6);
    }

    public function test_private_gpu_recipes(): void
    {
        [$s,$i] = $this->notebook();
        $path = storage_path('app/private/gpu-templates/'.$s->customer_id.'.enc');
        $this->assertFileDoesNotExist($path);
        try {
            $url = route('account.cloud.gpu-template',$s);
            $i->update(['status'=>'off']);
            $this->post($url,['slot'=>1,'task'=>'save','models'=>[0,2],'title'=>'my-private-template'])->assertRedirect();
            $this->assertStringNotContainsString('my-private-template',file_get_contents($path));
            $this->get(route('account.cloud.show',$s))->assertOk()->assertSee('my-private-template');
            $this->post($url,['slot'=>1,'task'=>'save','models'=>[0]])->assertStatus(409);
            $this->post($url,['slot'=>2,'task'=>'save','extra'=>'[["http://example.org","../x",1,"abc"]]'])->assertStatus(422);
            $download = ['slot'=>1,'task'=>'download'];
            $r=$this->post($url,$download)->assertOk()->assertDontSee('notebook-fixture')->assertSee('pika_h3')->assertDontSee('wan2.2_s2v');
            $this->assertSame(4,json_decode($r->getContent(),true)['nbformat']);
            $this->actingAs($this->customer(),'customer');
            $this->post($url,$download)->assertNotFound();
            $this->actingAs($s->customer,'customer');
            $this->post($url,['slot'=>1,'task'=>'remove'])->assertRedirect();
            $this->post($url,$download)->assertNotFound();
            $this->assertSame('off',$i->fresh()->status);
            Http::assertNothingSent();
        } finally {
            if (is_file($path)) unlink($path);
        }
    }
}
