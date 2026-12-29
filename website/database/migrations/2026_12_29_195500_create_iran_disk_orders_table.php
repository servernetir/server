<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iran_disk_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            $table->unsignedBigInteger('service_id')->index();
            $table->unsignedBigInteger('instance_id')->index();
            $table->string('server_ref', 128);
            $table->string('resource_id', 80)->nullable();
            $table->string('request_id', 32)->unique();
            $table->string('kind', 12);
            $table->unsignedInteger('size_gb');
            $table->unsignedInteger('unit_irt');
            $table->unsignedSmallInteger('tax_pct');
            $table->unsignedBigInteger('payment_entry_id')->nullable()->unique();
            $table->unsignedBigInteger('refund_entry_id')->nullable()->unique();
            $table->unsignedBigInteger('invoice_id')->nullable()->unique();
            $table->string('state', 24)->index();
            $table->dateTime('paid_until')->nullable()->index();
            $table->dateTime('checked_at')->nullable()->index();
            $table->dateTime('alerted_at')->nullable();
            $table->timestamps();
            // The invoice and recovery journal must survive removal of the parent VM.
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('iran_disk_orders')->exists()) {
            throw new RuntimeException('Preserve the storage order journal for reconciliation.');
        }
        Schema::dropIfExists('iran_disk_orders');
    }
};
