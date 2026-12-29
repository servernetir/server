<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IranDiskOrder extends Model
{
    public const PENDING = ['creating', 'attaching'];

    protected $guarded = ['id'];
    protected $hidden = ['request_id', 'server_ref', 'resource_id', 'payment_entry_id', 'refund_entry_id'];
    protected $casts = [
        'paid_until' => 'datetime', 'checked_at' => 'datetime', 'alerted_at' => 'datetime',
        'unit_irt' => 'integer', 'size_gb' => 'integer', 'tax_pct' => 'integer',
    ];

    public function resourceName(): string
    {
        return 'sn-'.substr($this->request_id, 0, 24);
    }

    public function title(): string
    {
        return ($this->kind === 'ssd' ? 'دیسک مستقل SSD' : 'اسنپ‌شات سرور').' '.$this->size_gb.' گیگابایت';
    }

    public function total(): int
    {
        return intdiv($this->size_gb * $this->unit_irt * (100 + $this->tax_pct) + 50, 100);
    }
}
