<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('verify_challenges', function(Blueprint $t){
            $t->id();
            $t->unsignedBigInteger('customer_id');
            $t->char('public_id',32)->unique();
            $t->char('idempotency_hash',64);
            $t->char('destination_hash',64);
            $t->string('channel',12);
            $t->string('state',16);
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->unsignedBigInteger('amount');
            $t->json('quote');
            $t->string('provider_id')->nullable();
            $t->timestamp('expires_at');
            $t->timestamps();
            $t->unique(['customer_id','idempotency_hash']);
            $t->index(['customer_id','state','expires_at']);
            $t->index(['customer_id','created_at']);
            $t->index(['destination_hash','created_at']);
        });
    }
    public function down(): void {
        if (\Illuminate\Support\Facades\DB::table('verify_challenges')->exists()) throw new LogicException('retain_verify_history');
        Schema::drop('verify_challenges');
    }
};
