<?php

namespace Tests\Unit;

use App\Models\{AiProvider, AiUsage, Setting};
use App\Services\AiProviders\AiProviderCallException;
use App\Services\ArazOrg\Models;
use App\Services\Hermes\ArazReply;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\AiGatewayFixture;
use Tests\TestCase;

final class ArazOrgModelsTest extends TestCase
{
    use RefreshDatabase, AiGatewayFixture;

    public function test_unknown_calls_need_two_distinct_recent_router_actors_and_never_lose_their_hold(): void
    {
        $director=\App\Services\ArazOrg\Director::class;
        $now=now()->timestamp;
        $failed=fn($r,$m,$age)=>['state'=>'unknown','role'=>$r,'inflight'=>['model'=>$m,'actor'=>$r,'at'=>$now-$age]];
        $s=['jobs'=>[$failed('media','or-example',5),$failed('media','or-second',20),$failed('support','di-example',5),
            $failed('social','or-other',3601)]];
        self::assertFalse($director::degraded($s));
        $s['jobs'][]=$failed('social','or-other',55);
        self::assertTrue($director::degraded($s));
        self::assertTrue(\App\Services\ArazOrg\Desk::held($s,'media'));
        $this->travel(61)->minutes();
        self::assertFalse($director::degraded($s));
        self::assertTrue($director::degraded(['jobs'=>[],'router_credit_until'=>now()->timestamp+3600]));
        $this->travelBack();
    }

    public function test_benchmark_refresh_maps_exact_slugs_and_preserves_last_valid_snapshot(): void
    {
        Http::preventStrayRequests();
        $this->sellableCatalog(['daily_cost_cap_micro'=>null], ['slug'=>'score-test','upstream_model'=>'Example/Rating-v1']);
        AiProvider::create(['slug'=>'openrouter','name'=>'OpenRouter','enabled'=>true,'driver'=>'OpenAI-Compatible',
            'billing_currency_code'=>'USD','commercial_enabled'=>true,'resale_allowed'=>true,
            'agreement_status'=>'owner_assumed','live_calls_enabled'=>true,'fx_fee_bp'=>550]);
        Setting::putSecret('ai_provider_openrouter_key','fake-test-only');
        $packet = [
            'meta'=>['source'=>'artificial-analysis', 'as_of'=>gmdate('c')],
            'data'=>[['source'=>'artificial-analysis','model_permaslug'=>'example/rating-v1',
                'intelligence_index'=>74,'multilingual_index'=>74]],
        ];
        Http::fake(['https://openrouter.ai/api/v1/models'=>Http::response(['data'=>[
            ['id'=>'example/rating','canonical_slug'=>'example/rating-v1','supported_parameters'=>['response_format']],
        ]]),'https://openrouter.ai/api/v1/benchmarks*'=>Http::sequence()
            ->push($packet)->push([],503)->push([],503)->push([],503)]);
        $gateway = new Models;
        self::assertSame('updated',$gateway->refresh()['artificial-analysis']);
        self::assertSame('unavailable',$gateway->refresh()['artificial-analysis']);
        $ranking = array_column($gateway->ranking('support'), null, 'model');
        self::assertSame(7.4,$ranking['score-test']['score']);
        self::assertSame('Artificial Analysis · OpenRouter',$ranking['score-test']['source']);
        $alternative=$this->model->replicate();
        $alternative->slug='second-test';
        $alternative->upstream_model='Example/Rating-v2';
        $alternative->save();
        $book=app(\App\Services\Ai\PriceBook::class);
        $book->supersede($alternative, \App\Models\AiModelUnitPrice::UNIT_INPUT, 230_000, currencyCode: 'USD');
        $book->supersede($alternative, \App\Models\AiModelUnitPrice::UNIT_CACHED_INPUT, 115_000, currencyCode: 'USD');
        $book->supersede($alternative, \App\Models\AiModelUnitPrice::UNIT_OUTPUT, 400_000, currencyCode: 'USD');
        $fresh=new Models;
        $votes=['score-test'=>['count'=>2,'mean'=>7.25],'second-test'=>['count'=>2,'mean'=>9.0]];
        self::assertSame('second-test',$fresh->ranking('support',$votes)[0]['model']);
        $votes['score-test']['mean']=8.5;
        self::assertSame('score-test',$fresh->ranking('support',$votes)[0]['model']);
        Http::assertSentCount(6);
        self::assertTrue(\App\Services\ArazOrg\Benchmarks::aliases()['example/rating']['json']);
    }

    public function test_non_customer_route_preserves_gateway_limits_and_measures_landed_cost(): void
    {
        Http::preventStrayRequests();
        $this->sellableCatalog(['daily_cost_cap_micro'=>null], ['slug'=>'org-test','upstream_model'=>ArazReply::MODELS[ArazReply::PRIMARY]]);
        $this->fakeUsage();
        $router = new Models;
        self::assertContains('org-test', array_column($router->ranking('support'),'model'));
        $before = AiUsage::count();
        $r = $router->ask('org-test','فقط تحلیل کن','آزمون');
        self::assertSame(['text'=>'سلام!','tokens'=>12900,'cost_irt'=>238], $r);
        self::assertSame($before, AiUsage::count());
        Http::assertSentCount(1);
        Http::assertSent(fn($request) => $request['max_tokens'] === 4096 && !isset($request['tools']));
        $this->provider->update(['daily_cost_cap_micro'=>500]);
        self::assertNotContains('org-test', array_column($router->ranking('support'),'model'));
        $this->provider->update(['daily_cost_cap_micro'=>null]);
        Setting::put('ai_sales_open','0');
        self::assertSame([], $router->ranking('support'));
    }

    public function test_ambiguous_response_never_replays_or_falls_through_to_another_model(): void
    {
        Http::preventStrayRequests();
        $this->sellableCatalog(['daily_cost_cap_micro'=>null],['slug'=>'org-missing']);
        Http::fake(['*/chat/completions'=>Http::response(['choices'=>[]])]);
        try {
            (new Models)->ask('org-missing','review','test');
            self::fail('An incomplete response must be held.');
        } catch (\RuntimeException $e) {
            self::assertSame('araz_gateway_incomplete', $e->getMessage());
        }
        Http::assertSentCount(1);
    }

    public function test_receipt_observer_discards_unsafe_ids_and_cannot_leak_to_the_next_call(): void
    {
        Http::preventStrayRequests();
        $this->sellableCatalog(['daily_cost_cap_micro'=>null],['slug'=>'org-observer']);
        $sequence=Http::sequence();
        $invalid=[null,'',str_repeat('x',129),'req/one','Bearer-ABC','sk-private','x@example.org',"req-other\n"];
        foreach ([...$invalid,'request-Private_42','request-Unobserved_43'] as $candidate) {
            $sequence->push(['id'=>$candidate,'choices'=>[]]);
        }
        Http::fake(['*/chat/completions'=>$sequence]);
        $models=new Models;
        $seen=[];
        $save=static function ($provider,$id) use (&$seen) { $seen[]=[$provider,$id]; };
        for ($i=0;$i<count($invalid)+2;$i++) {
            try {
                if ($i===count($invalid)+1) $models->ask('org-observer','review','test');
                else $models->askWithReceipt('org-observer','review','test',$save);
                self::fail('An incomplete response must be held.');
            } catch (\RuntimeException $e) {
                self::assertSame('araz_gateway_incomplete',$e->getMessage());
            }
        }
        self::assertSame([['deepinfra','request-Private_42']],$seen);
        Http::assertSentCount(count($invalid)+2);
    }

    public function test_driver_distinguishes_unsent_calls_without_exposing_provider_details(): void
    {
        Http::preventStrayRequests();
        $this->sellableCatalog(['daily_cost_cap_micro'=>null],['slug'=>'org-unsent']);
        $calls=0;
        Http::fake(function () use (&$calls) {
            throw new AiProviderCallException('probe','PRIVATE_DETAIL',sent: ++$calls===2);
        });
        $models=new Models;
        foreach (['araz_gateway_not_sent','araz_gateway_unconfirmed'] as $reason) {
            try {
                $models->ask('org-unsent','review','test');
                self::fail('A failed driver call must never succeed.');
            } catch (\RuntimeException $e) {
                self::assertSame($reason,$e->getMessage());
                self::assertNull($e->getPrevious());
            }
        }
        self::assertSame(2,$calls);
    }
}
