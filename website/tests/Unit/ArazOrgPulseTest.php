<?php

namespace Tests\Unit;

use App\Services\ArazOrg\{Desk,Evidence};
use App\Services\Hermes\HermesSupportState;
use Illuminate\Support\Facades\{DB,Http};
use Tests\TestCase;

final class ArazOrgPulseTest extends TestCase
{
    private string $previous;
    private object $drafts;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->freezeTime();
        $this->previous=DB::getDefaultConnection();
        config(['database.connections.pulse_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('pulse_test');
        DB::statement('CREATE TABLE tickets (id INTEGER PRIMARY KEY, status TEXT, priority TEXT, department TEXT)');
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
            DB::purge('pulse_test');
        }
        parent::tearDown();
    }

    private function ticket(int $id,string $priority='normal',string $status='open'): void
    {
        DB::table('tickets')->insert(compact('id','priority','status')+['department'=>'technical']);
    }

    private function message(int $ticket,string $role,int $age,bool $internal=false): int
    {
        return DB::table('ticket_messages')->insertGetId([
            'ticket_id'=>$ticket,'author_role'=>$role,'is_internal'=>$internal,
            'created_at'=>now()->subMinutes($age)->toDateTimeString(),'body'=>'private customer content',
        ]);
    }

    private function state(): array
    {
        $s=['active'=>true,'jobs'=>[]];
        foreach (Desk::PERIODS as $role=>$interval) $s['settings'][$role]['enabled']=$role==='support';
        return $s;
    }

    private function poll(array &$s): void
    {
        Desk::observe($s,Desk::scan($s,new Evidence()));
        Desk::schedule($s,'support',now()->timestamp,false);
    }

    public function test_latest_public_message_thresholds_and_drafts_are_specific_to_the_current_message(): void
    {
        $this->ticket(1,'urgent');
        $this->ticket(2);
        $this->ticket(3);
        $this->ticket(4,'high');
        $this->ticket(5);
        $this->ticket(6,'urgent','closed');
        $this->ticket(7);
        $id=$this->message(1,'customer',60);
        $this->message(1,'staff',1,true);
        $this->message(2,'customer',15);
        $this->message(3,'customer',14);
        $old=$this->message(4,'customer',400);
        $this->message(4,'staff',360);
        $this->message(5,'staff',359);
        $this->message(6,'customer',120);
        $this->drafts->items=[
            "ticket:1:message:$id"=>['status'=>'awaiting_approval','investigation_required'=>true,'text'=>'private draft'],
            "ticket:4:message:$old"=>['status'=>'awaiting_approval'],
        ];
        $sample=Desk::tickets();
        self::assertEquals(['open'=>6,'awaiting_team'=>3,'staff_last'=>2,'unknown_last'=>1,'urgent_waiting'=>1,
            'waiting_15m'=>2,'waiting_60m'=>1,'follow_up_6h'=>1,'draft_pending_approval'=>1,'investigation_required'=>1,'delivery_uncertain'=>0],
            $sample['metrics']);
        self::assertSame(1,$sample['cards'][0]['id']);
        self::assertSame(60,$sample['cards'][0]['minutes']);
        self::assertEqualsCanonicalizing([1,2,3,4,7],array_keys($sample['signals']));
        self::assertStringNotContainsString('private',json_encode($sample,JSON_THROW_ON_ERROR));
        $this->travel(1)->minutes();
        $next=Desk::tickets();
        self::assertSame(3,$next['metrics']['waiting_15m']);
        self::assertSame(2,$next['metrics']['follow_up_6h']);
        self::assertNotSame($sample['signals'][3],$next['signals'][3]);
        self::assertArrayHasKey(5,$next['signals']);
        self::assertSame(8,DB::table('ticket_messages')->count());
        Http::assertNothingSent();
    }

    public function test_burst_coalesces_but_a_new_customer_message_at_same_count_is_not_lost(): void
    {
        $s=$this->state();
        foreach (range(1,5) as $id) {
            $this->ticket($id);
            $this->message($id,'customer',0);
        }
        $this->poll($s);
        self::assertCount(1,$s['jobs']);
        $first=array_key_first($s['jobs']);
        self::assertSame('support',$s['jobs'][$first]['signal']);
        $before=$s['desk']['support']['metrics'];
        $this->message(1,'staff',0,true);
        $this->travel(1)->minutes();
        $this->poll($s);
        self::assertFalse($s['desk']['support']['pending']);
        $this->message(1,'customer',0);
        $this->travel(1)->minutes();
        $this->poll($s);
        self::assertSame($before,$s['desk']['support']['metrics']);
        self::assertTrue($s['desk']['support']['pending']);
        self::assertCount(1,$s['jobs']);
        $s['jobs'][$first]['state']='accepted';
        $this->poll($s);
        self::assertCount(1,$s['jobs']);
        $this->travel(3)->minutes();
        $this->poll($s);
        self::assertCount(2,$s['jobs']);
        self::assertFalse($s['desk']['support']['pending']);
        $s['jobs'][array_key_last($s['jobs'])]['state']='accepted';
        $this->travel(5)->minutes();
        $this->poll($s);
        self::assertCount(2,$s['jobs']);
        Http::assertNothingSent();
    }

    public function test_pause_unresolved_usage_and_stale_or_failed_observations(): void
    {
        $this->ticket(1);
        $this->message(1,'customer',1);
        $s=$this->state();
        $s['active']=false;
        $this->poll($s);
        self::assertArrayNotHasKey('desk',$s);
        self::assertSame([],$s['jobs']);
        $s['active']=true;
        $this->poll($s);
        self::assertSame(1,Desk::panel($s)['cases']['metrics']['open']);
        $first=array_key_first($s['jobs']);
        $s['jobs'][$first]['state']='unknown';
        $this->message(1,'customer',0);
        $this->travel(6)->minutes();
        self::assertNull(Desk::panel($s)['cases']);
        $this->poll($s);
        Desk::schedule($s,'support',now()->timestamp,true);
        self::assertCount(1,$s['jobs']);
        self::assertSame('رسید نامعلوم',Desk::panel($s)['monitor']['support']['status']);
        $s['jobs'][$first]['reconciled']=true;
        Desk::observe($s,['support'=>['at'=>now()->timestamp,'error'=>true]]);
        self::assertNull(Desk::panel($s)['cases']);
        self::assertSame('داده ناقص',Desk::panel($s)['monitor']['support']['status']);
        $this->travel(1)->minutes();
        $this->poll($s);
        self::assertCount(2,$s['jobs']);
        self::assertSame('unknown',$s['jobs'][$first]['state']);
        Http::assertNothingSent();
    }
}
