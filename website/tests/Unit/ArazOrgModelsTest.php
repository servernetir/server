<?php

namespace Tests\Unit;

use App\Models\{AiProvider, AiUsage, Setting};
use App\Services\ArazOrg\Models;
use App\Services\Hermes\ArazReply;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\AiGatewayFixture;
use Tests\TestCase;

final class ArazOrgModelsTest extends TestCase
{
    use RefreshDatabase, AiGatewayFixture;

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
}
