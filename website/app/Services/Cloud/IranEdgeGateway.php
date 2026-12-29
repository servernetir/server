<?php

declare(strict_types=1);

namespace App\Services\Cloud;

use App\Models\Customer;
use App\Models\IranEdgeOrder;
use RuntimeException;

class IranEdgeGateway
{
    public function __construct(private IranObjectsApi $storage, private IranCdnApi $cdn) {}

    public function ready(string $sku): bool
    {
        return match ($sku) {
            'objects' => $this->storage->ready(),
            'cdn' => $this->cdn->ready() && (config('iran_edge.cdn_dynamic') !== true || app(IranEdgeAlias::class)->configured()),
            default => false,
        };
    }

    public function preflight(Customer $owner, string $sku, array $input, ?IranEdgeOrder $renew): void
    {
        if (!$this->ready($sku)) {
            throw new RuntimeException('Unavailable service.');
        }
        if ($sku === 'objects') {
            $this->storage->preflight($renew !== null);
            return;
        }
        if (config('iran_edge.cdn_dynamic') === true) {
            app(IranEdgeAlias::class)->verifyZone();
        }
        $this->cdn->preflight($owner, $input, $renew);
    }

    public function create(IranEdgeOrder $order): ?string
    {
        if ($order->state !== 'creating' || !$order->payment_entry_id || $order->refund_entry_id
            || $order->resource_id !== null || !$this->ready($order->sku)) {
            throw new RuntimeException('Unconfirmed paid claim.');
        }
        return $order->sku === 'objects' ? $this->storage->create($order) : $this->cdn->create($order);
    }

    public function receipt(IranEdgeOrder $order): ?string
    {
        return match ($order->sku) {
            'objects' => $this->storage->receipt($order),
            'cdn' => $this->cdn->receipt($order),
            default => null,
        };
    }

    public function expire(IranEdgeOrder $order): bool
    {
        // Access to private files is blocked by paid_until. Retention and
        // removal remain a reviewed decision, including residual upstream cost.
        if ($order->sku === 'cdn' && $order->state === 'expiring') {
            return $this->cdn->expire($order);
        }
        return false;
    }
}
