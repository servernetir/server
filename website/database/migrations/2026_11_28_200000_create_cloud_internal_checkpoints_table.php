<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cloud_internal_checkpoints', function (Blueprint $table): void {
            // Do not permit a new operation ID to replace an uncertain claim.
            $table->unsignedBigInteger('service_id')->primary();
            $table->unsignedBigInteger('owner_id');
            $table->char('operation', 32)->unique();
            $table->string('provider_ref', 20);
            $table->string('ipv4', 15);
            $table->unsignedTinyInteger('disk_gb');
            $table->unsignedInteger('max_monthly_micro');
            $table->string('state', 24);
            $table->string('image_id', 20)->nullable();
            $table->string('action_id', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Losing the only retry-prevention record could duplicate an image.
        if (Schema::hasTable('cloud_internal_checkpoints') && \Illuminate\Support\Facades\DB::table('cloud_internal_checkpoints')->exists()) {
            throw new \RuntimeException('checkpoint_claims_prevent_migration_rollback');
        }

        Schema::dropIfExists('cloud_internal_checkpoints');
    }
};
