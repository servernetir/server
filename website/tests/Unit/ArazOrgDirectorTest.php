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

    public function test_private_support_draft_requires_all_case_checks_even_for_a_perfect_score(): void
    {
        $this->start();
        $id=$this->board->transact(fn(&$s)=>\App\Services\ArazOrg\Desk::chat($s,[
            'brief'=>'برای تیکت پیش از خرید پیش‌نویس پاسخ بنویس. مشتری سرویس فعال ندارد.',
            'request_id'=>(string)Str::uuid(),
        ]));
        $pass=['answers_request'=>true,'faithful'=>true,'feasible'=>true];
        $grade=json_decode($this->report()[1],true);
        $this->models->out=['{"roles":["support"]}','لطفاً از سرور خود تصویر بفرستید.',
            json_encode($grade+['checks'=>['feasible'=>false]+$pass]),
            'متن مشتری سلام، فعلاً خرید را توصیه نمی‌کنیم. بررسی داخلی نمایش تصویر را روی نمونهٔ آزمایشی تأیید کنید.',
            json_encode($grade+['checks'=>$pass])];
        self::assertSame('delegated',$this->director->chatStep());
        self::assertSame('revision',$this->director->chatStep());
        $child=$this->board->read()['requests'][$id.'-support'];
        $job=$this->board->read()['jobs'][$child];
        self::assertContains('evidence',$job['gaps']);
        self::assertLessThan(8.5,$job['score']);
        self::assertSame('none',$job['brain']);
        self::assertSame('accepted',$this->director->chatStep());
        self::assertSame('accepted',$this->director->chatStep());
        self::assertStringContainsString('فعلاً خرید را توصیه نمی‌کنیم',$this->board->read()['jobs'][$id]['answer']);
        self::assertSame('idle',$this->director->chatStep());
    }

    public function test_missing_or_string_case_checks_do_not_pass_or_loop(): void
    {
        $this->start();
        $id=$this->board->transact(fn(&$s)=>\App\Services\ArazOrg\Desk::chat($s,[
            'brief'=>'پاسخ تیکت مشتری را آماده کن.',
            'mention'=>'support','request_id'=>(string)Str::uuid(),
        ]));
        $grade=json_decode($this->report()[1],true);
        $this->models->out=[...$this->report(),'پیشنهاد دوم',json_encode($grade+[
            'checks'=>['answers_request'=>true,'faithful'=>'true','feasible'=>true],
        ])];
        foreach (['revision','rejected','blocked','idle'] as $state) {
            self::assertSame($state,$this->director->chatStep());
        }
        self::assertNull($this->board->read()['jobs'][$id]['answer']);
    }

    public function test_draft_addressed_to_the_manager_is_revised_even_if_reviewer_passes_it(): void
    {
        $this->start();
        $this->board->transact(fn(&$s)=>\App\Services\ArazOrg\Desk::chat($s,[
            'brief'=>'پیش‌نویس پاسخ مشتری برای پیش از خرید',
            'mention'=>'support','request_id'=>(string)Str::uuid(),
        ]));
        $grade=json_decode($this->report()[1],true);
        $this->models->out=['متن مشتری آراز عزیز، به مشتری پیشنهاد بده منتظر بماند. بررسی داخلی مشاهدهٔ تصویر لازم است.',json_encode($grade+[
            'checks'=>['answers_request'=>true,'faithful'=>true,'feasible'=>true],
        ])];
        self::assertSame('revision',$this->director->chatStep());
    }

    public function test_rejected_wording_is_removed_and_correction_preserves_support_context(): void
    {
        $this->start();
        $new=fn($q,$ref=null)=>$this->board->transact(fn(&$s)=>\App\Services\ArazOrg\Desk::chat($s,[
            'brief'=>$q,'reply_to'=>$ref,'request_id'=>(string)Str::uuid(),
        ]));
        $id=$new('تیکت فوری است. متن پاسخ مشتری را بنویس.');
        $this->board->transact(function (&$s) use ($id) {
            $s['jobs'][$id]=['ack'=>'reject','state'=>'accepted','answer'=>'عبارت نامطلوب']+$s['jobs'][$id];
        });
        $next=$new('لطفاً این پاسخ را اصلاح کن.',$id);
        $s=$this->board->read();
        $thread=\App\Services\ArazOrg\Desk::conversation($s,$s['jobs'][$next]);
        self::assertStringNotContainsString('عبارت نامطلوب',json_encode($thread,JSON_UNESCAPED_UNICODE));
        self::assertTrue($thread['conversation'][0]['response_rejected']);
        $this->models->out=['{"roles":["support","support"]}',...$this->report()];
        self::assertSame('delegated',$this->director->chatStep());
        $s=$this->board->read();
        self::assertSame(1,substr_count($s['jobs'][$next]['review'],Roster::TEAM['support'][0]));
        self::assertSame('revision',$this->director->chatStep());
        $s=$this->board->read();
        self::assertCount(3,$s['jobs'][$s['requests'][$next.'-support']]['case_gaps']);
    }

    public function test_ticket_queue_questions_and_case_work_are_distinct(): void
    {
        $m=new \ReflectionMethod(Director::class,'ticketDraft');
        foreach (['چند پیش‌نویس تیکت داریم؟','آمار پیش‌نویس‌های تیکت را بگو','چند تیکت بی‌پاسخ داریم؟','آمار تیکت‌های منتظر پاسخ را بده','گزارش صف تیکت‌های منتظر پاسخ','تعداد تیکت فوری را بگو. پاسخی برای مشتری ننویس.','گزارش پیش‌نویس‌های منتظر تأیید تیکت'] as $q) self::assertFalse($m->invoke(null,$q),$q);
        foreach (['برای این تیکت پیش‌نویس کوتاه پاسخ مشتری بنویس. اتصال به سایت بدون پاسخ مانده است.','لطفاً تیکت فوری را جواب بده','پیش‌نویس کوتاه برای مشتری بنویس','پاسخ تیکت مشتری را آماده کن.','تیکت‌ها را پاسخ بده','برای تیکت پیش‌نویس پاسخ بنویس.'] as $q) self::assertTrue($m->invoke(null,$q),$q);
    }

    public function test_rejections_do_not_reward_model_or_count_stale_scores(): void
    {
        $jobs=[];
        foreach (['blocked','unknown','running','cancelled','revision','rejected','accepted'] as $state) {
            $jobs[]=['model'=>'mock','at'=>now()->timestamp,'role'=>'support','state'=>$state,'score'=>9.5];
        }
        $r=Director::scores(['jobs'=>$jobs],'support');
        self::assertSame(2,$r['mock']['count']);
        self::assertSame(8.75,$r['mock']['mean']);
    }

    public function test_requested_headlines_survive_without_an_unreviewed_rewrite(): void
    {
        $this->start();
        $id=$this->board->transact(fn(&$s)=>\App\Services\ArazOrg\Desk::chat($s,[
            'brief'=>'برای استوری دو تیتر متفاوت بده','request_id'=>(string)Str::uuid(),
        ]));
        $copy="کپی دوم شما کجاست؟\nپیش از تغییر، یک نسخه نگه دارید.";
        $this->models->out=['{"roles":["social"]}',$copy,$this->report()[1]];
        foreach (['delegated','accepted','accepted','idle'] as $state) self::assertSame($state,$this->director->chatStep());
        self::assertStringContainsString($copy,$this->board->read()['jobs'][$id]['answer']);
        self::assertSame(3,$this->models->calls);
    }

    public function test_infeasible_customer_test_cannot_pass_even_after_a_perfect_review(): void
    {
        $this->start();
        $id=$this->board->transact(fn(&$s)=>\App\Services\ArazOrg\Desk::chat($s,[
            'brief'=>'مشتری سرویس فعال ندارد. پاسخ تیکت را بنویس.',
            'mention'=>'support','request_id'=>(string)Str::uuid(),
        ]));
        $grade=json_decode($this->report()[1],true);
        $this->models->out=['متن مشتری سلام، صفحه را باز کنید و تصویر بفرستید. بررسی داخلی اتصال را بسنجید.',json_encode($grade+[
            'checks'=>['answers_request'=>true,'faithful'=>true,'feasible'=>true],
        ])];
        self::assertSame('revision',$this->director->chatStep());
        $s=$this->board->read();
        self::assertSame(['feasible'],$s['jobs'][$s['requests'][$id.'-support']]['case_gaps']);
    }

    public function test_unverified_progress_is_not_an_accepted_customer_commitment(): void
    {
        $m=new \ReflectionMethod(Director::class,'caseChecks');
        foreach (['تیم در حال بررسی است.','نتیجه به اطلاع شما خواهد رسید.','نتیجه را به اطلاع می‌رساند.','مشکل موقت بوده است.'] as $s) {
            $r=$m->invoke(null,"متن مشتری سلام و وقت بخیر. $s بررسی داخلی دریافت محتوا را بسنجید.",
                ['case_brief'=>'سایت باز نمی‌شود.'],['faithful'=>true]);
            self::assertFalse($r['faithful']);
        }
    }

    public function test_uncertain_delivery_warning_survives_two_queue_restatements(): void
    {
        $this->start();
        $new=fn($q,$ref=null)=>$this->board->transact(fn(&$s)=>\App\Services\ArazOrg\Desk::chat($s,[
            'brief'=>$q,'reply_to'=>$ref,'request_id'=>(string)Str::uuid(),
        ]));
        $id=$new('چند پیش‌نویس تیکت داریم؟');
        $metrics=\App\Services\ArazOrg\Desk::tickets()['metrics'];
        $report=(new \ReflectionMethod(Director::class,'queueReport'))->invoke(null,[
            'open'=>5,'awaiting_team'=>4,'urgent_waiting'=>2,'investigation_required'=>1,
            'delivery_uncertain'=>3,'draft_pending_approval'=>0,
        ]+$metrics,true);
        $this->board->transact(function (&$s) use ($id,$report) {
            $s['jobs'][$id]=['verified_queue'=>true,'state'=>'accepted','answer'=>$report]+$s['jobs'][$id];
        });
        foreach (['خلاصه کن','کوتاه‌تر بگو'] as $request) {
            $id=$new($request,$id);
            self::assertSame('accepted',$this->director->chatStep());
            $text=$this->board->read()['jobs'][$id]['answer'];
            foreach (['۲ تیکت فوری','تحویل پیام برای ۳ مورد','رسید را بررسی کنید','هیچ پیش‌نویسی منتظر تأیید نبود'] as $needle) {
                self::assertStringContainsString($needle,$text);
            }
        }
        self::assertSame(0,$this->models->calls);
    }

    public function test_payment_availability_does_not_confirm_a_transfer(): void
    {
        $m=new \ReflectionMethod(Director::class,'caseChecks');
        $r=$m->invoke(null,'متن مشتری سلام، پرداخت با تتر تأیید شده است. بررسی داخلی سفارش را تطبیق دهید.',
            ['case_brief'=>'امکان پرداخت با تتر وجود دارد.'],['faithful'=>true]);
        self::assertFalse($r['faithful']);
    }

    public function test_owner_directive_wins_over_a_routing_guess_and_does_not_repeat_a_role(): void
    {
        $this->start();
        $new=fn($q)=>$this->board->transact(fn(&$s)=>\App\Services\ArazOrg\Desk::chat($s,[
            'brief'=>$q,'request_id'=>(string)Str::uuid(),
        ]));
        $this->board->transact(function (&$s) {Board::edit($s,['action'=>'disable','role'=>'infra']);});
        $id=$new('از کاوه و آرمان بپرس وضعیت تحویل چیست.');
        self::assertSame('blocked',$this->director->chatStep());
        self::assertCount(1,$this->board->read()['jobs']);
        $this->board->transact(function (&$s) {Board::edit($s,['action'=>'enable','role'=>'infra']);});
        $id=$new('بازخورد بررسی مستقل. به کاوه و آرمان و کاوه بسپار هرکدام فقط یک معیار تشخیص بدهند.');
        self::assertSame('delegated',$this->director->chatStep());
        $jobs=$this->board->read()['jobs'];
        self::assertSame(['infra','product'],array_column(array_filter($jobs,fn($j)=>$j['parent']===$id),'role'));
        self::assertSame(0,$this->models->calls);
        $m=new \ReflectionMethod(Director::class,'addressedManagers');
        self::assertSame([], $m->invoke(null,'نظر کاوه درباره گزارش آرمان چه بود؟'));
        self::assertSame([], $m->invoke(null,'از نیلا و کاوه نپرس.'));
        self::assertSame(['support','media'], $m->invoke(null,'لطفاً از رها، درسا بپرس.'));
    }

    public function test_delivery_only_chat_excludes_unrelated_page_checks_but_keeps_all_periodic_and_release_audits(): void
    {
        $m=new \ReflectionMethod(Director::class,'deliveryOnly');
        self::assertTrue($m->invoke(null,true,'product','وضعیت تحویل و تأیید پرداخت را بررسی کن.'));
        self::assertFalse($m->invoke(null,false,'product','وضعیت تحویل و تأیید پرداخت را بررسی کن.'));
        self::assertFalse($m->invoke(null,true,'product','تحویل و ترجمهٔ صفحه را بررسی کن.'));
        self::assertFalse($m->invoke(null,true,'product','پیش از انتشار صفحهٔ پرداخت را بررسی کن.'));
        self::assertFalse($m->invoke(null,true,'seo','وضعیت تحویل را بررسی کن.'));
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
