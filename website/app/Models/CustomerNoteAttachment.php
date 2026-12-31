<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CustomerNoteAttachment extends Model
{
    protected $fillable = ['uploaded_by', 'path', 'mime_type', 'size_bytes', 'sha256'];
    protected $hidden = ['path', 'sha256', 'uploaded_by'];

    public function note(): BelongsTo
    {
        return $this->belongsTo(CustomerNote::class, 'customer_note_id');
    }

    protected static function booted(): void
    {
        static::updating(static fn () => false);
        static::deleting(static fn () => false);
    }
}
