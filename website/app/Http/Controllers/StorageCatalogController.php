<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ObjectStorage\HetznerObjectCosts;
use App\Services\Provisioning\HetznerStorageCosts;
use App\Support\InternationalMarket;
use Illuminate\View\View;

class StorageCatalogController extends Controller
{
    public function show(string $kind): View
    {
        abort_unless(in_array($kind, ['storage-box', 'object-storage', 'block-storage'], true), 404);
        $costs = match ($kind) {
            'storage-box' => app(HetznerStorageCosts::class),
            'object-storage' => app(HetznerObjectCosts::class),
            default => app(\App\Services\Provisioning\HetznerVolumeCosts::class),
        };
        $rows = Product::query()->with('server')->where('group', $kind)->orderBy('sort')->get()
            ->map(function (Product $product) use ($costs) {
                $meta = $costs->metadataForPlan((string) $product->plan);
                if (! $meta) return null;
                $quote = $product->storageQuote();
                $ready = $product->is_active && $product->storageConfigurationError() === null
                    && $product->availableCountries() !== [] && ($quote['irt'] ?? 0) > 0;
                return compact('product', 'meta', 'quote', 'ready');
            })->filter()->values();
        $locations = $rows->pluck('meta.location')->filter()->unique()->sort()->values();
        $selected = (string) request('location', $locations->first() ?? '');
        if (! $locations->contains($selected)) $selected = (string) ($locations->first() ?? '');
        $page = InternationalMarket::productKey('cloud', $kind);
        $alternates = InternationalMarket::sharedPageLocales($page) !== []
            ? ['altUrls' => InternationalMarket::sharedPageAlternateUrls($page)] : [];

        return view('pages.storage-catalog', $alternates + [
            'kind' => $kind, 'rows' => $rows->where('meta.location', $selected)->values(),
            'locations' => $locations, 'selected' => $selected,
        ]);
    }
}
