<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Bale\Admin\AdminBaleGate;
use App\Services\Bale\StudioLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\AiGatewayFixture;
use Tests\TestCase;

class BaleInlineTest extends TestCase
{
    use RefreshDatabase, AiGatewayFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sellableCatalog();
        config(['studio.enabled' => true, 'studio.client_secret' => str_repeat('s', 48),
            'studio.client_id' => 'servernet-studio', 'studio.redirect_uri' => 'https://studio.servernet.cloud/auth/callback',
            'services.bale.token' => 'bot-test-123', 'services.n8n.chat_webhook' => null]);
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 900]])]);
    }

    private function launch(int $offset = 0, int $id = 711): string
    {
        $params = ['auth_date' => time()+$offset, 'query_id' => bin2hex(random_bytes(5)),
            'user' => json_encode(['id' => $id, 'first_name' => 'Sara'])];
        $data = 'auth_date='.$params['auth_date']."\nquery_id=".$params['query_id']."\nuser=".$params['user'];
        return http_build_query($params + ['hash' => hash_hmac('sha256', $data, hash_hmac('sha256', 'bot-test-123', 'WebAppData', true))]);
    }

    private function begin(string $raw)
    {
        return $this->withHeader('Origin', 'https://servernet.cloud')->post('/api/studio/bale/entry', ['initData' => $raw]);
    }

    private function bot(string $text, int $id = 711, array $extra = []): void
    {
        $this->postJson('/bale/webhook/'.substr(hash('sha256', 'bot-test-123'), 0, 32),
            ['update_id' => random_int(1000, 99999999), 'message' => $extra + [
                'chat' => ['id' => $id, 'type' => 'private'], 'from' => ['id' => $id], 'text' => $text,
            ]])->assertOk();
    }

    private function tap(string $key, int $from = 711, ?int $chat = null): void
    {
        $this->postJson('/bale/webhook/'.substr(hash('sha256', 'bot-test-123'),0,32), [
            'callback_query'=>['id'=>bin2hex(random_bytes(8)), 'from'=>['id'=>$from], 'data'=>'sn:'.$key,
                'message'=>['chat'=>['id'=>$chat ?? $from,'type'=>'private']]],
        ])->assertOk();
    }

    private function confirm(): string
    {
        $rows = Http::recorded()->last()[0]->data()['reply_markup']['inline_keyboard'];
        $this->assertStringStartsWith('sn:confirm:', $rows[0][0]['callback_data']);
        return substr($rows[0][0]['callback_data'], 3);
    }

    public function test_registered_iran_and_cloud_origins_use_pinned_cloud_post_and_no_console_or_301(): void
    {
        [$customer]=$this->greenKey();
        app(StudioLink::class)->link($customer,'711',false);
        foreach (['https://servernet.ir','https://servernet.cloud'] as $host) {
            $this->get($host.'/bale/hermes')->assertOk()->assertSee("fetch('https://servernet.cloud/bale/hermes/inline'",false)
                ->assertSee('target="studio_',false)->assertSee('id="workspace"',false)
                ->assertDontSee('console.servernet.cloud');
            $this->withHeader('Origin', $host)->postJson($host.'/bale/hermes/inline',['initData'=>$this->launch()])
                ->assertOk()->assertJsonStructure(['ticket']);
        }
        foreach (['null','https://not.servernet.ir','http://servernet.ir','https://servernet.cloud'] as $bad) {
            $this->withHeader('Origin',$bad)->postJson('https://servernet.ir/bale/hermes/inline',['initData'=>$this->launch()])
                ->assertForbidden();
        }
    }

    public function test_new_menu_opens_registered_mini_app_and_uses_only_private_callbacks_for_account(): void
    {
        $this->bot('/start');
        $rows=Http::recorded()->last()[0]->data()['reply_markup']['inline_keyboard'];
        $this->assertSame('https://servernet.ir/bale/hermes',$rows[0][0]['web_app']['url']);
        foreach (array_slice($rows,1) as $row) {
            foreach ($row as $button) {
                $this->assertStringStartsWith('sn:',$button['callback_data']);
                $this->assertArrayNotHasKey('url',$button);
            }
        }
    }

    public function test_registered_gateway_allows_only_one_exact_credentialless_origin_and_valid_proof(): void
    {
        $target='https://servernet.cloud/bale/hermes/inline';
        $origin='https://servernet.ir';
        $form=['Content-Type'=>'application/x-www-form-urlencoded;charset=UTF-8','Accept'=>'application/json'];
        [$customer]=$this->greenKey();
        app(StudioLink::class)->link($customer,'711',false);
        $raw=$this->launch();
        foreach (['null','http://servernet.ir','https://www.servernet.ir','https://servernet.ir.example'] as $bad) {
            $this->post($target,['initData'=>$raw],['Origin'=>$bad]+$form)
                ->assertForbidden()->assertHeaderMissing('Access-Control-Allow-Origin');
        }
        $this->post($target,['initData'=>'invalid'],['Origin'=>$origin]+$form)
            ->assertForbidden()->assertHeader('Access-Control-Allow-Origin',$origin);
        $this->post($target,['initData'=>$raw],['Origin'=>$origin]+$form)
            ->assertOk()->assertHeader('Access-Control-Allow-Origin',$origin)
            ->assertHeaderMissing('Access-Control-Allow-Credentials')->assertJsonStructure(['ticket']);
        $this->post($target,['initData'=>$raw],['Origin'=>$origin]+$form)->assertStatus(409);
        $new=$this->post($target,['initData'=>$this->launch(0,712)],['Origin'=>$origin]+$form)
            ->assertOk()->assertJsonStructure(['pending'])->json('pending');
        $this->post($target,['pending'=>$new,'action'=>'contact'],['Origin'=>$origin]+$form)
            ->assertOk()->assertJson(['waiting'=>true])->assertHeader('Access-Control-Allow-Origin',$origin);
    }

    public function test_only_same_tab_may_recover_a_matching_live_grant_without_reusing_a_ticket(): void
    {
        [$customer]=$this->greenKey();
        $links=app(StudioLink::class);
        $link=$links->link($customer,'711',false);
        $url='https://servernet.cloud/bale/hermes/inline';
        $form=['Origin'=>'https://servernet.ir','Content-Type'=>'application/x-www-form-urlencoded;charset=UTF-8','Accept'=>'application/json'];
        $raw=$this->launch();
        $frame=['initData'=>$raw,'tab'=>bin2hex(random_bytes(32))];
        $issued=$this->post($url,$frame,$form)->assertOk()->json('ticket');
        $this->post($url,['initData'=>$raw],$form)->assertStatus(409);
        $this->post($url,['tab'=>str_repeat('e',64),'initData'=>$raw],$form)->assertStatus(409);
        $this->postJson($url,$frame,['Origin'=>'https://servernet.cloud'])->assertStatus(409);
        $this->post($url,['tab'=>$frame['tab'],'initData'=>$raw.'x'],$form)->assertForbidden();
        for ($i=0;$i<4;$i++) {
            $next=$this->post($url,$frame,$form)->assertOk()->json('ticket');
            $this->assertNotSame($issued,$next);
            $issued=$next;
        }
        $this->post($url,$frame,$form)->assertStatus(409);
        $frame['initData']=$this->launch();
        $this->post($url,$frame,$form)->assertOk();
        $links->unlink($link);
        $this->post($url,$frame,$form)->assertForbidden();
        $links->link($customer,'711',false);
        $this->post($url,$frame,$form)->assertForbidden();
        $new=['initData'=>$this->launch(0,713),'tab'=>bin2hex(random_bytes(32))];
        $p=$this->post($url,$new,$form)->assertOk()->json('pending');
        $this->post($url,$new,$form)->assertOk()->assertJson(['pending'=>$p]);
        $this->travel(181)->seconds();
        $this->post($url,$new,$form)->assertStatus(409);
    }

    public function test_inline_phone_confirmation_needs_bale_own_contact_once_and_never_a_browser(): void
    {
        [$c] = $this->greenKey();
        $c->forceFill(['phone'=>'09120000010','phone_verified_at'=>now()])->save();
        $path = '/api/studio/bale/inline';
        $this->get('/bale/hermes')->assertOk()->assertDontSee('console.servernet.cloud')->assertDontSee('window.top===')
            ->assertSee('/auth/bale/embedded')->assertSee('requestContact');
        $this->postJson($path,['initData'=>$this->launch()])->assertForbidden();
        $this->withHeader('Origin','https://servernet.cloud');
        $raw = $this->launch();
        $pending = $this->postJson($path,['initData'=>$raw])->assertOk()->json('pending');
        $this->assertNotEmpty($pending);
        $this->postJson($path,['initData'=>$raw])->assertStatus(409);
        $this->postJson($path,['pending'=>$pending,'action'=>'contact'])->assertJsonPath('waiting',true);
        $this->bot('',711,['contact'=>['user_id'=>712,'phone_number'=>'+989120000010']]);
        $this->bot('',711,['forward_date'=>time(),'contact'=>['user_id'=>711,'phone_number'=>'09120000010']]);
        $links = app(StudioLink::class);
        $this->assertNull($links->binding('711'));
        $this->bot('',711,['contact'=>['user_id'=>711,'phone_number'=>'+989120000010']]);
        $this->assertSame((string) $c->id, $links->binding('711')['id']);
        $ticket=$this->postJson($path,compact('pending'))->assertOk()->json('ticket');
        $this->assertSame(64,strlen($ticket));
        $this->postJson($path,compact('pending'))->assertForbidden();
        $this->postJson($path,['initData'=>$this->launch()])->assertOk()->assertJsonStructure(['ticket'])->assertJsonMissingPath('pending');
        $c->forceFill(['phone'=>'09120000011'])->save();
        $this->postJson($path,['initData'=>$this->launch()])->assertForbidden();
    }

    public function test_owner_recognition_needs_independent_existing_bindings_and_respects_disconnect(): void
    {
        [$customer] = $this->greenKey();
        $customer->forceFill(['phone'=>'09120000060','phone_verified_at'=>now(),'email_verified_at'=>now()])->save();
        $u = User::create(['name'=>'Owner','email'=>$customer->email,'password'=>bcrypt('x'),'role'=>'admin']);
        $u->forceFill(['login_sms_phone'=>$customer->phone,'login_sms_confirmed_at'=>now()])->save();
        \App\Models\BaleContact::create(['mobile'=>$customer->phone,'chat_id'=>'711','linked_at'=>now()]);
        $accounts=app(\App\Services\Bale\BaleAccount::class);
        $this->assertNull($accounts->resolve('711'));
        Setting::putSecret(AdminBaleGate::KEY_BIND, json_encode(['chat_id'=>'711','user_id'=>$u->id,'at'=>now()->toIso8601String()]));
        Setting::put(AdminBaleGate::KEY_ENABLED,'1');
        $link=app(\App\Services\Bale\BaleAccount::class)->resolve('711');
        $this->assertSame((string)$customer->id,$link['id']);
        $this->bot('/unlink');
        $this->assertNull($accounts->resolve('711'));
    }

    public function test_native_menu_ticket_workflow_private_and_idempotent(): void
    {
        [$owner]=$this->greenKey();
        [$foreign]=$this->greenKey();
        app(StudioLink::class)->link($owner,'711',false);
        $other=$foreign->tickets()->create(['department'=>'technical','priority'=>'normal','subject'=>'hidden-foreign','status'=>'open']);
        $this->tap('tickets',711,712);
        Http::assertNothingSent();
        $this->bot('/start');
        foreach (['services','domains','tickets','wallet','account','show:'.$other->id,'reply:'.$other->id] as $action) {
            $this->tap($action);
        }
        Http::assertNotSent(fn($r)=>str_contains(json_encode($r->data(),JSON_UNESCAPED_SLASHES),'https://console.servernet.cloud')
            || str_contains(json_encode($r->data()),'hidden-foreign'));
        $this->tap('new:technical');
        $this->bot('خطای سایت');
        $this->bot('صفحه اصلی باز نمی‌شود');
        $this->assertSame(0,$owner->tickets()->count());
        $nonce=$this->confirm();
        $this->tap($nonce);
        $this->tap($nonce);
        $ticket=$owner->tickets()->sole();
        $this->assertSame(1,$ticket->messages()->count());
        $ticket->addMessage('staff',null,'Test','hidden-internal',true);
        $this->tap('show:'.$ticket->id);
        Http::assertNotSent(fn($r)=>str_contains(json_encode($r->data()),'hidden-internal'));
        $this->tap('close:'.$ticket->id);
        $this->tap($this->confirm());
        $this->assertTrue($ticket->fresh()->isClosed());
        $this->tap('reply:'.$ticket->id);
        $this->bot('هنوز برقرار است');
        $this->tap($this->confirm());
        $this->assertTrue($ticket->fresh()->isOpen());
        $this->assertSame(2,$ticket->visibleMessages()->count());
        $this->assertSame(0,$other->messages()->count());
    }
}
