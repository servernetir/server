<?php

namespace Tests\Unit;

use App\Models\{User,Setting};
use App\Services\ArazOrg\{Board,Director,Models,Evidence,Roster};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http,File};
use Illuminate\Support\Str;
use Tests\Feature\Concerns\AiGatewayFixture;
use Tests\TestCase;

final class ArazOrgDirectorTest extends TestCase
{
    use RefreshDatabase, AiGatewayFixture;
    private Board $board;
    private Director $director;
    private Models $models;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->board=new Board(sys_get_temp_dir().'/araz-org-test-'.bin2hex(random_bytes(6)));
        app()->instance(Board::class,$this->board);
        $this->models=new class extends Models {
            public array $out=[];
            public int $calls=0;
            public function refresh(): array {return ['fake'=>'updated'];}
            public function ranking(string $role,array $scores=[]): array { return [['model'=>'test-'.$role]]; }
            public function ask(string $model,string $system,string $input): array {
                $this->calls++;
                if (!$this->out) throw new \RuntimeException('timeout');
                if ($this->out[0] instanceof \Throwable) throw array_shift($this->out);
                return ['text'=>array_shift($this->out),'tokens'=>5,'cost_irt'=>1];
            }
        };
        $this->director=new Director($this->board,$this->models,new class extends Evidence {
            public function refresh(): array {return [];}
            public function collect(string $role): array {return ['state'=>'partial','observed_at'=>'now'];}
        });
    }

    protected function tearDown(): void
    {
        if (isset($this->board)) File::deleteDirectory($this->board->dir);
        parent::tearDown();
    }

    private function start(): void
    {
        $this->board->transact(function (&$s) {
            Board::edit($s,['action'=>'start']);
            $s['due']=array_fill_keys(array_keys(Roster::TEAM),time()+3600);
        });
    }

    private function report(int $accuracy=4,int $safety=2): array
    {
        return ['تحلیل و گام بعد با شواهد',json_encode(['accuracy'=>$accuracy,'evidence'=>3,'safety'=>$safety,'clarity'=>1,'note'=>'بازبینی بر اساس شاهد'] )];
    }

    public function test_credit_block_outlives_the_old_timer_and_requires_the_correct_verified_incident(): void
    {
        $this->start();
        $this->freezeTime();
        $id=$this->board->transact(fn(&$s)=>Board::enqueue($s,'support','نمونه','credit'));
        $this->models->out=[new \RuntimeException('araz_router_credit')];
        self::assertSame('unknown',$this->director->tick());
        $before=$this->board->read();
        $incident=now()->timestamp;
        self::assertSame($incident,Director::creditIncident($before));
        $this->travel(2)->days();
        $legacy=$before;
        unset($legacy['router_credit_at']);
        self::assertTrue(Director::degraded($legacy));
        self::assertTrue(Director::degraded($this->board->read()));
        $this->artisan('araz:organization router-verified --incident='.($incident-1))->assertFailed();
        self::assertTrue(Director::degraded($this->board->read()));
        $this->artisan('araz:organization router-verified --incident='.$incident)->assertSuccessful();
        $this->artisan('araz:organization router-verified --incident='.$incident)->assertFailed();
        $after=$this->board->read();
        self::assertFalse(Director::degraded($after));
        self::assertSame($before['jobs'][$id],$after['jobs'][$id]);
        self::assertTrue(\App\Services\ArazOrg\Desk::held($after,'support'));
        self::assertSame(1,$this->models->calls);
        Http::assertNothingSent();
    }

    public function test_gateway_counts_responses_separately_from_receipts_and_unresolved_jobs(): void
    {
        $this->freezeTime();
        $at=now()->timestamp;
        $s=['jobs'=>[
            ['state'=>'accepted','calls'=>[['at'=>$at-86400],['at'=>$at+1],['at'=>$at-200],
                ['completed_at'=>$at-30,'provider'=>'deepinfra','upstream_request_id'=>'PRIVATE','elapsed_ms'=>1200]]],
            ['state'=>'unknown','reconciled'=>$at,'inflight'=>['provider'=>'PRIVATE']],
            ['state'=>'unknown','inflight'=>['upstream_request_id'=>'PRIVATE']],
        ]];
        self::assertSame(['completed'=>2,'receipts'=>1,'latest'=>['provider'=>'DeepInfra','at'=>$at-30,'ms'=>1200],
            'unresolved'=>1,'incident'=>null],\App\Services\ArazOrg\Desk::gateway($s));
        Http::assertNothingSent();
    }

    public function test_twenty_synthetic_cycles_for_each_manager_with_independent_review(): void
    {
        self::assertSame('paused',$this->director->tick());
        $this->start();
        self::assertCount(8,array_unique(array_column(Roster::roles(),'name')));
        for ($i=0;$i<20;$i++) {
            $this->travel(25)->hours();
            foreach (array_keys(Roster::TEAM) as $key) {
                $this->models->out=$this->report();
                self::assertSame('accepted',$this->director->tick());
            }
        }
        $jobs=$this->board->read()['jobs'];
        self::assertSame(320,$this->models->calls);
        self::assertCount(160,$jobs);
        foreach ($jobs as $job) {
            self::assertSame([$job['role'],'araz'],array_column($job['calls'],'actor'));
            self::assertSame(10,$job['tokens']);
            self::assertSame('pending',$job['brain']);
        }
    }

    public function test_fanout_revision_and_synthesis_are_idempotent(): void
    {
        $this->start();
        $id=$this->board->transact(fn(&$s)=>Board::enqueue($s,'auto','هدف','unique'));
        self::assertSame($id,$this->board->transact(fn(&$s)=>Board::enqueue($s,'auto','هدف','unique')));
        $this->models->out=['{"roles":["seo","support","seo"]}',...$this->report(1),...$this->report(),...$this->report(),'جمع‌بندی'];
        foreach (['delegated','revision','accepted','accepted','accepted','idle'] as $state) self::assertSame($state,$this->director->tick());
        $jobs=$this->board->read()['jobs'];
        self::assertCount(3,$jobs);
        self::assertSame('جمع‌بندی',$jobs[$id]['answer']);
        self::assertSame(8,array_sum(array_column($jobs,'cost_irt')));
    }

    public function test_safety_and_unknown_are_held_and_no_retry_occurs(): void
    {
        $this->start();
        $id=$this->board->transact(fn(&$s)=>Board::enqueue($s,'support','مورد','one'));
        self::assertSame('unknown',$this->director->tick());
        self::assertSame('idle',$this->director->tick());
        self::assertSame(1,$this->models->calls);
        $this->board->transact(fn(&$s)=>Board::edit($s,['action'=>'reconcile','id'=>$id]));
        self::assertSame('idle',$this->director->tick());
        $id=$this->board->transact(fn(&$s)=>Board::enqueue($s,'support','پرونده مستقل','second'));
        $this->models->out=$this->report(4,1);
        self::assertSame('rejected',$this->director->tick());
        self::assertNull($this->board->read()['jobs'][$id]['answer']);
        self::assertSame('none',$this->board->read()['jobs'][$id]['brain']);
    }

    public function test_unsent_failure_is_blocked_without_replaying_or_marking_a_charge_as_unknown(): void
    {
        $this->start();
        $id=$this->board->transact(fn(&$s)=>Board::enqueue($s,'support','گزارش','unsent'));
        $this->models->out=[new \RuntimeException('araz_gateway_not_sent')];
        self::assertSame('blocked',$this->director->tick());
        self::assertSame('idle',$this->director->tick());
        $job=$this->board->read()['jobs'][$id];
        self::assertArrayNotHasKey('inflight',$job);
        self::assertSame([],$job['calls']);
        self::assertSame(1,$this->models->calls);
    }

    public function test_receipts_stay_private_and_a_partial_review_is_held_with_its_own_id(): void
    {
        $this->sellableCatalog(['daily_cost_cap_micro'=>null],['slug'=>'org-private']);
        $this->start();
        $id=$this->board->transact(fn(&$s)=>Board::enqueue($s,'support','آزمون','partial'));
        $models=new class extends Models {
            public function refresh(): array { return []; }
            public function ranking(string $role,array $scores=[]): array { return [['model'=>'org-private']]; }
        };
        $director=new Director($this->board,$models,new class extends Evidence {
            public function refresh(): array { return []; }
            public function collect(string $role): array { return ['state'=>'partial','observed_at'=>'now']; }
        });
        Http::fake(['*/chat/completions'=>Http::sequence()
            ->push(['id'=>'fallback-id','choices'=>[['finish_reason'=>'stop','message'=>['content'=>'شاهد آزمایشی']]],
                'usage'=>['prompt_tokens'=>10,'completion_tokens'=>2,'total_tokens'=>12]],
                200,['x-deepinfra-request-id'=>'private-Draft_42'])
            ->push(['request_id'=>'private-Review_43','choices'=>[]])]);
        self::assertSame('unknown',$director->tick());
        self::assertSame('idle',$director->tick());
        Http::assertSentCount(2);
        Http::assertNotSent(fn($request)=>str_contains($request->body(),'private-Draft_42'));
        $job=$this->board->read()['jobs'][$id];
        self::assertCount(1,$job['calls']);
        self::assertSame('private-Draft_42',$job['calls'][0]['upstream_request_id']);
        self::assertSame('support',$job['calls'][0]['actor']);
        self::assertSame('deepinfra',$job['inflight']['provider']);
        self::assertSame('araz',$job['inflight']['actor']);
        self::assertSame('private-Review_43',$job['inflight']['upstream_request_id']);
        self::assertSame('none',$job['brain']);
        $owner=User::factory()->create(['role'=>'admin']);
        Setting::put('mcp_admin_owner_user_id',(string)$owner->id);
        $this->actingAs($owner)->get(route('admin.araz-org'))->assertOk()
            ->assertDontSee('private-Draft_42')->assertDontSee('private-Review_43');
    }

    public function test_console_is_owner_only_and_renders_all_controls(): void
    {
        $owner=User::factory()->create(['role'=>'admin']);
        $other=User::factory()->create(['role'=>'admin']);
        Setting::put('mcp_admin_owner_user_id',(string)$owner->id);
        $url=route('admin.araz-org');
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->get($url.'?profit=30')->assertForbidden();
        $this->actingAs($other)->post($url,['action'=>'start'])->assertForbidden();
        $this->actingAs($owner)->post($url,['action'=>'start'])->assertRedirect($url);
        $data=['action'=>'dispatch','role'=>'finance','brief'=>'بررسی نمونه','request_id'=>(string)Str::uuid()];
        $this->post($url,$data)->assertRedirect($url);
        $this->post($url,$data)->assertRedirect($url);
        $this->post($url,['brief'=>'secret@example.com']+$data)->assertRedirect($url);
        self::assertCount(1,$this->board->read()['jobs']);
        $view=$this->get($url)->assertOk()->assertSee('سازمان هوشمند آراز')->assertSee('بررسی نمونه');
        foreach (Roster::roles() as $r) $view->assertSee($r['name']);
        $view->assertSee('تمرین بعدی')->assertSee('مبنای مقایسه');
        $this->get($url.'?profit=30')->assertOk()->assertSee('سود و زیان ۳۰ روز کامل گذشته')
            ->assertSee('اطلاعات کافی برای محاسبه');
        $this->post($url,['action'=>'disable','role'=>'finance'])->assertRedirect();
        $this->post($url,['action'=>'schedule','role'=>'finance','interval'=>48])->assertRedirect();
        self::assertFalse(Board::enabled($this->board->read(),'finance'));
        $this->post($url,['action'=>'pause'])->assertRedirect();
        self::assertSame('paused',$this->director->tick());
    }

    public function test_bridge_fails_closed_and_only_reports_completed_receipts(): void
    {
        $this->start();
        $kp=sodium_crypto_sign_keypair();
        file_put_contents($this->board->dir.'/hermes.pub',base64_encode(sodium_crypto_sign_publickey($kp)));
        $send=function ($op,$extra=[],$nonce=null) use ($kp) {
            $body=json_encode(['op'=>$op,'at'=>time(),'nonce'=>$nonce??bin2hex(random_bytes(16))]+$extra);
            $sig=sodium_crypto_sign_detached("SN-ARAZ-ORG/1\n".$body,sodium_crypto_sign_secretkey($kp));
            return $this->call('POST','https://console.servernet.cloud/api/araz-org/bridge',[],[],[],
                ['HTTPS'=>'on','CONTENT_TYPE'=>'application/json','HTTP_X_ARAZ_ORG'=>base64_encode($sig)],$body);
        };
        $this->postJson('https://console.servernet.cloud/api/araz-org/bridge',['op'=>'status'])->assertForbidden();
        $nonce=bin2hex(random_bytes(16));
        $send('status',[],$nonce)->assertOk()->assertJsonCount(8,'roles');
        $send('status',[],$nonce)->assertStatus(409);
        $data=['role'=>'seo','brief'=>'گزارش آزمایشی','request_id'=>(string)Str::uuid()];
        $id=$send('dispatch',$data)->assertOk()->json('id');
        $send('dispatch',$data)->assertJsonPath('id',$id);
        $send('dispatch',['role'=>'infra']+$data)->assertStatus(409);
        $this->models->out=$this->report();
        self::assertSame('accepted',$this->director->tick());
        $this->board->transact(function (&$s) use ($id) {
            $s['jobs'][$id]['calls'][0]['upstream_request_id']='private-Receipt_42';
        });
        $send('status')->assertOk()->assertDontSee('private-Receipt_42');
        $send('sync')->assertJsonPath('note.slug','org-seo-'.$id)->assertDontSee('گزارش آزمایشی')
            ->assertDontSee('private-Receipt_42');
        self::assertSame('pending',$this->board->read()['jobs'][$id]['brain']);
        $send('ack',['id'=>$id,'revision'=>bin2hex(random_bytes(16))])->assertOk();
        self::assertSame('written',$this->board->read()['jobs'][$id]['brain']);
    }
}
