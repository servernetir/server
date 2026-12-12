<?php
namespace App\Models;
final class VerifyChallenge extends \Illuminate\Database\Eloquent\Model
{
    protected $guarded=['id'];
    protected $casts=['quote'=>'array','expires_at'=>'datetime'];
    protected $hidden=['destination_hash','idempotency_hash','provider_id'];
}
