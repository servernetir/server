<?php

namespace Tests\Unit;

use App\Models\{User,Setting};
use App\Services\ArazOrg\{Board,Director,Models,Evidence,Roster};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http,File};
use Illuminate\Support\Str;
use Tests\TestCase;

final class ArazOrgDeskTest extends TestCase
{
    use RefreshDatabase;

    private Board $board;
    private Director $director;
    private Models $models;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->board=new Board(sys_get_temp_dir().'/araz-desk-test-'.bin2hex(random_bytes(6)));
        app()->instance(Board::class,$this->board);
        $this->models=new class extends Models {
            public array $out=[];
            public array $inputs=[];
            public function refresh(): array {return ['fake'=>'updated'];}
            public function ranking(string $role,array $scores=[]): array {return [['model'=>'test-'.$role]];}
            public function ask(string $model,string $system,string $input): array {
                $this->inputs[]=json_decode($input,true,flags:JSON_THROW_ON_ERROR);
                if (!$this->out) throw new \RuntimeException('unexpected model call');
                return ['text'=>array_shift($this->out),'tokens'=>5,'cost_irt'=>1];
            }
        };
        $this->director=new Director($this->board,$this->models,new class extends Evidence {
            public function refresh(): array {return [];}
            public function collect(string $role): array {return ['state'=>'partial','observed_at'=>'now'];}
        });
        $owner=User::factory()->create(['role'=>'admin']);
        Setting::put('mcp_admin_owner_user_id',(string)$owner->id);
        $this->actingAs($owner);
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

    private function message(string $brief='وضعیت سئو و پشتیبانی را مقایسه کن'): array
    {
        return ['action'=>'chat','brief'=>$brief,'request_id'=>(string)Str::uuid()];
    }

    public function test_owner_can_open_chat_and_repeated_posts_create_only_one_auto_job(): void
    {
        $this->start();
        $this->get(route('admin.araz-org'))->assertOk()->assertSee('id="araz-chat"',false);
        $this->get(route('admin.araz-org',['chat'=>1]))->assertOk()->assertSee('id="araz-chat"',false);
        $url=route('admin.araz-org.action');
        $data=$this->message();
        $this->withHeader('X-Requested-With','XMLHttpRequest')->get(route('admin.araz-org',['chat'=>1,'fragment'=>1]))
            ->assertOk()->assertSee('data-chat-feed')->assertDontSee('name="request_id"',false);
        $this->flushHeaders();
        $this->post($url,$data)->assertRedirect();
        $this->post($url,$data)->assertRedirect();
        $this->post($url,['brief'=>'درخواست متفاوت']+$data)->assertStatus(409);
        $jobs=$this->board->read()['jobs'];
        self::assertCount(1,$jobs);
        $root=reset($jobs);
        self::assertSame('auto',$root['role']);
        self::assertTrue($root['chat']);
        self::assertNull($root['reply_to']);
        self::assertSame($data['brief'],$root['brief']);
        self::assertSame([],$this->models->inputs);
        Http::assertNothingSent();
    }

    public function test_other_admin_cannot_read_or_submit_chat(): void
    {
        $this->start();
        $this->actingAs(User::factory()->create(['role'=>'admin']));
        $this->get(route('admin.araz-org',['chat'=>1]))->assertForbidden();
        $this->post(route('admin.araz-org.action'),$this->message())->assertForbidden();
        self::assertSame([],$this->board->read()['jobs']);
        Http::assertNothingSent();
    }

    public function test_paused_unsafe_and_invalid_messages_never_enter_queue(): void
    {
        $url=route('admin.araz-org.action');
        $this->post($url,$this->message())->assertSessionHasErrors();
        $this->start();
        $this->post($url,$this->message('secret@example.com'))->assertSessionHasErrors();
        $this->post($url,['request_id'=>'invalid']+$this->message())->assertSessionHasErrors();
        $this->post($url,['reply_to'=>'invalid']+$this->message())->assertSessionHasErrors();
        self::assertSame([],$this->board->read()['jobs']);
        Http::assertNothingSent();
    }

    public function test_araz_collects_reviewed_reports_and_uses_summary_in_follow_up(): void
    {
        $this->start();
        $url=route('admin.araz-org.action');
        $this->post($url,$this->message())->assertRedirect();
        $id=array_key_first($this->board->read()['jobs']);
        $review='{"accuracy":4,"evidence":3,"safety":2,"clarity":1,"note":"تأیید بر اساس شاهد"}';
        $summary='جمع‌بندی آراز از دو گزارش';
        $this->models->out=['{"roles":["seo","support"]}','پیشنهاد اول',$review,'پیشنهاد دوم',$review,$summary];
        foreach (['delegated','accepted','accepted','accepted','idle'] as $state) {
            self::assertSame($state,$this->director->tick());
        }
        $jobs=$this->board->read()['jobs'];
        self::assertCount(3,$jobs);
        $children=array_filter($jobs,fn($job)=>$job['parent']===$id);
        self::assertEqualsCanonicalizing(['seo','support'],array_column($children,'role'));
        self::assertSame(['accepted','accepted'],array_column($children,'state'));
        self::assertSame('accepted',$jobs[$id]['state']);
        self::assertSame($summary,$jobs[$id]['answer']);
        self::assertCount(6,$this->models->inputs);
        $this->get(route('admin.araz-org',['chat'=>1]))->assertOk()->assertSee($summary);
        $next=['reply_to'=>$id]+$this->message('سلام آراز');
        $this->post($url,$next)->assertRedirect();
        $this->models->out=['{"roles":[],"reply":"سلام"}'];
        self::assertSame('accepted',$this->director->tick());
        $context=$this->models->inputs[6]['conversation'];
        self::assertIsArray($context);
        self::assertStringContainsString($summary,json_encode($context,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        $this->post($url,$next)->assertRedirect();
        self::assertSame('idle',$this->director->tick());
        $after=$this->board->read()['jobs'];
        self::assertCount(4,$after);
        $added=array_diff_key($after,$jobs);
        $reply=reset($added);
        self::assertSame('auto',$reply['role']);
        self::assertTrue($reply['chat']);
        self::assertSame($id,$reply['reply_to']);
        self::assertSame('سلام',$reply['answer']);
        self::assertCount(7,$this->models->inputs);
        Http::assertNothingSent();
    }

    public function test_operational_question_requires_an_assignment_and_an_unsettled_role_is_held(): void
    {
        $this->start();
        $this->post(route('admin.araz-org.action'),$this->message())->assertRedirect();
        $this->models->out=['{"roles":[],"reply":"پاسخ بدون گزارش"}'];
        self::assertSame('blocked',$this->director->tick());
        $this->board->transact(function (&$s) {
            $id=Board::enqueue($s,'support','اولین درخواست','one');
            $s['jobs'][$id]['state']='unknown';
            Board::enqueue($s,'support','درخواست دوم','two');
        });
        self::assertSame('idle',$this->director->tick());
        self::assertCount(1,$this->models->inputs);
    }

    public function test_normal_auto_assignment_cannot_bypass_manager_review_with_direct_reply(): void
    {
        $this->start();
        $id=$this->board->transact(fn(&$s)=>Board::enqueue($s,'auto','هدف','unique'));
        $this->models->out=['{"roles":[],"reply":"سلام"}'];
        self::assertSame('blocked',$this->director->tick());
        $jobs=$this->board->read()['jobs'];
        self::assertCount(1,$jobs);
        self::assertNull($jobs[$id]['answer']);
        Http::assertNothingSent();
    }
}
