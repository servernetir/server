<?php

namespace Tests\Unit;

use App\Services\ArazOrg\Benchmarks;
use PHPUnit\Framework\TestCase;

final class ArazOrgBenchmarksTest extends TestCase
{
    private function fixture(): array
    {
        return [
            'meta'=>['source'=>'artificial-analysis', 'as_of'=>'2026-12-29T12:00:00.000Z'],
            'data'=>[[
                'source'=>'artificial-analysis', 'model_permaslug'=>'org/Example-v2',
                'intelligence_index'=>70, 'finance_and_accounting_index'=>90, 'legal_index'=>80,
                'engineering_index'=>30, 'cyber_index'=>20, 'multilingual_index'=>70,
                'system'=>'Do not keep this text',
            ]],
        ];
    }

    public function test_weights_respect_role_exact_version_and_measured_outcomes(): void
    {
        $at = strtotime('2026-12-29T12:01:00Z');
        $aa = Benchmarks::parse('artificial-analysis', $this->fixture(), $at);
        self::assertNotNull($aa);
        self::assertStringNotContainsString('Do not keep', json_encode($aa));
        $data = ['artificial-analysis'=>$aa];
        self::assertSame(8.2, Benchmarks::score('finance','org/example-v2',$data,[])['score']);
        self::assertSame(3.9, Benchmarks::score('infra','org/example-v2',$data,[])['score']);
        self::assertSame(7.1, Benchmarks::score('finance','org/example-v2',$data,['mean'=>6,'count'=>10])['score']);
        self::assertNull(Benchmarks::score('finance','org/example-v2:free',$data,[])['score']);
        self::assertNull(Benchmarks::score('finance','org/example-v1',$data,['mean'=>11,'count'=>20])['score']);
        self::assertNull(Benchmarks::score('finance','org/example-v2',[],[])['as_of']);
    }

    public function test_no_stale_future_wrong_source_or_ambiguous_snapshot(): void
    {
        $feed = 'artificial-analysis';
        $r = $this->fixture();
        $at = strtotime($r['meta']['as_of']);
        self::assertNull(Benchmarks::parse($feed, $r, $at + 8*86400));
        self::assertNull(Benchmarks::parse($feed, $r, $at - 600));
        self::assertNull(Benchmarks::parse('design-arena',$r,$at));
        $r['data'][] = $r['data'][0];
        self::assertNull(Benchmarks::parse($feed, $r, $at));
    }

    public function test_design_data_must_match_category_and_is_only_used_for_selected_roles(): void
    {
        $at = strtotime('2026-12-29T12:00:00Z');
        $r = $this->fixture();
        $data = ['artificial-analysis'=>Benchmarks::parse('artificial-analysis', $r, $at)];
        $r['meta']['source'] = 'design-arena';
        $r['data'] = [['source'=>'design-arena','model_permaslug'=>'org/example-v2','arena'=>'models','category'=>'uicomponent','win_rate'=>90]];
        $data['design-arena'] = Benchmarks::parse('design-arena',$r,$at);
        self::assertSame(8.0, Benchmarks::score('media','org/example-v2',$data,[])['score']);
        self::assertSame(8.2, Benchmarks::score('finance','org/example-v2',$data,[])['score']);
        $r['data'][0]['category'] = 'video';
        self::assertNull(Benchmarks::parse('design-arena',$r,$at));
    }

    public function test_catalogue_and_benchmark_duplicates_are_isolated_per_identity(): void
    {
        $rows=[['id'=>'org/stable','canonical_slug'=>'org/pinned-v2'],
            ['id'=>'org/mixed','canonical_slug'=>'org/pinned-v1'],
            ['id'=>'org/mixed','canonical_slug'=>'org/pinned-v3'],
            ['id'=>'org/redirect','canonical_slug'=>'outside/model']];
        self::assertSame(['org/stable'=>['id'=>'org/pinned-v2','json'=>false]],Benchmarks::catalog($rows));
        $r=$this->fixture();
        $r['data'][]=$r['data'][0];
        $r['data'][]=['model_permaslug'=>'org/pinned-v2']+$r['data'][0];
        $aa=Benchmarks::parse('artificial-analysis',$r,strtotime($r['meta']['as_of']));
        self::assertSame(['org/pinned-v2'],array_keys($aa['rows']));
    }

    public function test_support_uses_multiple_dimensions_and_respects_recent_local_failures(): void
    {
        $feed=['artificial-analysis'=>['time'=>time(),'rows'=>[
            'test/a'=>['strategy_and_ops'=>74,'intelligence'=>65],
            'test/b'=>['decision'=>76],
        ]]];
        self::assertNull(Benchmarks::score('support','test/b',$feed,[])['score']);
        self::assertSame(6.86,Benchmarks::score('support','test/a',$feed,[])['score']);
        foreach ([[0,0,false],[1,6.5,false],[2,7.25,true],[5,8.49,true],[2,8.5,false],[5,9,false]] as [$n,$v,$expected]) {
            $r=Benchmarks::score('support','test/a',$feed,['mean'=>$v,'count'=>$n]);
            self::assertSame($expected,$r['below_standard']);
            self::assertNotNull($r['as_of']);
        }
    }
}
