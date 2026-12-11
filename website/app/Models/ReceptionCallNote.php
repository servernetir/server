<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ReceptionCallNote extends Model
{
    protected $fillable = ['call_reference_id', 'editor_user_id', 'caller_name', 'summary', 'version'];

    protected $hidden = ['call_reference_id', 'editor_user_id'];

    protected function casts(): array
    {
        return [
            'caller_name' => 'encrypted',
            'summary' => 'encrypted',
            'version' => 'integer',
        ];
    }
}
