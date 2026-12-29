<?php

namespace Tests\Unit;

use App\Models\{Setting, User};
use App\Services\ArazOrg\{Board, Director, Evidence, Marketing, Models, Roster};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{File, Http};
use Tests\TestCase;

final class ArazOrgMarketingTest extends TestCase
{
    use RefreshDatabase;

    private Board $board;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->board = new Board(sys_get_temp_dir().'/araz-marketing-'.bin2hex(random_bytes(8)));
        app()->instance(Board::class, $this->board);
        $this->owner = User::factory()->create(['role'=>'admin']);
        Setting::put('mcp_admin_owner_user_id', (string) $this->owner->id);
        $this->actingAs($this->owner);
    }

    protected function tearDown(): void
    {
        if (isset($this->board)) File::deleteDirectory($this->board->dir);
        parent::tearDown();
    }

    private function url(string $item, array $extra=[]): string
    {
        return route('admin.araz-org', ['marketing'=>1, 'item'=>$item]+$extra);
    }

    private function row(string $item): array
    {
        return Marketing::inspect($this->board->read())[$item];
    }

    private function form(string $item, string $op, array $extra=[]): array
    {
        $s=$this->board->read();
        $row=Marketing::inspect($s)[$item];
        return $extra+['action'=>'marketing', 'op'=>$op, 'item'=>$item, 'version'=>Marketing::stamp($s,$item,$row)];
    }

    private function change(string $item, string $op, array $extra=[])
    {
        return $this->post(route('admin.araz-org.action'), $this->form($item,$op,$extra));
    }

    private function approve(string $item): void
    {
        $this->change($item,'approve',['checked'=>'1'])->assertRedirect($this->url($item))->assertSessionHasNoErrors();
        self::assertSame('approved',$this->row($item)['status']);
        self::assertSame($this->owner->id,$this->row($item)['reviewer']);
    }

    private function fields(string $id): array
    {
        return array_intersect_key($this->row($id)['data'],array_flip([
            'title','caption','cta','channel','product','locale','date','kind',
        ]));
    }

    public function test_private_marketing_views_and_writes_are_owner_only(): void
    {
        $before=$this->board->read();
        $this->actingAs(User::factory()->create(['role'=>'admin']));
        $this->get($this->url('brand'))->assertForbidden();
        $this->change('brand','approve',['checked'=>'1'])->assertForbidden();
        $this->change('d02','save')->assertForbidden();
        $this->actingAs($this->owner);
        foreach (['brand','template','d02','d03','d05','d01','s02'] as $item) {
            $page=$this->get($this->url($item))->assertOk()->assertSee('id="sn-marketing"',false);
            self::assertStringContainsString('no-store',$page->headers->get('Cache-Control'));
        }
        $this->get($this->url('not-an-item'))->assertNotFound();
        self::assertSame($before,$this->board->read());
        Http::assertNothingSent();
    }

    public function test_owner_approval_is_ordered_version_bound_and_never_implicitly_restored(): void
    {
        $this->change('template','approve',['checked'=>'1'])->assertSessionHasErrors('marketing');
        $this->change('brand','approve')->assertSessionHasErrors('marketing');
        $this->change('brand','publish')->assertSessionHasErrors('op');
        $this->change('brand','done')->assertSessionHasErrors('marketing');
        $this->change('d01','done')->assertSessionHasNoErrors();
        self::assertSame('done',$this->row('d01')['status']);
        $this->approve('brand');
        $this->change('d05','approve',['checked'=>'1'])->assertSessionHasErrors('marketing');
        $this->approve('template');
        $old=$this->form('d05','approve',['checked'=>'1']);
        $this->approve('d05');
        $before=$this->board->read();
        $this->post(route('admin.araz-org.action'),$old)->assertStatus(409);
        self::assertSame($before,$this->board->read());
        $openTab=$this->form('d05','withdrawn');
        $this->change('brand','withdrawn')->assertSessionHasNoErrors();
        foreach (['template','d05'] as $id) {
            self::assertSame('stale',$this->row($id)['status']);
            self::assertFalse($this->row($id)['open']);
        }
        $this->post(route('admin.araz-org.action'),$openTab)->assertStatus(409);
        $this->approve('brand');
        self::assertSame('stale',$this->row('template')['status']);
        $this->approve('template');
        self::assertSame('stale',$this->row('d05')['status']);
        $this->approve('d05');
        $this->change('template','save',['layout'=>'steps'])->assertSessionHasNoErrors();
        self::assertSame('waiting',$this->row('template')['status']);
        self::assertSame('stale',$this->row('d05')['status']);
        self::assertSame('done',$this->row('d01')['status']);
        self::assertSame([],$this->board->read()['jobs']);
        Http::assertNothingSent();
    }

    public function test_final_images_require_private_access_and_are_bound_to_the_post(): void
    {
        $this->approve('brand');
        $this->approve('template');
        foreach (['d02','d03','s02'] as $id) {
            $this->change($id,'approve',['checked'=>'1'])->assertSessionHasErrors('marketing');
        }
        // Two real, distinct 1x1 PNG files. File metadata and content both have to be valid.
        $images=[
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGMQVFoNAAEmAN9VoEX9AAAAAElFTkSuQmCC',
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGMIVmEEAAFGAHn6lM90AAAAAElFTkSuQmCC',
        ];
        $files=[];
        foreach ($images as $i=>$bytes) {
            $files[]=UploadedFile::fake()->createWithContent('slide-'.$i.'.png',base64_decode($bytes,true));
        }
        $this->change('d03','save',['media'=>$files]+$this->fields('d03'))->assertSessionHasNoErrors();
        $assets=$this->row('d03')['data']['assets'];
        self::assertCount(2,$assets);
        $hash=hash('sha256',base64_decode($images[0],true));
        self::assertSame($hash,$assets[0]['hash']);
        $this->approve('d03');
        self::assertSame('waiting',$this->row('s03')['status']);
        $url=$this->url('d03',['asset'=>$hash]);
        $this->get($url)->assertOk()->assertHeader('Content-Type','image/png')->assertHeader('X-Content-Type-Options','nosniff');
        $this->get($this->url('d02',['asset'=>$hash]))->assertNotFound();
        $this->actingAs(User::factory()->create(['role'=>'admin']))->get($url)->assertForbidden();
        $this->actingAs($this->owner);
        $this->change('d03','save',['clear'=>'1']+$this->fields('d03'))->assertSessionHasNoErrors();
        self::assertSame('waiting',$this->row('d03')['status']);
        $this->get($url)->assertNotFound();
        $this->change('d03','approve',['checked'=>'1'])->assertSessionHasErrors('marketing');
        Http::assertNothingSent();
    }

    public function test_reported_spend_and_attribution_are_scoped_to_the_approved_version(): void
    {
        $stats=['reach'=>1000,'visits'=>70,'signups'=>8,'buyers'=>3,'spend'=>900000,'margin'=>1800000];
        $this->change('d05','measure',['stats'=>$stats])->assertSessionHasErrors('marketing');
        foreach (['brand','template','d05'] as $id) $this->approve($id);
        $row=$this->row('d05');
        $version=$row['version'];
        $link=Marketing::link($row['data'],'d05',$row['content']);
        self::assertStringContainsString('utm_source=linkedin',$link);
        $this->change('d05','measure',['stats'=>$stats])->assertSessionHasNoErrors();
        $saved=$this->board->read()['marketing']['results']['d05'];
        self::assertSame($version,$saved['version']);
        self::assertEquals($stats,$saved['values']);
        self::assertSame('approved',$this->row('d05')['status']);
        $this->get($this->url('d05'))->assertOk();
        $stats['margin']=-200;
        $this->change('d05','measure',['stats'=>$stats])->assertSessionHasNoErrors();
        $this->change('d05','save',['caption'=>'نسخه ویرایش شده']+$this->fields('d05'))->assertSessionHasNoErrors();
        $new=$this->row('d05');
        self::assertSame('waiting',$new['status']);
        self::assertNotSame($version,$new['version']);
        self::assertNotSame($link,Marketing::link($new['data'],'d05',$new['content']));
        $this->change('d05','measure',['stats'=>$stats])->assertSessionHasErrors('marketing');
        self::assertSame([],$this->board->read()['jobs']);
        Http::assertNothingSent();
    }

    public function test_duplicate_and_new_assignments_cannot_carry_owner_approval(): void
    {
        foreach (['brand','template','d05'] as $id) $this->approve($id);
        $this->change('d05','clone',['date'=>'2027-02-01'])->assertSessionHasNoErrors();
        $s=$this->board->read();
        $id=array_key_first($s['marketing']['extra']);
        self::assertSame('waiting',$this->row($id)['status']);
        $this->change($id,'assign')->assertSessionHasErrors('marketing');
        $this->board->transact(fn(&$s)=>Board::edit($s,['action'=>'start']));
        $this->change($id,'assign')->assertSessionHasNoErrors();
        $this->change($id,'assign')->assertSessionHasErrors('marketing');
        self::assertSame(['social','media'],array_column($this->board->read()['jobs'],'role'));
        self::assertSame('waiting',$this->row($id)['status']);
        $this->change($id,'rejected',['note'=>'بازنویسی شود'])->assertSessionHasNoErrors();
        $this->change($id,'approve',['checked'=>1])->assertSessionHasErrors('marketing');
        $this->get($this->url($id))->assertOk()->assertSee('بازنویسی شود');
        Http::assertNothingSent();
    }

    public function test_owner_feedback_remains_private_and_daily_creative_work_never_approves_a_post(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 12:00','Asia/Tehran'));
        $this->change('brand','changes',['tags'=>['voice'=>'arbitrary']])->assertSessionHasErrors('marketing');
        $this->change('brand','changes',['tags'=>['voice'=>'friendly','graphic'=>'quiet'],'note'=>'PRIVATE-NOTE'])
            ->assertSessionHasNoErrors();
        $this->change('brand','approve',['checked'=>'1'])->assertSessionHasErrors('marketing');
        $this->change('brand','save',['palette'=>'paper','tone'=>'simple'])->assertSessionHasNoErrors();
        $this->approve('brand');
        $this->approve('template');
        $this->change('d02','save',['title'=>'PRIVATE-TITLE','caption'=>'PRIVATE-CAPTION']+$this->fields('d02'))
            ->assertSessionHasNoErrors();
        $this->board->transact(function (&$s) {
            Board::edit($s,['action'=>'start']);
            $s['due']=array_fill_keys(array_keys(Roster::TEAM),now()->timestamp+3600);
            $s['due']['social']=$s['due']['media']=0;
        });
        $models=new class extends Models {
            public array $inputs=[];
            public function refresh(): array { return []; }
            public function ranking(string $role,array $scores=[]): array { return [['model'=>'offline-'.$role]]; }
            public function ask(string $model,string $system,string $input): array
            {
                $body=json_decode($input,true,flags:JSON_THROW_ON_ERROR);
                $this->inputs[]=$body;
                $text=isset($body['draft'])
                    ? '{"accuracy":4,"evidence":3,"safety":2,"clarity":1,"note":"پیشنهاد مناسب است"}'
                    : 'پیشنهاد نمایش نمونه برای بازبینی';
                return ['text'=>$text,'tokens'=>5,'cost_irt'=>2];
            }
        };
        $director=new Director($this->board,$models,new class extends Evidence {
            public function refresh(): array { return []; }
            public function collect(string $role): array { return ['state'=>'partial','observed_at'=>'now']; }
        });
        self::assertSame('accepted',$director->tick());
        self::assertSame('accepted',$director->tick());
        self::assertSame('idle',$director->tick());
        $s=$this->board->read();
        self::assertEqualsCanonicalizing(['social','media'],array_column($s['jobs'],'role'));
        self::assertSame(8,array_sum(array_column($s['jobs'],'cost_irt')));
        foreach ($s['jobs'] as $job) {
            self::assertTrue($job['periodic']);
            self::assertSame('d02',$job['marketing_item']);
        }
        self::assertCount(4,$models->inputs);
        foreach ($models->inputs as $body) {
            self::assertSame(Marketing::TAGS['voice']['friendly'],$body['creative']['owner_style']['voice']);
            self::assertSame(Marketing::TAGS['graphic']['quiet'],$body['creative']['owner_style']['graphic']);
            self::assertSame(Marketing::PALETTES['paper'][0],$body['creative']['owner_style']['palette']);
            self::assertSame('reel',$body['creative']['assignment']['format']);
        }
        self::assertStringNotContainsString('PRIVATE-',json_encode($models->inputs,JSON_THROW_ON_ERROR));
        self::assertStringContainsString('PRIVATE-NOTE',json_encode($s['marketing']['history'],JSON_THROW_ON_ERROR));
        self::assertSame('waiting',$this->row('d02')['status']);
        $this->change('brand','reset',['checked'=>'1'])->assertSessionHasNoErrors();
        self::assertArrayNotHasKey('voice',Marketing::style($this->board->read()));
        Http::assertNothingSent();
    }
}
