<?php
namespace Tests\Feature;
use App\Models\Setting;
use App\Services\Mcp\InfrastructureRead;
use App\Services\Mcp\IntegrationRead;
use App\Services\Mcp\IntegrationActions;
use App\Services\Mcp\ProviderLink;
use App\Services\Mcp\RelayHop;
use App\Services\Mcp\UpstreamMcp;
use App\Services\Mcp\CommandApprovals;
use App\Services\Mcp\AdminAccess;
use App\Models\User;
use Laravel\Passport\Token;
use Laravel\Passport\AccessToken;
use Illuminate\Support\Str;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class AdminMcpProxmoxTest extends TestCase
{
    use RefreshDatabase;
    public function test_verified_transport_and_safe_projection(): void
    {
        Setting::putSecret('proxmox_token_secret', 'fixture');
        Setting::put('proxmox_api_url', 'https://192.0.2.42:8006/api2/json/');
        Setting::put('proxmox_tls_server_name', 'pve.example.test');
        $observed = [];
        Http::fake(function ($request, $options) use (&$observed) {
            $observed = ['url' => $request->url(), 'options' => $options];
            return Http::response(['data' => [['vmid' => 123, 'status' => 'running', 'password' => 'private']]], 200);
        });
        $result = app(InfrastructureRead::class)->status('proxmox');
        $this->assertTrue($result['ok']);
        $this->assertStringStartsWith('https://pve.example.test:8006/api2/json/cluster/resources', $observed['url']);
        $this->assertSame(['pve.example.test:8006:192.0.2.42'], $observed['options']['curl'][CURLOPT_RESOLVE]);
        $this->assertTrue($observed['options']['verify']);
        $this->assertFalse($observed['options']['allow_redirects']);
        $this->assertSame([['vmid' => 123, 'status' => 'running']], $result['guests']);
    }
    public function test_invalid_upstream_cannot_be_successful(): void
    {
        Setting::putSecret('proxmox_token_secret', 'fixture');
        Setting::put('proxmox_api_url', 'https://pve.example.test:8006/api2/json');
        foreach ([Http::response('<html>Login</html>', 200), Http::response(['data' => ['wrong' => true]], 200),
            Http::response(['data' => [null]], 200), Http::response('', 302)] as $response) {
            Http::fake(['*' => $response]);
            $this->assertFalse(app(InfrastructureRead::class)->status('proxmox')['ok']);
        }
    }
    public function test_no_insecure_fallback(): void
    {
        Setting::putSecret('proxmox_token_secret', 'fixture');
        Setting::put('proxmox_api_url', 'http://pve.example.test:8006/api2/json');
        Http::fake();
        $this->assertFalse(app(InfrastructureRead::class)->status('proxmox')['ok']);
        Http::assertNothingSent();
    }

    public function test_relay_requires_current_observations_and_confirmed_country(): void
    {
        $row = ['at' => 1000, 'relay' => 1, 'exit_de' => 1, 'relay_ms' => 400];
        $this->assertTrue(IntegrationRead::relayStatus($row, 1010)['ok']);
        $this->assertFalse(IntegrationRead::relayStatus($row, 1200)['ok']);
        $this->assertFalse(IntegrationRead::relayStatus($row, 900)['ok']);
        $this->assertFalse(IntegrationRead::relayStatus(['exit_de' => -1] + $row, 1020)['ok']);
        $this->assertFalse(IntegrationRead::relayStatus([], 1000)['ok']);
        $command = "printf '%s' 'test' && echo example";
        $shell = RelayHop::wrap(['container' => 999, 'host' => '192.0.2.3', 'pin' => str_repeat('a',64)], $command);
        $this->assertStringContainsString('StrictHostKeyChecking=yes', $shell);
        $this->assertStringEndsWith(escapeshellarg($command), $shell);
    }

    public function test_invalid_commands_and_foreign_destinations_rejected_before_io(): void
    {
        Http::fake();
        foreach (['{"method":"GET","path":"https://example.test/"}','{"method":"GET","path":"/zones/../accounts"}',
            '{"method":"GET","path":"/zones","headers":{}}','{"method":"GET","path":"/accounts/id/tokens"}',
            '{"code":"return 1"}'] as $bad) {
            try {
                IntegrationActions::parse('cloudflare', $bad);
                $this->fail('Invalid command accepted');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(422, $e->getStatusCode());
            }
        }
        $this->assertSame('POST', IntegrationActions::parse('cloudflare', '{"method":"POST","path":"/zones/id/dns_records","body":{}}')->method);
        $this->assertSame('search_workflows', IntegrationActions::parse('n8n', '{"tool":"search_workflows"}')->tool);
        Http::assertNothingSent();
    }

    public function test_cloudflare_rpc_transport_and_no_raw_provider_data(): void
    {
        Setting::putSecret('cloudflare_token', 'fixture');
        Setting::put('cloudflare_zone_id', str_repeat('a', 32));
        Http::fake(function ($request, $options) {
            $this->assertSame('https://mcp.cloudflare.com/mcp', $request->url());
            $this->assertTrue($options['verify']);
            $this->assertFalse($options['allow_redirects']);
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer fixture'));
            if ($request['method'] === 'notifications/initialized') {
                return Http::response('', 202);
            }
            $data = match ($request['method']) {
                'initialize' => ['protocolVersion'=>'2025-06-18', 'capabilities'=>['tools'=>[]]],
                'tools/list' => ['tools'=>[['name'=>'execute']]],
                'tools/call' => ['content'=>[['text'=>'{"ok":true,"count":0,"private":"not-for-client"}']]],
            };
            $json = json_encode(['jsonrpc'=>'2.0','id'=>$request['id'],'result'=>$data]);
            return Http::response("event: message\ndata: ".$json."\n\n", 200, ['Content-Type'=>'text/event-stream']);
        });
        $result = app(InfrastructureRead::class)->status('cloudflare');
        $this->assertTrue($result['ok']);
        $this->assertSame(0, $result['dns_records']);
        $this->assertStringNotContainsString('not-for-client', json_encode($result));
        Http::assertSentCount(4);
    }

    public function test_failed_transport_never_implies_linked_workflows(): void
    {
        Http::fake(['*' => Http::response(['status'=>'ok'])]);
        $r = app(InfrastructureRead::class)->status('n8n');
        $this->assertTrue($r['ready']);
        $this->assertFalse($r['ok']);
        $this->assertSame('oauth_required', $r['code']);
        Http::assertSentCount(1);
    }

    public function test_oauth_state_is_bound_to_session_and_single_use(): void
    {
        Setting::put('mcp_admin_owner_user_id','11');
        Http::fake(['*/register'=>Http::response(['client_id'=>'mock-client'],201),
            '*/token'=>Http::response(['access_token'=>'mock-access','expires_in'=>3600])]);
        $link = new ProviderLink('n8n');
        $req = \Illuminate\Http\Request::create('/admin/mcp/n8n/connect','POST');
        $req->setLaravelSession(app('session')->driver());
        parse_str(parse_url($link->begin($req), PHP_URL_QUERY), $params);
        $this->assertSame('S256', $params['code_challenge_method']);
        $req->query->set('state', $params['state']);
        $req->query->set('code','mock-code');
        $link->complete($req);
        $this->assertTrue($link->linked());
        $this->assertStringNotContainsString('mock-access', Setting::get('mcp_admin_n8n_oauth'));
        $this->assertSame('mock-access', $link->access());
        try {
            $link->complete($req);
            $this->fail('Callback was replayed');
        } catch (\RuntimeException $e) {
            $this->assertSame('authorization_failed', $e->getMessage());
        }
        Http::assertSentCount(2);
        $link->forget($req);
        $this->assertFalse($link->linked());
    }

    public function test_only_enrolled_client_can_submit_and_replay_a_provider_command(): void
    {
        $user = User::factory()->create(['role'=>'admin']);
        Setting::put('mcp_admin_enabled','1');
        Setting::put('mcp_admin_owner_user_id', (string) $user->id);
        Setting::put('mcp_admin_user_ids', json_encode([$user->id]));
        Setting::putSecret('cloudflare_token','synthetic');
        $scopes = [AdminAccess::READ,AdminAccess::EXECUTE];
        $id = Str::random(80);
        $client = (string) Str::uuid();
        Token::create(['id'=>$id,'user_id'=>$user->id,'client_id'=>$client,'scopes'=>$scopes,'revoked'=>false,'expires_at'=>now()->addHour()]);
        $user->withAccessToken(new AccessToken(['oauth_access_token_id'=>$id,'oauth_user_id'=>(string) $user->id, 'oauth_scopes'=>$scopes]));
        $actions = app(CommandApprovals::class);
        $op = '{"method":"GET","path":"/zones"}';
        $this->assertFalse(IntegrationActions::permitted($user));
        Setting::put('mcp_admin_integrations_client',hash('sha256',$user->id.'|'.$client));
        $this->assertTrue(IntegrationActions::permitted($user));
        Setting::put('mcp_admin_ssh_auto_approve','0');
        $request = $actions->request($user,'cloudflare',$op);
        $this->assertSame('awaiting_owner_approval', $request['status']);
        $actions->approve($user, $request['id']);
        $rpc = fn ($id, $result) => ['jsonrpc'=>'2.0','id'=>$id,'result'=>$result];
        Http::fakeSequence()->push($rpc(1,['protocolVersion'=>'2025-06-18','capabilities'=>['tools'=>[]]]))
            ->push('',202)->push($rpc(2,['tools'=>[['name'=>'execute']]]))
            ->push($rpc(3,['content'=>[['text'=>'{"success":true,"result":[{"name":"example.test","token":"hidden"}]}']]]));
        $one = $actions->execute($user,$request['id']);
        $this->assertTrue($one['ok']);
        $this->assertArrayNotHasKey('token',$one['data']['result'][0]);
        $this->assertTrue($actions->execute($user,$request['id'])['replayed']);
        Http::assertSentCount(4);
    }

    public function test_provider_connect_finishes_post_locally_then_links_to_the_provider(): void
    {
        $owner = User::factory()->create(['role'=>'admin']);
        Setting::put('mcp_admin_enabled','1');
        Setting::put('mcp_admin_owner_user_id',(string) $owner->id);
        Setting::put('mcp_admin_user_ids',json_encode([$owner->id]));
        Http::fake(['*/register'=>Http::response(['client_id'=>'test-client'],201)]);
        foreach (['n8n' => 'https://flow.servernet.cloud/mcp-oauth/authorize',
            'cloudflare' => 'https://mcp.cloudflare.com/authorize'] as $name => $url) {
            $r = $this->actingAs($owner, 'web')->post('/admin/mcp/'.$name.'/connect');
            $r->assertOk()->assertViewIs('mcp-admin.provider')->assertSee($url, false)
                ->assertSee('code_challenge_method=S256', false)->assertDontSee('code_verifier', false)
                ->assertHeader('Referrer-Policy', 'no-referrer');
            $this->assertFalse($r->headers->has('Location'));
        }
        Http::assertSentCount(2);
    }
}
