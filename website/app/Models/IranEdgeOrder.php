<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IranEdgeOrder extends Model
{
    public const PENDING = ['queued', 'creating'];
    public const REVIEW = ['refunded_review', 'expired_review'];

    protected $guarded = ['id'];
    protected $hidden = [
        'request_id', 'target_key', 'resource_id', 'input', 'payment_entry_id', 'refund_entry_id',
    ];
    protected $casts = [
        'input' => 'array', 'unit_irt' => 'integer', 'tax_pct' => 'integer',
        'paid_until' => 'datetime', 'checked_at' => 'datetime', 'alerted_at' => 'datetime',
        'customer_id' => 'integer', 'used_bytes' => 'integer', 'objects_count' => 'integer',
        'egress_bytes' => 'integer', 'egress_bytes_limit' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function title(): string
    {
        return match ($this->sku) {
            'objects' => 'فضای ذخیره‌سازی ابری سرورنت',
            'cdn' => 'شبکهٔ توزیع محتوای سرورنت',
            default => throw new \RuntimeException('Unknown service.'),
        };
    }

    public function total(): int
    {
        return intdiv($this->unit_irt * (100 + $this->tax_pct) + 50, 100);
    }

    public function usable(): bool
    {
        return $this->state === 'active' && filled($this->resource_id) && $this->invoice_id
            && $this->payment_entry_id && ! $this->refund_entry_id && $this->paid_until?->isFuture();
    }
}
