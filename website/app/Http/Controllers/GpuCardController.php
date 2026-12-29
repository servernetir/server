<?php

namespace App\Http\Controllers;

use App\Services\Cloud\SaladClient;
use Illuminate\View\View;

/** One page per popular hourly card. Price, size and apps are the order page's own rows. */
class GpuCardController extends Controller
{
    /** Model sizes in billions of parameters; weights = parameters x bytes per parameter. */
    private const MODEL_SIZES = [7, 14, 32, 70];

    public function show(string $card): View
    {
        $specs = (array) config('gpu_cards');
        abort_unless(isset($specs[$card]), 404);

        // The order page already filters what is really sellable; never query prices separately.
        // Its list is cheapest first, so the first match is the lowest current rate.
        $rows = collect(app(GpuController::class)->show()->getData()['cards'] ?? [])->where('gpu_count', 1);
        $offers = array_map(fn (array $spec) => $rows->firstWhere('gpu', $spec['model']), $specs);
        $offer = $offers[$card];
        $vram = $specs[$card]['vram'];

        $fit = fn (float $gb): array => ['gb' => $gb, 'state' => $gb > $vram ? 'no' : ($gb > $vram * 0.85 ? 'tight' : 'fits')];

        return view('pages.gpu-card', [
            'card' => $card,
            'spec' => $specs[$card],
            'specs' => $specs,
            'offer' => $offer,
            'offers' => $offers,
            'apps' => array_values(array_filter(array_map(
                fn (string $key) => SaladClient::APPS[$key]['label'] ?? null, $offer['apps'] ?? []))),
            'models' => array_map(fn (int $size) => ['size' => $size, 'bit4' => $fit($size * 0.5), 'bit16' => $fit($size * 2)], self::MODEL_SIZES),
        ]);
    }
}
