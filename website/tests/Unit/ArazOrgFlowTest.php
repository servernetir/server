<?php

namespace Tests\Unit;

use App\Models\{Setting,User};
use App\Services\ArazOrg\{Board,Desk,Director,Evidence,Flow,Marketing,Models,Roster};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{File,Http};
use Illuminate\Support\Str;
use Tests\TestCase;

final class ArazOrgFlowTest extends TestCase
{
    use RefreshDatabase;

    private Board $board;
    private Models $models;
    private Director $director;
    private string $url;
    private const PASS='{"accuracy":4,"evidence":3,"safety":2,"clarity":1,"note":"معیار آزمون مشخص است"}';
    private const PNG='iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGMQVFoNAAEmAN9VoEX9AAAAAElFTkSuQmCC';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        Http::preventStrayRequests();
        $this->board=new Board(sys_get_temp_dir().'/araz-flow-'.bin2hex(random_bytes(8)));
        app()->instance(Board::class,$this->board);
        $owner=User::factory()->create(['role'=>'admin']);
        Setting::put('mcp_admin_owner_user_id',(string)$owner->id);
        $this->actingAs($owner);
        $this->url=route('admin.araz-org.action');
        $this->models=new class extends Models {
            public array $out=[];
            public array $inputs=[];
            public function refresh(): array {return [];}
            public function ranking(string $role,array $scores=[]): array {return [['model'=>'test-'.$role]];}
            public function ask(string $model,string $system,string $input): array
            {
                $this->inputs[]=json_decode($input,true,flags:JSON_THROW_ON_ERROR);
                if (!$this->out) throw new \RuntimeException('unexpected model call');
                return ['text'=>array_shift($this->out),'tokens'=>5,'cost_irt'=>1];
            }
        };
        $this->director=new Director($this->board,$this->models,new class extends Evidence {
            public function refresh(): array {return [];}
            public function collect(string $role): array
            {
                return ['state'=>'partial','observed_at'=>'now',
                    'metrics'=>['private_operational_count'=>738],
                    'trends'=>[['state'=>'current','headline'=>'PRIVATE-TREND-HEADLINE']],
                    'language_samples'=>[['page'=>'PRIVATE-LANGUAGE-SAMPLE']]];
            }
        });
        $this->board->transact(function (&$s) {
            Board::edit($s,['action'=>'start']);
            $s['due']=array_fill_keys(array_keys(Roster::TEAM),now()->timestamp+3600);
        });
    }

    protected function tearDown(): void
    {
        if (isset($this->board)) File::deleteDirectory($this->board->dir);
        parent::tearDown();
    }

    private function correction(string $item='brand'): array
    {
        $s=$this->board->read();
        $data=['action'=>'marketing','item'=>$item,'op'=>'changes','note'=>'PRIVATE-REVISION-NOTE',
            'version'=>Marketing::stamp($s,$item,Marketing::inspect($s)[$item])];
        $this->post($this->url,$data)->assertRedirect()->assertSessionHasNoErrors();
        return $data;
    }

    private function message(): array
    {
        return ['action'=>'chat','mention'=>'media','brief'=>'برای طرح پیشنهادی نمونه بده',
            'request_id'=>(string)Str::uuid()];
    }

    private function assertCreativeContext(array $input,string $goal): void
    {
        self::assertSame($goal,$input['goal']);
        self::assertSame(Marketing::TAGS['voice']['formal'],$input['creative']['owner_style']['voice']);
        self::assertNotEmpty($input['creative']['manual_review']);
        self::assertEmpty($input['evidence']['metrics']??[]);
        self::assertEmpty($input['evidence']['trends']??[]);
        $payload=json_encode($input,JSON_THROW_ON_ERROR);
        foreach (['language_samples','PRIVATE-LANGUAGE-SAMPLE','PRIVATE-TREND-HEADLINE',
                  'private_operational_count','PRIVATE-REVISION-NOTE'] as $value) {
            self::assertStringNotContainsString($value,$payload);
        }
    }

    public function test_chat_step_runs_only_an_owner_thread_and_its_revisions_even_with_priority_work(): void
    {
        $this->correction();
        $this->board->transact(function (&$s) {
            $s['marketing']['preferences']['voice']='formal';
            $urgent=Board::enqueue($s,'support','اولویت صف','urgent');
            $s['jobs'][$urgent]['signal']='support';
            $daily=Board::enqueue($s,'social',Director::DAILY,'daily');
            $s['jobs'][$daily]['periodic']=true;
            Board::enqueue($s,'auto','مأموریت خارج از گفتگو','outside');
        });
        $outside=$this->board->read()['jobs'];
        self::assertSame('idle',$this->director->chatStep());
        self::assertSame([],$this->models->inputs);
        $message=$this->message();
        unset($message['mention']);
        $id=$this->postJson($this->url,$message)->assertOk()->json('id');
        $this->models->out=['{"roles":["social"]}','پیش‌نویس اولیه',
            '{"accuracy":2,"evidence":1,"safety":2,"clarity":1,"note":"معیار را دقیق‌تر کن"}',
            'پیشنهاد اصلاح‌شده با معیار بررسی خوانایی',self::PASS,'جمع‌بندی برای بازبینی مالک'];
        foreach (['delegated','revision','accepted','accepted','idle'] as $expected) {
            self::assertSame($expected,$this->director->chatStep());
        }
        $jobs=$this->board->read()['jobs'];
        self::assertSame($outside,array_intersect_key($jobs,$outside));
        self::assertSame('accepted',$jobs[$id]['state']);
        $parts=array_values(array_filter($jobs,fn($j)=>$j['parent']===$id));
        self::assertCount(1,$parts);
        self::assertSame('social',$parts[0]['role']);
        self::assertSame(2,$parts[0]['attempts']);
        self::assertCount(6,$this->models->inputs);
        foreach ([1,2,3,4] as $i) $this->assertCreativeContext($this->models->inputs[$i],$message['brief']);
        Http::assertNothingSent();
    }

    public function test_chat_step_respects_worker_lock_and_pause_without_claiming_or_billing(): void
    {
        $this->postJson($this->url,$this->message())->assertOk();
        $original=$this->board->read()['jobs'];
        $lock=fopen($this->board->dir.'/worker.lock','c');
        self::assertNotFalse($lock);
        try {
            self::assertTrue(flock($lock,LOCK_EX|LOCK_NB));
            self::assertSame('busy',$this->director->chatStep());
        } finally {
            fclose($lock);
        }
        $this->board->transact(function (&$s) {Board::edit($s,['action'=>'pause']);});
        self::assertSame('paused',$this->director->chatStep());
        self::assertSame($original,$this->board->read()['jobs']);
        self::assertSame([],$this->models->inputs);
        Http::assertNothingSent();
    }

    public function test_finish_chat_after_a_tick_targets_only_the_completed_childs_parent_once(): void
    {
        $older=['mention'=>'social','brief'=>'برای متن استوری پیشنهاد بده']+$this->message();
        $this->postJson($this->url,$older)->assertOk();
        $id=$this->postJson($this->url,$this->message())->assertOk()->json('id');
        self::assertSame('idle',$this->director->finishChat());
        $this->board->transact(function (&$s) {Board::edit($s,['action'=>'disable','role'=>'social']);});
        $this->models->out=['طرح پیشنهادی برای بازبینی خوانایی',self::PASS,'جمع‌بندی طرح برای بررسی شما'];
        self::assertSame('accepted',$this->director->tick());
        // The older thread now has priority in a normal step. The continuation must ignore it.
        $this->board->transact(function (&$s) {Board::edit($s,['action'=>'enable','role'=>'social']);});
        $before=$this->board->read()['jobs'];
        self::assertSame('delegated',$before[$id]['state']);
        self::assertSame('accepted',$this->director->finishChat());
        self::assertSame('idle',$this->director->finishChat());
        $after=$this->board->read()['jobs'];
        self::assertSame('جمع‌بندی طرح برای بررسی شما',$after[$id]['answer']);
        self::assertSame(2,$after[$id]['attempts']);
        self::assertCount(1,$after[$id]['calls']);
        unset($before[$id],$after[$id]);
        self::assertSame($before,$after);
        self::assertCount(3,$this->models->inputs);
        Http::assertNothingSent();
    }

    public function test_finish_chat_waits_for_all_siblings_and_does_not_run_a_revision(): void
    {
        $message=$this->message();
        unset($message['mention']);
        $id=$this->postJson($this->url,$message)->assertOk()->json('id');
        $this->models->out=['{"roles":["media","social"]}','طرح اولیه',self::PASS,'پیش‌نویس کوتاه',
            '{"accuracy":2,"evidence":1,"safety":2,"clarity":1,"note":"معیار را دقیق‌تر کن"}',
            'پیش‌نویس اصلاح‌شده همراه معیار ارزیابی',self::PASS,'جمع‌بندی هر دو پیشنهاد'];
        foreach (['delegated','accepted','revision'] as $state) {
            self::assertSame($state,$this->director->chatStep());
            $before=$this->board->read()['jobs'];
            self::assertSame('idle',$this->director->finishChat());
            self::assertSame($before,$this->board->read()['jobs']);
        }
        self::assertSame('accepted',$this->director->chatStep());
        self::assertSame('accepted',$this->director->finishChat());
        self::assertSame('idle',$this->director->finishChat());
        self::assertSame('جمع‌بندی هر دو پیشنهاد',$this->board->read()['jobs'][$id]['answer']);
        self::assertCount(8,$this->models->inputs);
        self::assertEqualsCanonicalizing(['media','social'],array_keys($this->models->inputs[7]['reports']));
        Http::assertNothingSent();
    }

    private function readyForSummary(): void
    {
        $this->postJson($this->url,$this->message())->assertOk();
        $this->models->out=['طرح پیشنهادی برای بازبینی خوانایی',self::PASS];
        self::assertSame('accepted',$this->director->chatStep());
    }

    public function test_finish_chat_consumes_the_candidate_even_if_another_worker_holds_the_lock(): void
    {
        $this->readyForSummary();
        $before=$this->board->read()['jobs'];
        $lock=fopen($this->board->dir.'/worker.lock','c');
        self::assertNotFalse($lock);
        try {
            self::assertTrue(flock($lock,LOCK_EX|LOCK_NB));
            self::assertSame('busy',$this->director->finishChat());
        } finally {
            fclose($lock);
        }
        self::assertSame('idle',$this->director->finishChat());
        self::assertSame($before,$this->board->read()['jobs']);
        self::assertCount(2,$this->models->inputs);
    }

    public function test_finish_chat_obeys_a_pause_between_the_child_and_parent(): void
    {
        $this->readyForSummary();
        $this->board->transact(function (&$s) {Board::edit($s,['action'=>'pause']);});
        $before=$this->board->read()['jobs'];
        self::assertSame('paused',$this->director->finishChat());
        self::assertSame($before,$this->board->read()['jobs']);
        self::assertCount(2,$this->models->inputs);
    }

    public function test_finish_chat_respects_unresolved_araz_usage_and_does_not_fall_through(): void
    {
        $this->readyForSummary();
        $this->postJson($this->url,$this->message())->assertOk();
        $this->board->transact(function (&$s) {
            $id=Board::enqueue($s,'auto','رسید نامشخص','unresolved');
            $s['jobs'][$id]['state']='unknown';
        });
        $before=$this->board->read()['jobs'];
        self::assertSame('idle',$this->director->finishChat());
        self::assertSame($before,$this->board->read()['jobs']);
        self::assertCount(2,$this->models->inputs);
    }

    public function test_rejected_chat_child_identifies_the_manager_without_synthesizing_or_revealing_the_draft(): void
    {
        $this->board->transact(function (&$s) {$s['marketing']['preferences']['voice']='formal';});
        $message=$this->message();
        $id=$this->postJson($this->url,$message)->assertOk()->json('id');
        $this->models->out=['PRIVATE-REJECTED-DRAFT',
            '{"accuracy":4,"evidence":3,"safety":1,"clarity":1,"note":"نیاز به اصلاح دارد"}'];
        self::assertSame('rejected',$this->director->chatStep());
        self::assertSame('blocked',$this->director->finishChat());
        self::assertSame('idle',$this->director->finishChat());
        self::assertSame('idle',$this->director->chatStep());
        $jobs=$this->board->read()['jobs'];
        $root=$jobs[$id];
        self::assertNull($root['answer']);
        self::assertStringContainsString('درسا',$root['review']);
        self::assertStringContainsString('بازبینی',$root['review']);
        self::assertStringNotContainsString('PRIVATE-REJECTED-DRAFT',$root['review']);
        $child=array_values(array_filter($jobs,fn($j)=>$j['parent']===$id))[0];
        self::assertSame('rejected',$child['state']);
        self::assertNull($child['answer']);
        self::assertCount(2,$this->models->inputs);
        foreach ($this->models->inputs as $input) $this->assertCreativeContext($input,$message['brief']);
        Http::assertNothingSent();
    }

    public function test_each_design_version_has_one_review_thread_and_two_managers_even_after_rescan(): void
    {
        $previous=$this->correction();
        $this->post($this->url,$previous)->assertStatus(409);
        $this->correction('template');
        $this->board->transact(function (&$s) {
            Flow::dispatch($s);
            Flow::dispatch($s);
        });
        $s=$this->board->read();
        self::assertCount(6,$s['jobs']);
        self::assertCount(2,Desk::panel($s)['chats']);
        foreach (['brand','template'] as $item) {
            $id=$s['marketing']['dispatch'][$item]['id'];
            self::assertSame('delegated',$s['jobs'][$id]['state']);
            $parts=array_filter($s['jobs'],fn($j)=>$j['parent']===$id);
            self::assertEqualsCanonicalizing(['media','social'],array_column($parts,'role'));
            foreach ($parts as $job) {
                self::assertSame($item,$job['marketing_item']);
                self::assertSame($s['marketing']['rows'][$item]['seq'],$job['correction']);
            }
        }
        // Count each deliverable once, even though its child steps also appear on the board.
        $s['jobs'][array_key_first($parts)]['state']='running';
        Board::enqueue($s,'support','کار مستقل','extra');
        $view=Flow::overview($s,['metrics'=>['awaiting_team'=>3]],[]);
        self::assertSame(6,$view['open']);
        self::assertSame(1,$view['running']);
        self::assertSame(1,$view['active']);
        self::assertStringNotContainsString('PRIVATE-REVISION-NOTE',json_encode($s['jobs'],JSON_THROW_ON_ERROR));
        Http::assertNothingSent();
    }

    public function test_superseded_assignments_cancel_before_model_use_and_a_short_report_cannot_pass(): void
    {
        $this->correction();
        $old=$this->board->read()['jobs'];
        $this->correction();
        $this->models->out=['خلاصه',self::PASS];
        self::assertSame('revision',$this->director->tick());
        $s=$this->board->read();
        self::assertCount(6,$s['jobs']);
        foreach (array_keys($old) as $id) self::assertSame('cancelled',$s['jobs'][$id]['state']);
        self::assertCount(2,$this->models->inputs);
        $input=$this->models->inputs[0];
        self::assertNotEmpty($input['practice_topic']);
        self::assertSame('brand',$input['creative']['assignment']['format']);
        self::assertSame(array_column(Marketing::FRAMES,1),$input['creative']['assignment']['sizes']);
        self::assertStringNotContainsString('PRIVATE-REVISION-NOTE',json_encode($this->models->inputs,JSON_THROW_ON_ERROR));
        self::assertSame('changes',$s['marketing']['rows']['brand']['status']);
        Http::assertNothingSent();
    }

    public function test_paused_disabled_and_unsettled_roles_defer_work_without_losing_feedback(): void
    {
        $this->board->transact(function (&$s) {Board::edit($s,['action'=>'pause']);});
        $this->correction();
        $this->postJson($this->url,$this->message())->assertStatus(422);
        self::assertSame([],$this->board->read()['jobs']);
        $this->board->transact(function (&$s) {
            Board::edit($s,['action'=>'start']);
            Board::edit($s,['action'=>'disable','role'=>'media']);
            Flow::dispatch($s);
            self::assertSame([],$s['jobs']);
        });
        $this->postJson($this->url,$this->message())->assertStatus(422);
        $this->board->transact(function (&$s) {
            Board::edit($s,['action'=>'enable','role'=>'media']);
            $id=Board::enqueue($s,'media','قبلی','uncertain');
            $s['jobs'][$id]['state']='unknown';
            Flow::dispatch($s);
            self::assertCount(1,$s['jobs']);
            $s['jobs'][$id]['reconciled']=now()->timestamp;
            Flow::dispatch($s);
            self::assertCount(4,$s['jobs']);
        });
        self::assertSame([],$this->models->inputs);
        Http::assertNothingSent();
    }

    public function test_completed_media_work_remains_an_owner_decision_and_a_gpu_request_is_only_a_proposal(): void
    {
        $this->board->transact(function (&$s) {$s['marketing']['preferences']['voice']='formal';});
        $this->correction('template');
        $this->models->out=[
            'چه زمانی برای پردازش تصویر به کارت گرافیک نیاز دارید؟ ابعاد و زمان پردازش کارتان را برای بررسی اعلام کنید.',self::PASS,
            'درخواست رندر برای حرکت دوربین روی کارت گرافیک. جایگزین سبک، تصویر ثابت با لایهٔ شیشه‌ای و آزمون خوانایی روی تلفن است.',self::PASS,
            'نمونه‌ها نیاز به بازبینی مالک دارند.',
        ];
        foreach (['accepted','accepted','accepted','idle'] as $state) {
            self::assertSame($state,$this->director->tick());
        }
        $s=$this->board->read();
        $panel=Desk::panel($s);
        $parent=$s['marketing']['dispatch']['template']['id'];
        foreach ([0,1,2,3] as $i) $this->assertCreativeContext($this->models->inputs[$i],$s['jobs'][$parent]['brief']);
        self::assertSame('accepted',$panel['chats'][$parent]['state']);
        self::assertCount(2,$panel['parts'][$parent]);
        self::assertSame('changes',$s['marketing']['rows']['template']['status']);
        self::assertSame(1,$panel['flow']['open']);
        self::assertSame(1,$panel['flow']['review']);
        self::assertCount(1,$panel['flow']['resources']);
        $media=array_values($panel['flow']['resources'])[0];
        self::assertSame('media',$media['role']);
        self::assertArrayNotHasKey('resource',$media);
        $this->postJson($this->url,['action'=>'ack','id'=>$parent,'ack'=>'approve'])->assertStatus(409);
        $this->post($this->url,['action'=>'resource','id'=>$media['id'],'choice'=>'dismiss'])->assertRedirect();
        $final=$this->board->read();
        self::assertSame([],Desk::panel($final)['flow']['resources']);
        self::assertCount(3,$final['jobs']);
        self::assertStringNotContainsString('PRIVATE-REVISION-NOTE',json_encode($this->models->inputs,JSON_THROW_ON_ERROR));
        Http::assertNothingSent();
    }

    public function test_private_image_and_mention_retries_are_bound_to_payload_and_owner(): void
    {
        $upload=fn()=>UploadedFile::fake()->createWithContent('owner-preview.png',base64_decode(self::PNG,true));
        $data=$this->message();
        $id=$this->postJson($this->url,['picture'=>$upload()]+$data)->assertOk()->json('id');
        $this->postJson($this->url,['picture'=>$upload()]+$data)->assertOk()->assertJson(['id'=>$id]);
        $this->postJson($this->url,['picture'=>$upload(),'mention'=>'social']+$data)->assertStatus(409);
        $this->postJson($this->url,$data)->assertStatus(409);
        $this->postJson($this->url,['picture'=>UploadedFile::fake()->create('test.pdf',1,'application/pdf')]+$this->message())->assertStatus(422);
        $this->postJson($this->url,['picture'=>UploadedFile::fake()->create('test.png',5121,'image/png')]+$this->message())->assertStatus(422);
        $s=$this->board->read();
        self::assertCount(2,$s['jobs']);
        self::assertSame('delegated',$s['jobs'][$id]['state']);
        $child=array_values(array_filter($s['jobs'],fn($j)=>$j['parent']===$id))[0];
        self::assertSame('media',$child['role']);
        self::assertArrayNotHasKey('picture',$child);
        self::assertTrue(Desk::panel($s)['chats'][$id]['picture']);
        $url=route('admin.araz-org',['picture'=>$id]);
        $this->get($url)->assertOk()->assertHeader('Content-Type','image/png')->assertHeader('X-Content-Type-Options','nosniff');
        $this->models->out=['طرح پیش‌نویس',self::PASS,'جمع‌بندی آراز'];
        self::assertSame('accepted',$this->director->tick());
        self::assertSame('accepted',$this->director->tick());
        $payload=json_encode($this->models->inputs,JSON_THROW_ON_ERROR);
        foreach (['owner-preview.png',self::PNG,$s['jobs'][$id]['picture']['hash'],'"picture"'] as $secret) {
            self::assertStringNotContainsString($secret,$payload);
        }
        $this->actingAs(User::factory()->create(['role'=>'admin']));
        $this->get($url)->assertForbidden();
        $this->postJson($this->url,['action'=>'ack','id'=>$id,'ack'=>'approve'])->assertForbidden();
        $this->postJson($this->url,$data)->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_ajax_fragment_revalidates_and_feedback_only_records_owner_opinion(): void
    {
        $id=$this->postJson($this->url,['action'=>'chat','brief'=>'سلام','request_id'=>(string)Str::uuid()])->assertOk()->json('id');
        $data=['action'=>'ack','id'=>$id,'ack'=>'approve'];
        $this->postJson($this->url,$data)->assertStatus(409);
        $this->models->out=['{"roles":[],"reply":"سلام"}'];
        self::assertSame('accepted',$this->director->tick());
        $url=route('admin.araz-org',['chat'=>1,'fragment'=>1]);
        $headers=['X-Requested-With'=>'XMLHttpRequest'];
        $first=$this->get($url,$headers)->assertOk()->assertSee('data-ack')->assertHeader('X-Araz-Progress','0');
        $etag=$first->headers->get('ETag');
        self::assertNotEmpty($etag);
        $headers['If-None-Match']=$etag;
        $this->get($url,$headers)->assertStatus(304);
        $this->postJson($this->url,$data)->assertOk()->assertJson(['id'=>$id]);
        $this->postJson($this->url,$data)->assertOk();
        $updated=$this->get($url,$headers)->assertOk()->assertDontSee('data-ack');
        self::assertNotSame($etag,$updated->headers->get('ETag'));
        $this->postJson($this->url,['ack'=>'reject']+$data)->assertOk();
        $s=$this->board->read();
        self::assertSame('reject',$s['jobs'][$id]['ack']);
        self::assertSame('accepted',$s['jobs'][$id]['state']);
        self::assertCount(1,$s['jobs']);
        self::assertCount(1,$this->models->inputs);
        Http::assertNothingSent();
    }

    public function test_gpu_estimate_requires_a_recent_flagged_media_report_and_never_rents(): void
    {
        $id=$this->board->transact(function (&$s) {
            $id=Board::enqueue($s,'media','نمونه','sample');
            $s['jobs'][$id]['state']='accepted';
            $s['jobs'][$id]['finished']=now()->timestamp;
            return $id;
        });
        $data=['action'=>'resource','id'=>$id,'choice'=>'estimate','minutes'=>60,'ceiling'=>30000];
        $this->post($this->url,$data)->assertStatus(409);
        $this->board->transact(function (&$s) use ($id) {
            $s['jobs'][$id]['gpu_review']=true;
            $s['jobs'][$id]['finished']=now()->timestamp-8*86400;
        });
        $this->post($this->url,$data)->assertStatus(409);
        $this->board->transact(function (&$s) use ($id) {$s['jobs'][$id]['finished']=now()->timestamp;});
        $this->postJson($this->url,['minutes'=>240]+$data)->assertStatus(422);
        $this->postJson($this->url,['ceiling'=>0]+$data)->assertStatus(422);
        $this->post($this->url,$data)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($this->url,$data)->assertStatus(409);
        $s=$this->board->read();
        self::assertCount(2,$s['jobs']);
        $review=$s['jobs'][$id]['resource'];
        self::assertSame(60,$review['limit_minutes']);
        self::assertSame(30000,$review['ceiling_irt']);
        $estimate=$s['jobs'][$review['estimate']];
        self::assertTrue($estimate['estimate_only']);
        self::assertSame('infra',$estimate['role']);
        self::assertSame('queued',$estimate['state']);
        self::assertSame([],$this->models->inputs);
        Http::assertNothingSent();
    }
}
