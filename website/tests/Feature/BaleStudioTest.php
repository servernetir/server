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

class BaleStudioTest extends TestCase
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

    public function test_rejects_unsigned_expired_duplicate_cross_origin_and_replayed_launch(): void
    {
        $this->get('/bale/hermes')->assertOk()->assertSee('miniapp.js')->assertDontSee('bot-test-123');
        $raw = $this->launch();
        $this->post('/api/studio/bale/entry', ['initData' => $raw])->assertForbidden();
        foreach (['', $this->launch(-400), $this->launch(100), str_replace('711','733',$raw), $raw.'&user=bad'] as $invalid) {
            $this->begin($invalid)->assertForbidden();
        }
        $this->begin($raw)->assertRedirect()->assertSessionHas('studio_bale_pair');
        $this->begin($raw)->assertStatus(409);
        $this->get('/account/bale-studio')->assertRedirect();
    }

    public function test_pair_launch_draft_rotate_and_revoke(): void
    {
        [$customer] = $this->greenKey();
        $this->actingAs($customer, 'customer');
        $this->post('/account/bale-studio', ['action' => 'allow', 'nonce' => 'invalid'])->assertForbidden();
        $this->begin($this->launch())->assertRedirect();
        $this->get('/account/bale-studio')->assertOk()->assertSee('711');
        $nonce = session('studio_bale_pair.nonce');
        $this->post('/account/bale-studio', ['nonce' => $nonce, 'action' => 'allow', 'id' => '999'])
            ->assertOk()->assertSee('/auth/bale')->assertDontSee('sn_studio_');
        $links = app(StudioLink::class);
        $binding = $links->binding('711');
        $this->assertSame((string) $customer->id, $binding['id']);
        $this->bot('/start');
        Http::assertSent(fn ($r) => str_contains($r['text'] ?? '', 'سرویس فعال'));
        $this->bot('صفحه تماس سایتم را بساز');
        $view = $this->begin($this->launch())->assertOk();
        $ticket = $view->viewData('ticket');
        $url = '/api/studio/bale/exchange';
        $this->postJson($url, compact('ticket'))->assertUnauthorized();
        $form = ['ticket' => $ticket, 'client_secret' => config('studio.client_secret')];
        $result = $this->postJson($url, $form)->assertOk()->assertJsonPath('customer.id', (string) $customer->id)
            ->assertJsonPath('draft', 'صفحه تماس سایتم را بساز')->json();
        $this->postJson($url, $form)->assertForbidden();
        $proof = ['client_secret' => config('studio.client_secret'), 'subject' => (string) $customer->id,
            'link' => $binding['version'], 'digest' => hash('sha256', $result['access_token'])];
        $this->postJson('/api/studio/bale/check', $proof)->assertOk();
        $this->postJson('/api/studio/bale/check', ['subject' => '999'] + $proof)->assertForbidden();
        $next = $this->postJson($url, ['ticket' => $links->ticket($binding)] + $form)
            ->assertOk()->assertJsonPath('draft', '')->json();
        $this->postJson('/api/studio/bale/check', $proof)->assertForbidden();
        $dangling = $links->ticket($binding);
        $this->post('/account/bale-studio', ['action' => 'unlink', 'version' => $binding['version']])->assertRedirect();
        $this->assertNull($links->binding('711'));
        $this->assertFalse($customer->apiTokens()->usable()->where('token_hash', hash('sha256', $next['access_token']))->exists());
        $this->postJson($url, ['ticket' => $dangling] + $form)->assertForbidden();
    }

    public function test_owner_expense_button_outside_management_stays_private_and_posts_once(): void
    {
        $admin = User::create(['name'=>'Owner','email'=>'finance@example.test','password'=>bcrypt('x'),'role'=>'admin']);
        Setting::putSecret(AdminBaleGate::KEY_BIND, json_encode(['chat_id'=>'715','user_id'=>$admin->id,'at'=>now()->toIso8601String()]));
        Setting::put(AdminBaleGate::KEY_ENABLED, '1');
        $gate = app(AdminBaleGate::class);
        $url = '/bale/webhook/'.substr(hash('sha256', 'bot-test-123'), 0, 32);
        $this->bot('/expense', 715);
        Http::assertSent(fn ($r) => str_contains(json_encode($r->data()), 'v1:xc:server'));
        $this->postJson($url, ['update_id'=>700,'callback_query'=>[
            'id'=>'expense-button','data'=>'v1:xc:server','from'=>['id'=>715],
            'message'=>['message_id'=>55,'chat'=>['id'=>715,'type'=>'private']],
        ]])->assertOk();
        $this->assertSame('expense:server', $gate->flow());
        $this->bot('100', 715, ['forward_date'=>time()]);
        $this->bot('100', 715, ['chat'=>['id'=>715,'type'=>'group']]);
        $this->bot('100', 715, ['from'=>['id'=>777]]);
        $this->bot('100', 715, ['from'=>['id'=>715,'is_bot'=>true]]);
        $this->bot('-100', 715);
        $this->bot('12.50', 715);
        $this->bot('۱۰۰ '.str_repeat('م', 256), 715);
        $this->assertSame('expense:server', $gate->flow());
        $this->assertDatabaseCount('business_ledger', 0);
        $note = 'بابت دو فاکتور زیرساخت به مبلغ 539.4 لیر از حساب آزمایشی';
        $update = ['update_id'=>701,'message'=>['chat'=>['id'=>715,'type'=>'private'],
            'from'=>['id'=>715],'text'=>"3101000\n".$note]];
        $this->postJson($url, $update)->assertOk();
        $this->postJson($url, $update)->assertOk();
        $this->assertDatabaseHas('business_ledger', ['kind'=>'expense','amount'=>3101000,'note'=>$note,
            'currency_code'=>'IRT','category'=>'server','direction'=>'out','created_by'=>$admin->id]);
        $this->assertDatabaseCount('business_ledger', 1);
        $this->assertNull($gate->flow());
        $this->assertNull(cache(app(StudioLink::class)->key('owner', json_encode($gate->binding()))));
        Http::assertSent(fn ($r) => str_contains($r['text'] ?? '', 'هزینه ثبت شد'));
        $gate->armFlow('expense:other');
        $this->bot('/cancel', 715);
        $this->assertNull($gate->flow());
        $gate->armFlow('expense:server');
        $this->travel(11)->minutes();
        $this->assertFalse($gate->completeExpense('expense:server', fn () => $this->fail('Expired flow')));
        $this->assertDatabaseCount('business_ledger', 1);
    }

    public function test_only_bound_private_owner_can_switch_modes(): void
    {
        $admin = User::create(['name' => 'Owner', 'email' => 'admin@example.test', 'password' => bcrypt('x'), 'role' => 'admin']);
        Setting::putSecret(AdminBaleGate::KEY_BIND, json_encode(['chat_id' => '715', 'user_id' => $admin->id, 'at' => now()->toIso8601String()]));
        Setting::put(AdminBaleGate::KEY_ENABLED, '1');
        $this->bot('/manage', 715, ['forward_date' => time()]);
        $this->bot('/start', 715, ['chat' => ['type' => 'group', 'id' => 715]]);
        Http::assertNothingSent();
        $this->bot('/admin');
        $this->bot('/start', 715);
        Http::assertNotSent(fn ($r) => str_contains(json_encode($r->data()), '?manage='));
        $this->bot('/manage', 715);
        Http::assertSent(fn ($r) => (string) $r['chat_id'] === '715' && str_contains(json_encode($r->data()), '?manage='));
        $this->bot('/exit', 715);
        $this->assertNull(cache(app(StudioLink::class)->key('owner', json_encode(app(AdminBaleGate::class)->binding()))));
    }
}
