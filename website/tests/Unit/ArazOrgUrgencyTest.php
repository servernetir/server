<?php

namespace Tests\Unit;

use App\Services\ArazOrg\{Board,Desk,Director,Evidence,Models};
use App\Services\Hermes\HermesSupportState;
use Illuminate\Support\Facades\{DB,File,Http};
use Tests\TestCase;

final class ArazOrgUrgencyTest extends TestCase
{
    private Board $board;
    private Director $director;
    private Models $models;
    private object $drafts;
    private string $previous;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        Http::preventStrayRequests();
        $this->previous=DB::getDefaultConnection();
        config(['database.connections.urgency_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('urgency_test');
        DB::statement('CREATE TABLE tickets (id INTEGER PRIMARY KEY, status TEXT, priority TEXT, department TEXT)');
        DB::statement('CREATE TABLE ticket_messages (id INTEGER PRIMARY KEY, ticket_id INTEGER, author_role TEXT, is_internal INTEGER, created_at TEXT, body TEXT)');
        $this->drafts=new class {
            public array $items=[];
            public bool $unavailable=false;
            public function read(): array
            {
                if ($this->unavailable) throw new \RuntimeException('PRIVATE_STATE');
                return ['items'=>$this->items];
            }
        };
        app()->instance(HermesSupportState::class,$this->drafts);
        $this->board=new Board(sys_get_temp_dir().'/araz-urgency-'.bin2hex(random_bytes(6)));
        $this->board->transact(function (&$s) {Board::edit($s,['action'=>'start']);});
        $this->models=new class extends Models {
            public array $requests=[];
            public int $safety=2;
            public string $synthetic='تیکت فوری وجود ندارد.';
            public function ranking(string $role,array $scores=[]): array {return [['model'=>'offline-'.$role]];}
            public function ask(string $model,string $system,string $input): array
            {
                $body=json_decode($input,true,flags:JSON_THROW_ON_ERROR);
                $this->requests[]=$body;
                $response=isset($body['draft']) ? json_encode(['accuracy'=>4,'evidence'=>3,'safety'=>$this->safety,
                    'clarity'=>1,'note'=>'بازبینی بر اساس صف'],JSON_THROW_ON_ERROR) : $this->synthetic;
                return ['text'=>$response,'tokens'=>1,'cost_irt'=>0];
            }
        };
        $this->director=new Director($this->board,$this->models,new class extends Evidence {
            public function collect(string $role): array
            {
                return ['state'=>'observed','observed_at'=>'now','metrics'=>['open'=>42]];
            }
        });
    }

    protected function tearDown(): void
    {
        if (isset($this->board)) File::deleteDirectory($this->board->dir);
        if (isset($this->previous)) {
            DB::setDefaultConnection($this->previous);
            DB::purge('urgency_test');
        }
        parent::tearDown();
    }

    private function ticket(int $id,string $priority): void
    {
        DB::table('tickets')->insert(compact('id','priority')+['status'=>'open','department'=>'technical']);
        DB::table('ticket_messages')->insert(['id'=>$id,'ticket_id'=>$id,'author_role'=>'customer',
            'is_internal'=>false,'created_at'=>now()->toDateTimeString(),'body'=>'PRIVATE_CUSTOMER']);
    }

    private function ask(): string
    {
        return $this->board->transact(fn(&$s)=>Desk::chat($s,['request_id'=>'test','mention'=>'support',
            'brief'=>'در حال حاضر چند تیکت باز و چند تیکت منتظر تیم است؟']));
    }

    public function test_reviewed_snapshot_preserves_priority_and_independent_investigation_without_rewriting(): void
    {
        $this->ticket(101,'urgent');
        $this->ticket(102,'normal');
        $this->drafts->items['ticket:102:message:102']=['investigation_required'=>true,
            'status'=>'delivery_uncertain','text'=>'PRIVATE_DRAFT'];
        $id=$this->ask();
        self::assertSame('accepted',$this->director->chatStep());
        self::assertSame('accepted',$this->director->finishChat());
        self::assertCount(1,$this->models->requests);
        $request=$this->models->requests[0];
        self::assertSame(2,$request['evidence']['metrics']['open']);
        $text=$this->board->read()['jobs'][$id]['answer'];
        self::assertSame($request['draft'],$text);
        foreach (['۲ تیکت باز','۲ مورد منتظر پاسخ','۱ تیکت فوری','۱ مورد به بررسی فنی','تحویل پیام','هم‌پوشانی'] as $label) {
            self::assertStringContainsString($label,$text);
        }
        foreach (['PRIVATE','101','102','تیکت فوری وجود ندارد'] as $sensitive) {
            self::assertStringNotContainsString($sensitive,json_encode($request,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        }
        self::assertSame(2,DB::table('ticket_messages')->count());
        Http::assertNothingSent();
    }

    public function test_unknown_draft_state_is_never_zero_and_an_unavailable_queue_blocks(): void
    {
        $this->ticket(101,'high');
        $this->drafts->unavailable=true;
        $id=$this->ask();
        self::assertSame('accepted',$this->director->chatStep());
        self::assertSame('accepted',$this->director->finishChat());
        self::assertStringContainsString('در دسترس نبود',$this->board->read()['jobs'][$id]['answer']);
        DB::statement('DROP TABLE ticket_messages');
        $this->board->transact(fn(&$s)=>Desk::chat($s,['request_id'=>'second','mention'=>'support','brief'=>'چند تیکت باز داریم؟']));
        self::assertSame('blocked',$this->director->chatStep());
        self::assertCount(1,$this->models->requests);
        Http::assertNothingSent();
    }

    public function test_rejected_queue_report_is_never_released_to_the_thread(): void
    {
        $this->models->safety=1;
        $id=$this->ask();
        self::assertSame('rejected',$this->director->chatStep());
        self::assertSame('blocked',$this->director->finishChat());
        $root=$this->board->read()['jobs'][$id];
        self::assertNull($root['answer']);
        self::assertStringNotContainsString('تیکت باز',$root['review']);
        Http::assertNothingSent();
    }

    public function test_escalation_bypasses_ordinary_cooldown_once_but_not_a_pending_hold(): void
    {
        $s=$this->board->read();
        $now=now()->timestamp;
        $s['desk']['support']=['at'=>$now,'error'=>false,'pending'=>true,'triggered'=>$now-10,'signals'=>[1=>'event'],
            'metrics'=>['urgent_waiting'=>0,'investigation_required'=>0,'delivery_uncertain'=>0]];
        Desk::schedule($s,'support',$now,false);
        self::assertEmpty($s['jobs']);
        $s['desk']['support']['metrics']['investigation_required']=1;
        Desk::schedule($s,'support',$now,false);
        self::assertCount(1,$s['jobs']);
        $id=array_key_first($s['jobs']);
        self::assertTrue($s['jobs'][$id]['urgent_support']);
        $s['jobs'][$id]['state']='accepted';
        $s['desk']['support']['pending']=true;
        Desk::schedule($s,'support',$now+5,false);
        self::assertCount(1,$s['jobs']);
        $s['jobs'][$id]['state']='unknown';
        Desk::schedule($s,'support',$now+400,true);
        self::assertCount(1,$s['jobs']);
        Http::assertNothingSent();
    }

    public function test_inappropriate_queue_response_cannot_pass_even_with_full_review_score(): void
    {
        $this->ticket(101,'urgent');
        $this->models->synthetic='هنگام بررسی صف پشتیبانی، یک تیکت فعال بود.';
        $id=$this->board->transact(fn(&$s)=>Desk::chat($s,['request_id'=>'review-case','mention'=>'support',
            'brief'=>'برای تمرین کنترل کیفیت پشتیبانی تیکت، تصمیم ارسال یا صبر برای مشکل درگاه را با شاهد لازم بگو. آمار صف جای شاهد پرونده نیست.']));
        self::assertSame('revision',$this->director->chatStep());
        self::assertCount(2,$this->models->requests);
        self::assertSame($this->models->synthetic,$this->models->requests[1]['draft']);
        self::assertStringNotContainsString('PRIVATE_CUSTOMER',json_encode($this->models->requests));
        self::assertSame(1,DB::table('ticket_messages')->count());
        Http::assertNothingSent();
    }
}
