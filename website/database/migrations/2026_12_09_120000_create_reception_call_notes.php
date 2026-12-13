<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reception_call_notes', function (Blueprint $table) {
            $table->id();
            // The call aggregate can be rebuilt; notes belong to the stable provider
            // reference, not a disposable aggregate ID. Never expose this reference.
            $table->string('call_reference_id', 191)->unique();
            $table->foreignId('editor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('caller_name')->nullable();
            $table->text('summary');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reception_call_notes');
    }
};
