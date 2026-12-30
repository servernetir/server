<?php

namespace Tests\Unit;

use App\Services\ArazOrg\{Board,Desk,Director,Evidence,Models};
use Illuminate\Support\Facades\{File,Http};
use Tests\TestCase;

final class ArazOrgParallelTest extends TestCase
{
    private Board $board;
    private Models $models;
    private Director $main;
    private Director $peer;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->board=new Board(sys_get_temp_dir().'/araz-parallel-'.bin2hex(random_bytes(6)));
        $this->board->transact(function (&$s) {$s['active']=true;});
        $this->models=new class extends Models {
            public array $actors=[];
            public function ranking(string $role,array $scores=[]): array {return [['model'=>$role]];}
            public function ask(string $model,string $system,string $input): array
            {
                $this->actors[]=$model;
                $p=json_decode($input,true,flags:JSON_THROW_ON_ERROR);
                $text=isset($p['draft'])?'{"accuracy":4,"evidence":3,"safety":2,"clarity":1,"note":"شاهد کافی است"}'
                    :(isset($p['reports'])?'جمع‌بندی آراز':'پیشنهاد برای یک نمونه و سنجش کیفیت');
                return ['text'=>$text,'tokens'=>1,'cost_irt'=>1];
            }
        };
        $this->main=new Director($this->board,$this->models,new Evidence);
        $this->peer=new Director($this->board,$this->models,new Evidence);
        $this->peer->asAssistant();
    }

    protected function tearDown(): void
    {
        if (isset($this->board)) File::deleteDirectory($this->board->dir);
        parent::tearDown();
    }

    private function add(string $role): string
    {
        return $this->board->transact(fn(&$s)=>Desk::chat($s,['mention'=>$role,
            'request_id'=>bin2hex(random_bytes(8)),'brief'=>'یک طرح یا متن کوتاه برای استوری پیشنهاد بده']));
    }

    public function test_overlap_is_real_and_the_peer_cannot_steal_a_role_or_repeat_a_claim(): void
    {
        $first=$this->add('media');
        $second=$this->add('media');
        $other=$this->add('social');
        $probe=[];
        $this->main->onFirstClaim(function () use (&$probe,$first,$second,$other) {
            $dupe=new Director($this->board,$this->models,new Evidence);
            $probe[]=$dupe->chatStep();
            $probe[]=$this->peer->chatStep();
            $probe[]=$this->peer->finishChat();
            $probe[]=$this->peer->chatStep();
            $s=$this->board->read();
            foreach ([$first,$second,$other] as $id) {
                $child=array_values(array_filter($s['jobs'],fn($j)=>$j['parent']===$id))[0];
                $probe[]=$child['state'];
            }
        });
        self::assertSame('accepted',$this->main->chatStep());
        self::assertSame(['busy','accepted','accepted','idle','running','queued','accepted'],$probe);
        self::assertSame('accepted',$this->main->finishChat());
        self::assertSame(['social','araz','araz','media','araz','araz'],$this->models->actors);
        self::assertSame('delegated',$this->board->read()['jobs'][$second]['state']);
        Http::assertNothingSent();
    }

    public function test_one_dead_worker_is_held_with_its_receipt_and_never_replayed(): void
    {
        $id=$this->add('social');
        $this->board->transact(function (&$s) use ($id) {
            foreach ($s['jobs'] as &$j) if ($j['parent']===$id) {
                $j['state']='running';
                $j['worker_lane']=1;
                $j['inflight']=['actor'=>'social','upstream_request_id'=>'receipt-keep'];
            }
        });
        $this->add('media');
        self::assertSame('blocked',$this->main->chatStep());
        $s=$this->board->read();
        $job=array_values(array_filter($s['jobs'],fn($j)=>$j['parent']===$id))[0];
        self::assertSame('unknown',$job['state']);
        self::assertSame('receipt-keep',$job['inflight']['upstream_request_id']);
        self::assertTrue(Desk::held($s,'social'));
        self::assertSame([],$this->models->actors);
        self::assertSame('accepted',$this->peer->chatStep());
        self::assertSame(['media','araz'],$this->models->actors);
    }

    public function test_urgent_signal_beats_an_older_chat_and_peer_never_schedules_periodic_work(): void
    {
        $this->add('media');
        $this->board->transact(function (&$s) {
            $s['desk']['support']=['at'=>time(),'metrics'=>['urgent_waiting'=>1]];
            $id=Board::enqueue($s,'support','بررسی صف','urgent');
            $s['jobs'][$id]+=['urgent_support'=>true,'signal'=>'support'];
        });
        $seen=[];
        $this->main->onFirstClaim(function () use (&$seen) {
            $s=$this->board->read();
            $seen=array_column(array_filter($s['jobs'],fn($j)=>$j['state']==='running'),'role');
        });
        // Use the scheduling entry point with a fresh observation and no due periodic jobs.
        $this->board->transact(function (&$s) {
            $s['refresh_attempt']=now()->timestamp;
            foreach (Desk::PERIODS as $role=>$interval) {
                $s['due'][$role]=now()->timestamp+3600;
                $s['desk'][$role]['at']=now()->timestamp;
            }
        });
        $this->main->tick();
        self::assertSame(['support'],$seen);
        $this->board->transact(function (&$s) {$s['due']=[];});
        $this->peer->tick();
        self::assertCount(3,$this->board->read()['jobs']);
        Http::assertNothingSent();
    }

    public function test_assistant_respects_maintenance_lock_and_refuses_unbounded_cli(): void
    {
        $this->add('social');
        $guard=fopen($this->board->dir.'/worker.lock','c');
        try {
            self::assertTrue(flock($guard,LOCK_EX|LOCK_NB));
            self::assertSame('busy',$this->peer->chatStep());
        } finally {fclose($guard);}
        $this->artisan('araz:organization assist')->assertExitCode(2);
        $this->artisan('araz:organization tick --until=1')->assertExitCode(2);
        self::assertSame([],$this->models->actors);
    }
}
