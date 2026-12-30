<?php

namespace App\Services\ArazOrg;

use App\Models\{AiModel, AiProvider};
use App\Services\Ai\{AiAvailability, AiCaller, AiModelRegistry, AiPayload, AiPriceQuote, AiPricing, AiUsageParser, OpenAiCatalog, OpenRouterCatalog};
use App\Services\AiProviders\AiProviderCallException;
use App\Services\Hermes\ArazReply;
use Brick\Math\BigDecimal;

/** Internal Araz path only. Never impersonate a customer, obtain a customer token, or debit a wallet. */
class Models
{
    private ?\Closure $receiptSink = null;
    private bool $avoidRouter=false;

    /** Only for a new invocation. Do not retry an uncertain call on a different route. */
    public function freshRanking(string $role,array $scores,bool $avoidRouter): array
    {
        $old=$this->avoidRouter;
        $this->avoidRouter=$avoidRouter;
        try { return $this->ranking($role,$scores); }
        finally { $this->avoidRouter=$old; }
    }


    private const ORIGINS = [
        'openrouter'=>OpenRouterCatalog::BASE_URL,
        'deepinfra'=>'https://api.deepinfra.com/v1/openai',
        'openai'=>AiProvider::DIRECT_OPENAI_URL,
    ];

    public function refresh(): array
    {
        return app(Benchmarks::class)->refresh();
    }

    /** Active gateway shortlist. The feed never selects a URL, provider or version by fuzzy matching. */
    public function ranking(string $role, array $scores = []): array
    {
        $snapshot = app(Benchmarks::class)->snapshot();
        $aliases = Benchmarks::aliases();
        $candidates = [];
        $standby = array_values(array_unique([
            ArazReply::MODELS[ArazReply::PRIMARY], ArazReply::MODELS[ArazReply::BACKUP], ...array_values(ArazReply::MODELS),
        ]));
        foreach (app(AiModelRegistry::class)->routeableModels('chat') as $m) {
            if (!$this->eligible($m)) continue;
            if ($this->avoidRouter && $m->provider->slug==='openrouter') continue;
            $slug = $m->slug;
            $id = $m->upstream_model;
            if ($m->provider->slug === 'openai') $id = 'openai/'.$id;
            if ($m->provider->slug === 'openrouter') $id=$aliases[$id]['id']??$id;
            $rank = Benchmarks::score($role, $id, $snapshot, $scores[$slug] ?? []);
            $fallback = $m->provider->slug==='deepinfra' ? array_search($m->upstream_model, $standby, true) : false;
            if ($rank['score'] === null && $fallback === false) continue;
            $weak = $rank['below_standard'] || ($rank['source']==='ServerNet' && $rank['score']<8.5);
            $candidates[] = [$m, $rank, $fallback === false ? PHP_INT_MAX : $fallback, $weak,
                $rank['as_of']!==null, $id];
        }
        usort($candidates, static fn($a, $b) =>
            ($a[3] <=> $b[3]) ?: ($b[4] <=> $a[4]) ?: (($b[1]['score'] ?? -1) <=> ($a[1]['score'] ?? -1))
            ?: $a[2] <=> $b[2] ?: $a[0]->provider_priority <=> $b[0]->provider_priority ?: $a[0]->id <=> $b[0]->id);
        $result = [];
        foreach ($candidates as [$m, $rank, , , , $version]) {
            if (!$this->quote($m)) continue;
            $result[] = ['model'=>$m->slug,'version'=>$version] + $rank;
            if (count($result) >= 8) break;
        }

        return $result;
    }

    private function eligible(AiModel $m): bool
    {
        $provider = $m->provider;
        // Internal usage is outside the customer ledger used to enforce provider spending limits.
        // Never send such traffic through a capped route or a trial endpoint.
        return $m->category === AiModel::CATEGORY_CHAT && $m->status === AiModel::STATUS_ACTIVE
            && $m->suspended_at === null && $provider && $provider->isLiveCapable() && !$provider->isPaused()
            && (int) $provider->daily_cost_cap_micro === 0 && isset(self::ORIGINS[$provider->slug])
            && !str_contains($m->upstream_model, ':') && $provider->apiBaseUrl() === self::ORIGINS[$provider->slug];
    }

    private function quote(AiModel $model): ?AiPriceQuote
    {
        $route = app(AiAvailability::class)->inspect($model);

        return $route['ready'] && $route['quote']?->currency === 'USD' ? $route['quote'] : null;
    }

    /** Scope a private observer to one synchronous call, leaving ask() and its return shape intact. */
    public function askWithReceipt(string $model, string $system, string $input, \Closure $record): array
    {
        if ($this->receiptSink !== null) throw new \LogicException('araz_nested_dispatch');
        $this->receiptSink = $record;
        try {
            return $this->ask($model, $system, $input);
        } finally {
            $this->receiptSink = null;
        }
    }

    /** Single dispatch. An ambiguous response is never retried, even on a different route. */
    public function ask(string $model, string $system, string $input): array
    {
        $m = app(AiModelRegistry::class)->model($model);
        if (!$m || $m->slug !== $model || !$this->eligible($m) || !($q = $this->quote($m))) {
            throw new \RuntimeException('araz_route_unavailable');
        }

        // Use the entire verified remaining context, with no additional team quota.
        $messages = [['role'=>'system','content'=>$system], ['role'=>'user','content'=>$input]];
        $payload = app(AiPayload::class);
        $options=['messages'=>$messages];
        if ($m->provider->slug==='openrouter' && (Benchmarks::aliases()[$m->upstream_model]['json']??false)
            && str_contains($system,'JSON') && (isset(json_decode($input,true)['draft']) || isset(json_decode($input,true)['available']))) {
            $options['response_format']=['type'=>'json_object'];
        }
        $probe = $payload->prepare($options+['max_tokens'=>1], $m);
        $tier = $m->provider->slug === 'openai' ? OpenAiCatalog::CONTEXT_LIMIT : ($m->capabilities['pricing_context_limit'] ?? null);
        $window = min((int) ($m->context_tokens ?: PHP_INT_MAX), (int) ($tier ?: PHP_INT_MAX));
        $structured = $m->provider->slug==='deepinfra' && $m->upstream_model==='Qwen/Qwen4-35B-A3B';
        $limit = min($probe->outputCap, $window - $probe->maxInput - ($structured ? 32 : 0));
        if ($limit < 1) throw new \RuntimeException('araz_context_full');
        $body = $payload->prepare($options+['max_tokens'=>$limit], $m)->body();
        if ($structured) {
            $body['temperature']=0.1;
            $body['chat_template_kwargs']=['enable_thinking'=>false];
        }
        if ($m->provider->slug === 'openrouter') {
            $body['_servernet_max_price'] = [
                'prompt'=>(string) BigDecimal::of($q->rIn)->dividedBy(1_000_000, 6),
                'completion'=>(string) BigDecimal::of($q->rOut)->dividedBy(1_000_000, 6),
            ];
        }

        try {
            $result = AiCaller::driverFor($m->provider)->chat($m, $body, min(90, AiCaller::httpTimeout($limit)));
        } catch (AiProviderCallException $e) {
            if ($m->provider->slug==='openrouter' && $e->status===402 && $e->errorCode==='upstream_http'
                && preg_match('/credits?|afford/i',$e->detail??'')) {
                throw new \RuntimeException('araz_router_credit');
            }
            throw new \RuntimeException($e->sent ? 'araz_gateway_unconfirmed' : 'araz_gateway_not_sent');
        } catch (\Throwable) {
            throw new \RuntimeException('araz_gateway_unconfirmed');
        }
        // A provider lookup key cannot establish a charge. Keep the opaque value intact
        // or discard it entirely, before any validation or usage parsing can fail.
        $requestId = $result->requestId;
        if ($this->receiptSink !== null && is_string($requestId)
            && preg_match('/\A(?!sk[-_]|nvapi-|sn_|bearer)[a-z0-9][a-z0-9_-]{5,127}\z/iD', $requestId) === 1) {
            ($this->receiptSink)($m->provider->slug, $requestId);
        }
        $choice = $result->body['choices'][0] ?? [];
        $text = $choice['message']['content'] ?? null;
        if ($result->status !== 200 || ($choice['finish_reason'] ?? null) !== 'stop'
            || !is_string($text) || trim($text) === '' || !empty($choice['message']['tool_calls'])) {
            throw new \RuntimeException('araz_gateway_incomplete');
        }
        $usage = AiUsageParser::parse($result->body, $result->raw);
        $tokens = $cost = null;
        if ($usage !== null) {
            $tokens = $usage['prompt'] + $usage['completion'];
            $cost = app(AiPricing::class)->charge($q, $usage['prompt'], $usage['cached'],
                $usage['completion'], 0, $usage['estimated_cost'])['cost_irt'];
        }

        return ['text'=>trim($text), 'tokens'=>$tokens, 'cost_irt'=>$cost];
    }
}
