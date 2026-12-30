<?php

namespace Tests\Unit;

use App\Models\{Setting, User};
use App\Services\ArazOrg\{Board, Marketing};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{File, Http};
use Tests\TestCase;

final class ArazOrgDesignTest extends TestCase
{
    use RefreshDatabase;

    private Board $board;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->board=new Board(sys_get_temp_dir().'/araz-design-'.bin2hex(random_bytes(8)));
        app()->instance(Board::class,$this->board);
        $user=User::factory()->create(['role'=>'admin']);
        Setting::put('mcp_admin_owner_user_id',(string)$user->id);
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        if (isset($this->board)) File::deleteDirectory($this->board->dir);
        parent::tearDown();
    }

    private function decision(string $item,string $op,array $fields=[])
    {
        $s=$this->board->read();
        $row=Marketing::inspect($s)[$item];
        return $this->post(route('admin.araz-org.action'),$fields+[
            'action'=>'marketing','item'=>$item,'op'=>$op,'version'=>Marketing::stamp($s,$item,$row),
        ]);
    }

    public function test_private_revision_preview_does_not_change_owner_decisions_or_expose_notes(): void
    {
        foreach (['brand','template'] as $item) {
            $this->decision($item,'changes',['note'=>'PRIVATE-DESIGN-NOTE'])->assertSessionHasNoErrors();
        }
        $before=$this->board->read();
        foreach (['brand'=>'carbon','template'=>'glass'] as $item=>$option) {
            $preview=$this->get(route('admin.araz-org',['marketing'=>1,'item'=>$item]))->assertOk()
                ->assertSee('value="'.$option.'" selected',false)
                ->assertSee('ذخیرهٔ پیشنهاد تازه برای بازبینی')
                ->assertDontSee('value="approve"',false);
            foreach (Marketing::FRAMES as $mode=>[$label,$size]) {
                $preview->assertSee('data-frame="'.$mode.'"',false)->assertSee($size);
            }
        }
        self::assertSame($before,$this->board->read());
        $rows=Marketing::inspect($before);
        self::assertSame('changes',$rows['template']['status']);
        self::assertSame('ocean',$rows['brand']['data']['palette']);
        self::assertSame('demo',$rows['template']['data']['layout']);
        self::assertSame([],Marketing::style($before));
        self::assertStringNotContainsString('PRIVATE-DESIGN-NOTE',json_encode(Marketing::guidance($before,[]),JSON_THROW_ON_ERROR));
        Http::assertNothingSent();
    }

    public function test_each_glass_format_requires_review_and_brand_changes_invalidate_them_together(): void
    {
        $this->decision('brand','save',['palette'=>'carbon','tone'=>'precise'])->assertSessionHasNoErrors();
        $this->decision('brand','approve',['checked'=>'1'])->assertSessionHasNoErrors();
        $this->decision('template','save',['layout'=>'glass'])->assertSessionHasNoErrors();
        $this->get(route('admin.araz-org',['marketing'=>1,'item'=>'template']))->assertOk()
            ->assertSee('name="frames[]"',false);
        $all=array_keys(Marketing::FRAMES);
        foreach ($all as $frame) {
            $others=array_values(array_diff($all,[$frame]));
            $this->decision('template','approve',['checked'=>'1','frames'=>$others])->assertSessionHasErrors('marketing');
        }
        $this->decision('template','approve',['checked'=>'1','frames'=>['story','story','square','wide']])->assertSessionHasErrors();
        $this->decision('template','approve',['checked'=>'1','frames'=>$all])->assertSessionHasNoErrors();
        $s=$this->board->read();
        self::assertSame($all,collect($s['marketing']['history'])->last()['frames']);
        $rows=Marketing::inspect($s);
        self::assertSame('approved',$rows['template']['status']);
        self::assertSame('waiting',$rows['d02']['status']);
        self::assertSame('waiting',$rows['s02']['status']);
        self::assertSame(Marketing::LAYOUTS['glass'],Marketing::style($s)['layout']);
        self::assertSame([],$s['jobs']);
        $this->decision('brand','withdrawn')->assertSessionHasNoErrors();
        $revoked=$this->board->read();
        self::assertSame('stale',Marketing::inspect($revoked)['template']['status']);
        self::assertArrayNotHasKey('layout',Marketing::style($revoked));
        Http::assertNothingSent();
    }
}
