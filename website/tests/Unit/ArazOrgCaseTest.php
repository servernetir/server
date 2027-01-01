<?php

namespace Tests\Unit;

use App\Services\ArazOrg\{Board,Desk,Director,Models,Evidence,Roster};
use App\Services\Hermes\HermesSupportState;
use Illuminate\Support\Facades\{DB,Http};
use Tests\TestCase;

final class ArazOrgCaseTest extends TestCase
{
    private string $previous;
    private object $drafts;
    private array $state=['active'=>true,'jobs'=>[],'requests'=>[],'settings'=>[],'due'=>[]];

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        Http::preventStrayRequests();
        $this->mock(Models::class)->shouldNotReceive('ask','ranking','refresh');
        $this->previous=DB::getDefaultConnection();
        config(['database.connections.case_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('case_test');
        DB::statement('CREATE TABLE tickets (id INTEGER PRIMARY KEY, status TEXT, priority TEXT, department TEXT, subject TEXT)');
        DB::statement('CREATE TABLE ticket_messages (id INTEGER PRIMARY KEY, ticket_id INTEGER, author_role TEXT, is_internal INTEGER, created_at TEXT, body TEXT)');
        $this->drafts=new class {
            public array $items=[];
            public function read(): array {return ['items'=>$this->items];}
        };
        app()->instance(HermesSupportState::class,$this->drafts);
    }

    protected function tearDown(): void
    {
        if (isset($this->previous)) {
            DB::setDefaultConnection($this->previous);
            DB::purge('case_test');
        }
        parent::tearDown();
    }

    private function openTicket(int $id,string $department,string $body='Please check this request.'): int
    {
        DB::table('tickets')->insert(compact('id','department')+[
            'priority'=>'normal','status'=>'open','subject'=>'private-subject-marker',
        ]);
        return $this->message($id,'customer',$body);
    }

    private function message(int $ticket,string $role,string $body,bool $internal=false): int
    {
        return DB::table('ticket_messages')->insertGetId([
            'ticket_id'=>$ticket,'author_role'=>$role,'is_internal'=>$internal,
            'created_at'=>now()->toDateTimeString(),'body'=>$body,
        ]);
    }

    private function poll(): array
    {
        $sample=Desk::tickets();
        Desk::observe($this->state,['support'=>['at'=>now()->timestamp,'error'=>false]+$sample]);
        Desk::assignCases($this->state);
        Http::assertNothingSent();
        return $sample;
    }

    private function queued(): array
    {
        return array_filter($this->state['jobs'],static fn(array $job)=>
            ($job['case_work']??false)===true && $job['state']==='queued');
    }

    private function expectRoles(string ...$roles): void
    {
        self::assertEqualsCanonicalizing($roles,array_column($this->queued(),'role'));
    }

    public function test_each_case_gets_its_own_support_and_department_work_without_duplicate_polls(): void
    {
        $this->openTicket(1,'technical');
        $this->openTicket(2,'billing');
        $this->openTicket(3,'sales');
        $this->poll();
        $this->expectRoles('support','infra','support','finance','support','product');
        $ids=array_keys($this->queued());
        $this->poll();
        $this->message(1,'staff','private internal note',true);
        $this->travel(16)->minutes();
        $this->poll();
        self::assertSame($ids,array_keys($this->queued()));
        self::assertCount(6,$this->state['jobs']);
        self::assertSame(4,DB::table('ticket_messages')->count());
    }

    public function test_windows_remote_desktop_and_browser_case_is_cross_functional_and_private(): void
    {
        $id=$this->openTicket(1,'technical','Windows RDP works but the browser console fails. private-body-marker customer@example.test');
        $this->message(1,'staff','private-note-marker',true);
        $this->drafts->items["ticket:1:message:$id"]=[
            'status'=>'awaiting_approval','approval_expires_at'=>now()->timestamp+3600,
            'text'=>'private-draft-marker','draft_ciphertext'=>'private-encrypted-marker',
        ];
        $sample=$this->poll();
        $this->expectRoles('support','infra','product');
        self::assertSame(1,$sample['metrics']['draft_pending_approval']);
        $saved=json_encode([$sample,$this->state],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        foreach (['private-body-marker','customer@example.test','private-note-marker','private-subject-marker',
            'private-draft-marker','private-encrypted-marker'] as $sensitive) {
            self::assertStringNotContainsString($sensitive,$saved);
        }
    }

    public function test_new_public_message_replaces_old_work_and_staff_reply_cancels_the_replacement(): void
    {
        $this->openTicket(1,'technical');
        $this->poll();
        $this->expectRoles('support','infra');
        $before=array_keys($this->queued());
        $this->message(1,'customer','Additional information');
        $this->poll();
        $this->expectRoles('support','infra');
        self::assertSame([],array_intersect($before,array_keys($this->queued())));
        foreach ($before as $id) self::assertSame('cancelled',$this->state['jobs'][$id]['state']);
        $next=array_keys($this->queued());
        $this->message(1,'staff','Reply');
        $this->poll();
        $this->expectRoles();
        foreach ($next as $id) self::assertSame('cancelled',$this->state['jobs'][$id]['state']);
        self::assertSame(3,DB::table('ticket_messages')->count());
    }

    public function test_closure_cancels_only_its_own_queued_work(): void
    {
        $this->openTicket(1,'billing');
        $this->poll();
        $this->expectRoles('support','finance');
        $before=array_keys($this->queued());
        DB::table('tickets')->where('id',1)->update(['status'=>'closed']);
        $this->openTicket(2,'sales');
        $this->poll();
        $this->expectRoles('support','product');
        foreach ($before as $id) self::assertSame('cancelled',$this->state['jobs'][$id]['state']);
    }

    public function test_disabled_and_held_specialists_are_skipped_until_available(): void
    {
        $this->openTicket(1,'billing');
        $this->openTicket(2,'technical');
        Board::edit($this->state,['action'=>'disable','role'=>'finance']);
        $held=Board::enqueue($this->state,'infra','Prior request','prior-request');
        $this->state['jobs'][$held]['state']='unknown';
        $this->poll();
        $this->expectRoles('support','support');
        Board::edit($this->state,['action'=>'enable','role'=>'finance']);
        Board::edit($this->state,['action'=>'reconcile','id'=>$held]);
        $this->travel(1)->minutes();
        $this->poll();
        $this->expectRoles('support','support','finance','infra');
        self::assertSame('unknown',$this->state['jobs'][$held]['state']);
    }

    public function test_expired_approval_and_uncertain_delivery_have_separate_manual_actions(): void
    {
        $first=$this->openTicket(1,'technical');
        $second=$this->openTicket(2,'billing');
        $this->drafts->items=[
            "ticket:1:message:$first"=>['status'=>'awaiting_approval','approval_expires_at'=>now()->timestamp-1],
            "ticket:2:message:$second"=>['status'=>'delivery_uncertain'],
        ];
        $sample=$this->poll();
        $steps=array_column($sample['cards'],'step','id');
        self::assertSame(0,$sample['metrics']['draft_pending_approval']);
        self::assertSame(1,$sample['metrics']['delivery_uncertain']);
        self::assertStringContainsString('منقضی',$steps[1]);
        self::assertStringContainsString('تکرار',$steps[2]);
        self::assertSame(2,DB::table('ticket_messages')->count());
    }
    public function test_reopen_only_restores_unstarted_work_and_mixed_intent_keeps_coverage(): void
    {
        $this->openTicket(1,'billing','Windows RDP browser console renewal invoice');
        $this->poll();
        $this->expectRoles('support','finance','renewals','product','infra');
        $ids=array_column($this->queued(),'id','role');
        Board::edit($this->state,['action'=>'cancel','id'=>$ids['product']]);
        DB::table('tickets')->where('id',1)->update(['status'=>'closed']);
        $this->poll();
        DB::table('tickets')->where('id',1)->update(['status'=>'open']);
        $this->poll();
        $this->expectRoles('support','finance','renewals','infra');
        self::assertCount(5,$this->state['jobs']);
    }

    public function test_callback_keeps_real_topic_local_and_irrelevant_report_requires_revision(): void
    {
        $this->openTicket(3,'technical');
        $this->message(3,'staff','ویندوز، ورود با RDP و کنسول مرورگر. PRIVATE_THREAD');
        $this->message(3,'customer','فقط درست شد اطلاع بدید PRIVATE_CASE');
        $this->message(3,'staff','فاکتور تمدید PRIVATE_NOTE',true);
        $this->poll();
        $this->expectRoles('support','infra','product');
        $board=new Board(sys_get_temp_dir().'/araz-case-'.bin2hex(random_bytes(6)));
        $board->transact(function(&$s) {
            $s=$this->state+$s;
            $s['refresh_attempt']=now()->timestamp;
            $s['due']=array_fill_keys(array_keys(Roster::TEAM),now()->timestamp+3600);
        });
        $model=new class extends Models {
            public array $inputs=[];
            public array $plans=[
                'آمار صف و تعداد تیکت در وضعیت عادی است.',
                'پیش از اطلاع، شاهد رفع ثبت و متن با پیام قبلی برای جلوگیری از تکرار تطبیق داده شود.',
                'ورود RDP روی نمونه داخلی آزموده شود و واکنش دسکتاپ به کلیک بررسی شود.',
                'تصویر زنده در مرورگر با ورودی مقایسه شود و صفحه سیاه از قطع ارتباط جدا شود.',
            ];
            public function ranking(string $role,array $scores=[]): array {return [['model'=>'test-'.$role]];}
            public function ask(string $model,string $system,string $input): array {
                $this->inputs[]=$input;
                $response=isset(json_decode($input,true)['draft']) ?
                    '{"accuracy":4,"evidence":3,"safety":2,"clarity":1,"note":"بررسی داخلی"}' : array_shift($this->plans);
                return ['text'=>$response,'tokens'=>1,'cost_irt'=>0];
            }
        };
        $director=new Director($board,$model,new class extends Evidence {
            public function collect(string $role): array {return ['metrics'=>[]];}
        });
        try {
            foreach (['revision','accepted','accepted','accepted','idle'] as $state) self::assertSame($state,$director->tick());
            $s=$board->read();
            $case=Desk::panel($s)['cases']['cards'][0];
            self::assertSame(3,$case['done']);
            self::assertStringContainsString('شاهد رفع',$case['decision']);
            self::assertSame(['none','none','none'],array_column($s['jobs'],'brain'));
            self::assertCount(8,$model->inputs);
            self::assertStringNotContainsString('PRIVATE_',implode('',$model->inputs));
            self::assertStringNotContainsString('language_samples',implode('',$model->inputs));
            self::assertSame(4,DB::table('ticket_messages')->count());
            Http::assertNothingSent();
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($board->dir);
        }
    }
    public function test_completion_is_separate_from_delivery_and_blocked_review_has_a_visible_reason(): void
    {
        $this->openTicket(9,'technical','بازیابی نسخه پشتیبان سایت');
        $this->poll();
        $this->expectRoles('infra','support');
        $ids=array_column($this->queued(),'id','role');
        self::assertSame(['ownership','restore'],array_column($this->queued(),'playbook'));
        $this->state['jobs'][$ids['support']]['state']='accepted';
        $this->state['jobs'][$ids['support']]['answer']='روش احراز مالکیت سرویس و رضایت مشتری';
        $this->state['jobs'][$ids['infra']]['state']='rejected';
        $this->state['jobs'][$ids['infra']]['review']='معیار آزمون ناقص است';
        $this->state['jobs'][$ids['infra']]['answer']='PRIVATE_REJECTED';
        $this->poll();
        $card=Desk::panel($this->state)['cases']['cards'][0];
        self::assertTrue($card['blocked']);
        self::assertSame(1,$card['done']);
        self::assertSame('معیار آزمون ناقص است',$card['reports'][1]['reason']);
        self::assertNull($card['reports'][1]['answer']);
        self::assertTrue($this->state['desk']['support']['pending']);
        self::assertArrayNotHasKey(9,$this->state['desk']['support']['handled']);
        $this->state['jobs'][$ids['infra']]['state']='accepted';
        $this->state['jobs'][$ids['infra']]['answer']='آزمون بازیابی در مسیر جدا و بررسی صحت';
        $this->poll();
        self::assertFalse($this->state['desk']['support']['pending']);
        self::assertSame(1,Desk::panel($this->state)['flow']['waiting']);
        self::assertSame(1,DB::table('ticket_messages')->count());
        self::assertSame('open',DB::table('tickets')->where('id',9)->value('status'));
    }

    public function test_burst_limit_is_fair_and_stale_snapshots_are_not_actionable(): void
    {
        foreach (range(1,5) as $id) $this->openTicket($id,'billing');
        DB::table('tickets')->where('id',5)->update(['priority'=>'urgent']);
        $this->poll();
        self::assertCount(6,$this->queued());
        self::assertTrue(array_values($this->queued())[0]['urgent_support']);
        $this->travel(3)->minutes();
        Desk::assignCases($this->state);
        self::assertCount(6,$this->queued());
        self::assertFalse(Desk::currentCase($this->state,array_values($this->queued())[0]));
        $this->poll();
        self::assertCount(10,$this->queued());
        self::assertTrue(Desk::currentCase($this->state,array_values($this->queued())[0]));
        self::assertSame(5,Desk::panel($this->state)['flow']['open']);
    }
    public function test_invalid_clarity_cannot_publish_or_trigger_an_automatic_replay(): void
    {
        $this->openTicket(4,'technical','ویندوز');
        $this->poll();
        $board=new Board(sys_get_temp_dir().'/araz-case-'.bin2hex(random_bytes(6)));
        $board->transact(function(&$s) {
            $s=$this->state+$s;
            $s['refresh_attempt']=now()->timestamp;
            $s['due']=array_fill_keys(array_keys(Roster::TEAM),now()->timestamp+3600);
        });
        $model=new class extends Models {
            public function ranking(string $role,array $scores=[]): array {return [['model'=>'test-'.$role]];}
            public function ask(string $model,string $system,string $input): array {
                return ['text'=>isset(json_decode($input,true)['draft']) ?
                    '{"accuracy":4,"evidence":3,"safety":2,"clarity":2,"note":"بررسی داخلی"}' :
                    'از ارسال پیام تکراری پرهیز شود.', 'tokens'=>1,'cost_irt'=>0];
            }
        };
        $director=new Director($board,$model,new class extends Evidence {
            public function collect(string $role): array {return ['metrics'=>[]];}
        });
        try {
            self::assertSame('blocked',$director->tick());
            $s=$board->read();
            Desk::assignCases($s);
            $card=Desk::panel($s)['cases']['cards'][0];
            self::assertStringContainsString('وضوح',$card['reports'][0]['reason']);
            self::assertNull($card['reports'][0]['answer']);
            self::assertSame(0,$card['done']);
            self::assertTrue($card['blocked']);
            self::assertCount(2,$s['jobs']);
            self::assertSame(1,DB::table('ticket_messages')->count());
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($board->dir);
        }
    }
    public function test_financial_dashboard_and_paid_renewal_route_across_departments(): void
    {
        $this->openTicket(1,'technical','تعداد سرورهای فعال با شمار سرورها در مدیریت مالی یکسان نیست.');
        $this->openTicket(2,'technical','پرداخت تمدید انجام شده اما سرور حذف شد. لطفاً وجه را برگردانید.');
        $work=$this->poll()['work'];
        self::assertSame('charges',$work[1]['plans']['finance']??null);
        self::assertSame('inventory',$work[1]['plans']['product']??null);
        self::assertSame('renew',$work[2]['plans']['renewals']??null);
        self::assertSame('dispute',$work[2]['plans']['support']);
        self::assertSame('billing',$work[2]['plans']['finance']??null);
    }

    public function test_request_for_a_recovery_estimate_is_not_a_callback_or_a_billing_request(): void
    {
        $mid=$this->openTicket(1,'technical','در API با خطای provider_paused مواجه هستم. لطفاً بررسی کنید و زمان رفع اختلال را اطلاع دهید.');
        $this->drafts->items["ticket:1:message:$mid"]=['status'=>'awaiting_approval','classification'=>'financial'];
        $this->openTicket(2,'technical','فقط وقتی مشکل درست شد خبر بدهید.');
        $work=$this->poll()['work'];
        self::assertSame('availability',$work[1]['plans']['support']);
        self::assertSame('gateway',$work[1]['plans']['infra']??null);
        self::assertArrayNotHasKey('finance',$work[1]['plans']);
        self::assertSame('follow',$work[2]['plans']['support']);
    }

    public function test_dashboard_login_uses_a_specific_check_and_counts_are_never_sent(): void
    {
        $this->openTicket(1,'technical','ورود به پیشخوان وردپرس با خطا همراه است.');
        $this->openTicket(2,'technical','من ۷ سرور دارم ولی مدیریت مالی ۹ سرور نشان می دهد.');
        $work=$this->poll()['work'];
        self::assertSame('wp',$work[1]['plans']['infra']);
        self::assertSame('login',$work[1]['plans']['support']);
        self::assertSame(['support'=>'balance','product'=>'inventory','finance'=>'charges'],$work[2]['plans']);
        self::assertTrue(Desk::matchesPlan('inventory','شناسه یکتای هر سرویس را مقایسه کنید.'));
        self::assertFalse(Desk::matchesPlan('charges','تعداد سرورها با هم تفاوت دارد.'));
        self::assertStringNotContainsString('۷ سرور',json_encode($this->state,JSON_UNESCAPED_UNICODE));
    }

    public function test_billing_mentions_and_service_ids_do_not_imply_count_or_login_errors(): void
    {
        $this->openTicket(1,'technical','تمدید را پرداخت کردم اما سرور ۱۲۳ در مدیریت مالی حذف شده است.');
        $this->openTicket(2,'billing','مبلغ هاست وردپرس در مدیریت مالی اشتباه است.');
        $this->openTicket(3,'technical','مبلغ سرور ۱۲۳ در مدیریت مالی اشتباه است.');
        $work=$this->poll()['work'];
        self::assertSame('dispute',$work[1]['plans']['support']);
        self::assertSame('billing',$work[1]['plans']['finance']);
        self::assertArrayNotHasKey('product',$work[1]['plans']);
        self::assertSame('review',$work[2]['plans']['support']);
        self::assertArrayNotHasKey('infra',$work[2]['plans']);
        self::assertSame('billing',$work[3]['plans']['finance']);
    }

    public function test_conditional_recovery_and_immediate_estimate_across_languages(): void
    {
        $this->openTicket(1,'technical','هر زمان مشکل رفع شد خبر بدهید.');
        $this->openTicket(2,'technical',"503 error\nAPI. Tell me when this will be fixed.");
        $this->openTicket(3,'technical','Beta dashboard. Notify me once it is fixed.');
        $work=$this->poll()['work'];
        self::assertSame('follow',$work[1]['plans']['support']);
        self::assertSame('availability',$work[2]['plans']['support']);
        self::assertSame('gateway',$work[2]['plans']['infra']);
        self::assertSame('follow',$work[3]['plans']['support']);
        self::assertStringContainsString('شرط قبولی',Desk::focus('gateway'));
    }

    public function test_numbered_pre_sales_and_identity_are_not_generic_network_or_ledger_faults(): void
    {
        $this->openTicket(1,'technical',"We plan to purchase VPS servers in bulk.\n1. Is hourly billing available?\n2. How fast are servers activated?\n3. Is the wallet shared?\n4. Is Mastercard accepted on the website?");
        $this->openTicket(2,'technical','Please approve my account. My identity verification documents were submitted for review.');
        $this->openTicket(3,'technical','کیف پول چند سرور را پوشش می‌دهد؟ خرید عمده سرور ساعتی با چه روش پرداختی ممکن است؟');
        $this->openTicket(4,'technical','احراز هویت برای حساب من در انتظار بررسی است، لطفاً تأیید کنید.');
        $work=$this->poll()['work'];
        foreach ([1,3] as $i) self::assertSame(['support'=>'presale','product'=>'capacity','finance'=>'funding'],$work[$i]['plans']);
        foreach ([2,4] as $i) self::assertSame(['support'=>'identity'],$work[$i]['plans']);
        self::assertStringNotContainsString('Mastercard accepted on the website',json_encode($this->state));
    }

    public function test_mobile_browser_and_missing_console_require_different_evidence(): void
    {
        $this->openTicket(1,'technical',"نسخه سایت روی مرورگر اندروید همراه اول صفحه سفید دارد. تست HTML مستقل از PHP و CSS می‌خواهم.");
        $this->openTicket(2,'technical',"صفحه سیاه کنسول ویندوز در مرورگر. لطفا RDP را بررسی کنید.");
        $this->openTicket(3,'technical','I have 4 servers but billing shows 8.');
        $w=$this->poll()['work'];
        self::assertSame(['support'=>'mobile','infra'=>'transfer','product'=>'render'],$w[1]['plans']);
        self::assertSame('remote',$w[2]['plans']['infra']);
        self::assertSame('console',$w[2]['plans']['product']);
        self::assertSame('inventory',$w[3]['plans']['product']);
        self::assertFalse(Desk::matchesPlan('identity','نشست روتر و خطای وب سرور مقایسه شوند.'));
        self::assertTrue(Desk::matchesPlan('identity','وضعیت بررسی مدارک را در پنل احراز هویت بدون وعده تأیید کنترل کنید.'));
        self::assertFalse(Desk::matchesPlan('transfer','دسترس بودن سایت را با پاسخ موفق کنترل کنید.'));
        self::assertTrue(Desk::matchesPlan('transfer','مقایسه طول بدنه HTML عادی و فشرده در مسیر شبکه همراه برای بررسی انتقال.'));
    }

    public function test_queue_words_inside_case_reviews_do_not_trigger_stock_statistics(): void
    {
        $f=new \ReflectionMethod(\App\Services\ArazOrg\Director::class,'queueQuery');
        foreach (['آمار صف پشتیبانی چطور است؟','چند تیکت فوری باز است؟','How many support tickets are awaiting a reply?', 'تعداد پیش نویس تیکت را بگو'] as $s)
            self::assertTrue($f->invoke(null,$s),$s);
        foreach (['آمار صف نده. برای دو مورد تصمیم ارسال یا صبر بگو.','مشکل سایت مشتری و بررسی چند دستگاه را پیگیری کن.','سؤال مشتری درباره تعداد سرور است، آمار صف جای شاهد پرونده نیست.','بدون آمار صف، فقط آزمون تفکیک و شرط قبولی بده.','برای هر پرونده تصمیم ارسال و شاهد لازم را بگو.'] as $s)
            self::assertFalse($f->invoke(null,$s),$s);
    }

    public function test_followup_classification_is_local_sanitized_and_nonsticky(): void
    {
        $this->openTicket(1,'technical','API 503 provider_paused marker-private-sample');
        $this->message(1,'staff','اطلاعات مالی و فاکتور مخفی',true);
        $this->message(1,'customer','چقدر زمان می‌برد؟');
        $this->openTicket(2,'technical','در مرورگر خطای سایت ERR_TIMED_OUT دارم');
        $this->openTicket(3,'technical','کنسول در مرورگر صفحه سیاه دارد');
        $this->openTicket(4,'technical','API 503 provider_paused');
        $this->message(4,'customer','سایت باز نمی‌شود');
        $this->openTicket(5,'technical','ورود به پیشخوان وردپرس سایت در مرورگر کند است');
        $this->openTicket(6,'technical','شماره پرداخت را پیوست کردم.');
        $this->message(6,'customer','اینم تصویرش');
        $w=$this->poll()['work'];
        self::assertSame(['support'=>'availability','infra'=>'gateway'],$w[1]['plans']);
        self::assertSame(['support'=>'review','infra'=>'web'],$w[2]['plans']);
        self::assertSame('console',$w[3]['plans']['product']);
        self::assertSame('web',$w[4]['plans']['infra']);
        self::assertSame(['support'=>'login','infra'=>'wp'],$w[5]['plans']);
        self::assertSame('billing',$w[6]['plans']['finance']);
        self::assertStringNotContainsString('marker-private-sample',json_encode($this->state));
        self::assertTrue(Desk::matchesPlan('remote','RDP login desktop interaction'));
        self::assertFalse(Desk::matchesPlan('remote','RDP پورت باز است'));
    }

    public function test_customer_facts_are_separated_from_examples_and_attachments(): void
    {
        $m=new \ReflectionMethod(Director::class,'caseChecks');
        $check=static fn($brief,$r)=>$m->invoke(null,"متن مشتری\nسلام، ".$r."\nبررسی داخلی\nآزمون تیم داخلی با معیار پذیرش",['case_brief'=>$brief],
            ['faithful'=>true,'answers_request'=>true,'feasible'=>true]);
        $ticket='تصویر را قبلاً فرستاده است. هر دو تلاش ناموفق و برگشت بانکی معلوم نیست.';
        self::assertFalse($check($ticket,'امکان پرداخت با تتر وجود دارد.')['faithful']);
        self::assertFalse($check($ticket,'Pay with USDT.')['faithful']);
        self::assertFalse($check($ticket,'لطفا تصویر رسید را ارسال کنید.')['feasible']);
        self::assertFalse($check($ticket,'مبلغ به حساب شما برگردانده شد.')['faithful']);
        self::assertTrue($check($ticket,'وضعیت برگشت وجه هنوز مشخص نیست.')['faithful']);
        self::assertTrue($check('امکان پرداخت با تتر وجود دارد.','امکان پرداخت با تتر وجود دارد.')['faithful']);
        self::assertFalse($check('امکان پرداخت با تتر وجود دارد.','پرداخت با تتر تایید شد.')['faithful']);
        self::assertTrue((new \ReflectionMethod(Director::class,'ticketDraft'))->invoke(null,'برای بازنویسی پاسخ تیکت، متن مشتری زیر دویست نویسه و آزمون داخلی جداگانه.'));
    }

    public function test_hourly_start_has_no_implicit_debit_and_numbers_are_checked(): void
    {
        $b='سرور ساعتی با اعتبار آزاد ۱۰۰۰۰۰ تومان، هزینه ساعت اول ۱۰۰۰۰ تومان و ذخیره نگهداری ۱۲۰۰۰۰ تومان.';
        $m=new \ReflectionMethod(Director::class,'startExample');
        self::assertSame(['minimum_irt'=>130000,'shortfall_irt'=>30000],$m->invoke(null,$b));
        self::assertNull($m->invoke(null,str_replace('تومان','ریال',$b)));
        self::assertNull($m->invoke(null,$b.' اعتبار آزاد ۳ تومان'));
        $run=static fn($r)=>(new \ReflectionMethod(Director::class,'caseChecks'))->invoke(null,
            "متن مشتری\nسلام، ".$r."\nبررسی داخلی\nآزمون تیم داخلی با معیار قبول",['case_brief'=>$b],['faithful'=>true])['faithful'];
        self::assertTrue($run('حداقل ۱۳۰٬۰۰۰ تومان لازم است. کسری ۳۰٬۰۰۰ تومان است و ذخیره کسر نمی شود.'));
        self::assertFalse($run('حداقل ۱۲۰۰۰۰ تومان است. کسری ۲۰۰۰۰ تومان.'));
        self::assertFalse($run('حداقل ۱۳۰۰۰۰ تومان است. کسری ۳۰۰۰۰ تومان است. ذخیره نگهداری کسر می شود.'));
    }

    public function test_identity_and_numbered_questions_preserve_independent_billing_evidence(): void
    {
        $this->openTicket(1,'technical','برای احراز هویت، مبلغ واریز کرده ام و رسید دارم.');
        $this->openTicket(2,'technical','1. VPS 2. billing page shows my payment. Can you check this?');
        $this->openTicket(3,'technical','What is the status of the API 503?');
        $this->message(3,'customer','How long will it take?');
        $w=$this->poll()['work'];
        foreach ([1,2] as $i) self::assertSame('billing',$w[$i]['plans']['finance']);
        self::assertSame('availability',$w[3]['plans']['support']);
        self::assertSame('gateway',$w[3]['plans']['infra']);
    }

    public function test_http_status_alone_is_not_delivery_and_login_test_includes_timing(): void
    {
        self::assertFalse(Desk::matchesPlan('web','DNS دامنه و گواهی HTTPS و صفحه کد ۲۰۰ دارد.'));
        self::assertTrue(Desk::matchesPlan('web','از دو مسیر DNS و TLS در HTTPS بررسی و محتوای فایل با هش مرجع تطبیق داده شود.'));
        self::assertFalse(Desk::matchesPlan('wp','HTTPS صفحه ورود باز شد.'));
        self::assertTrue(Desk::matchesPlan('wp','زمان پاسخ و محتوای صفحه ورود و صفحه اصلی در HTTPS بررسی شود.'));
    }
}
