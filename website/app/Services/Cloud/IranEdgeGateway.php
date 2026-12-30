<?php

declare(strict_types=1);

namespace App\Services\Cloud;

use App\Models\Customer;
use App\Models\IranEdgeOrder;
use RuntimeException;

class IranEdgeGateway
{
    public function __construct(private IranObjectsApi $storage) {}

    public function ready(string $sku): bool
    {
        return $sku === 'objects' && $this->storage->ready();
    }

    public function preflight(Customer $owner, string $sku, array $input, ?IranEdgeOrder $renew): void
    {
        if (!$this->ready($sku)) {
            throw new RuntimeException('Unavailable service.');
        }
        $this->storage->preflight($renew !== null);
    }

    public function create(IranEdgeOrder $order): ?string
    {
        if ($order->state !== 'creating' || !$order->payment_entry_id || $order->refund_entry_id
            || $order->resource_id !== null || !$this->ready($order->sku)) {
            throw new RuntimeException('Unconfirmed paid claim.');
        }
        return $this->storage->create($order);
    }

    public function receipt(IranEdgeOrder $order): ?string
    {
        return $order->sku === 'objects' ? $this->storage->receipt($order) : null;
    }

    public function expire(IranEdgeOrder $order): bool
    {
        // Access to private files is blocked by paid_until. Retention and
        // removal remain a reviewed decision, including residual upstream cost.
        return false;
    }
}
