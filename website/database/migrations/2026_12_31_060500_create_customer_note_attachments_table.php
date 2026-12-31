<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_note_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_note_id')->constrained('customer_notes')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('path', 160)->unique();
            $table->string('mime_type', 40);
            $table->unsignedInteger('size_bytes');
            $table->char('sha256', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('customer_note_attachments')->exists()) {
            throw new \RuntimeException('Keep the archived notes and files during application rollback.');
        }
        Schema::drop('customer_note_attachments');
    }
};
