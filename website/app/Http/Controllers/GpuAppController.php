<?php

namespace App\Http\Controllers;

use App\Models\CloudPlan;
use App\Services\Cloud\SaladClient;
use Illuminate\View\View;

/** One page per ready GPU app. Cards, prices and compatibility are the order page's own rows. */
class GpuAppController extends Controller
{
    public const APPS = [
        'ollama' => ['name' => 'Ollama', 'key' => 'gpu-ollama'],
        'comfyui' => ['name' => 'ComfyUI', 'key' => 'gpu-comfyui'],
        'jupyter' => ['name' => 'Jupyter', 'key' => 'gpu-jupyter'],
    ];

    /** Memory sizes compared on the page, in GB. */
    private const MEMORY = [8, 12, 16, 24, 32, 48];

    /** Language model sizes, in billions of parameters. */
    private const MODEL_SIZES = [8, 14, 32, 70];

    public function show(string $app): View
    {
        abort_unless(isset(self::APPS[$app]), 404);
        $spec = self::APPS[$app];

        // Cheapest first, so the first single card of each memory size is its lowest current rate.
        $rows = [];
        foreach (app(GpuController::class)->show()->getData()['cards'] ?? [] as $card) {
            if ($card['gpu_count'] !== 1 || ! in_array($spec['key'], $card['apps'], true)
                || ! preg_match('/^([^,]+) \((\d+) GB\)$/', $card['gpu'], $m)
                || ! in_array($gb = (int) $m[2], self::MEMORY, true) || isset($rows[$gb])) {
                continue;
            }
            $rows[$gb] = $card + ['name' => $m[1], 'vram' => $gb, 'model' => $this->largestModel($gb)];
        }
        ksort($rows);

        return view('pages.gpu-app', [
            'app' => $app,
            'name' => $spec['name'],
            'rows' => array_values($rows),
            'model' => SaladClient::OLLAMA_PRELOAD_MODEL,
            'minHours' => CloudPlan::HOURLY_START_MIN_HOURS,
        ]);
    }

    /** Largest listed size whose 4-bit weights (half a byte each) leave 15% of the memory free. */
    private function largestModel(int $gb): int
    {
        return max(array_filter(self::MODEL_SIZES, fn (int $size): bool => $size * 0.5 <= $gb * 0.85));
    }
}
