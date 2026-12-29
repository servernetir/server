<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iran_edge_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            $table->string('sku', 16);
            $table->json('input');
            // Persist both the payment claim and target reservation. An unconfirmed write
            // keeps the target reserved until an operator verifies upstream state.
            $table->string('request_id', 32)->unique();
            $table->string('target_key', 64)->nullable()->unique();
            $table->string('resource_id', 255)->nullable();
            $table->unique(['sku', 'resource_id']);
            $table->string('state', 24)->index();
            $table->unsignedBigInteger('unit_irt');
            $table->unsignedSmallInteger('tax_pct');
            $table->unsignedBigInteger('payment_entry_id')->nullable()->unique();
            $table->unsignedBigInteger('refund_entry_id')->nullable()->unique();
            $table->unsignedBigInteger('invoice_id')->nullable()->unique();
            $table->unsignedBigInteger('used_bytes')->default(0);
            $table->unsignedBigInteger('objects_count')->default(0);
            $table->unsignedBigInteger('egress_bytes')->default(0);
            $table->unsignedBigInteger('egress_bytes_limit')->default(0);
            $table->dateTime('paid_until')->nullable()->index();
            $table->dateTime('checked_at')->nullable()->index();
            $table->dateTime('alerted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('iran_edge_orders') && DB::table('iran_edge_orders')->exists()) {
            throw new RuntimeException('Retain the service and billing journal for reconciliation.');
        }
        Schema::dropIfExists('iran_edge_orders');
    }
};
