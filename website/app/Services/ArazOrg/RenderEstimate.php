<?php

namespace App\Services\ArazOrg;

use App\Models\CloudPlan;
use App\Services\Cloud\SaladClient;

/** A private estimate for one ComfyUI candidate. No account or service identifiers in its result. */
final class RenderEstimate
{
    /** No use of arbitrary text or model choices for provider selection. */
    public static function sample(array $limits): array
    {
        $at = now()->timestamp;
        $missing = ['at'=>$at, 'status'=>'unavailable'];
        try {
            if (!self::valid($limits) || SaladClient::salesPaused('gpu-comfyui')) return $missing;
            $client = app(SaladClient::class);
            if (!$client->isConfigured()) return $missing;
            $image = $client->apps()['gpu-comfyui']['ref'] ?? '';
            if ($image === '') return $missing;
            $rows = CloudPlan::query()->where('provider', 'salad')
                ->where('is_active', true)->where('admin_disabled', false)->where('in_stock', true)
                ->where('gpu_count', 1)->where('cost_hour_eur_micro', '>', 0)
                ->orderBy('cost_hour_eur_micro')->orderBy('id')->limit(64)->get();
            foreach ($rows as $plan) {
                if (!preg_match('/\b(4090|3090|A5000)\b/i', (string)$plan->gpu_model, $m)
                    || !SaladClient::imageSupportsGpu($image, (string)$plan->gpu_model)
                    || blank($plan->provider_ref)) continue;
                // At most one quote and one availability check. Do not iterate over provider calls.
                $quote = $client->purchaseQuote((string)$plan->provider_ref);
                if (($quote['ok'] ?? false) !== true) return $missing;
                $capacity = $client->capacityFor($plan, true);
                return self::evaluate($limits, strtoupper($m[1]), $quote, $capacity, $at);
            }
        } catch (\Throwable) {
            // Do not leak provider or driver errors into reports.
        }
        return $missing;
    }

    private static function valid(array $limits): bool
    {
        $ceiling = $limits['maximum_total_irt'] ?? null;
        return in_array($limits['maximum_minutes'] ?? null, [30,60,90,120,180], true)
            && is_int($ceiling) && $ceiling >= 1 && $ceiling <= 999999999;
    }

    public static function evaluate(array $limits, string $model, array $quote, array $capacity, int $at): array
    {
        $missing = ['at'=>$at, 'status'=>'unavailable'];
        $rate = $quote['cost_hourly_irt'] ?? null;
        $count = $capacity['count'] ?? null;
        if (!self::valid($limits) || !in_array($model, ['3090','4090','A5000'], true)
            || ($quote['ok'] ?? null) !== true || !is_int($rate) || $rate < 1 || $rate > 999999999
            || ($capacity['ok'] ?? null) !== true || !is_int($count) || $count < 0
            || ($capacity['available'] ?? null) !== ($count > 0)) return $missing;
        if (!$count) return ['at'=>$at, 'status'=>'no_capacity', 'model'=>$model];

        // Proportional internal cost only. A positive remainder is not a spending authorization.
        $base = intdiv($rate * $limits['maximum_minutes'] + 59, 60);
        return ['at'=>$at, 'status'=>$base > $limits['maximum_total_irt'] ? 'over' : 'partial',
            'model'=>$model, 'hourly_irt'=>$rate, 'base_irt'=>$base];
    }
}
