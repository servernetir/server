<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('browser_push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            // A host-only, encrypted browser cookie identifies a device. Never
            // store the cookie, the push endpoint or encryption keys in plaintext.
            $table->char('device_hash', 64)->unique();
            $table->char('endpoint_hash', 64)->unique();
            $table->text('subscription');
            $table->unsignedInteger('session_version')->default(0);
            $table->string('locale', 5);
            $table->timestamp('consented_at');
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->index(['customer_id', 'expires_at']);
        });

        Schema::create('browser_push_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('browser_push_subscriptions')->cascadeOnDelete();
            // Only ticket_reply is wired in phase one. No private text, URL,
            // endpoint or serialized provider exception is copied into the outbox.
            $table->string('event', 32);
            $table->unsignedBigInteger('event_id');
            $table->string('status', 16)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('result', 32)->nullable();
            $table->timestamps();
            $table->unique(['subscription_id', 'event', 'event_id'], 'browser_push_event_device_unique');
            $table->index(['status', 'next_attempt_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('browser_push_deliveries');
        Schema::dropIfExists('browser_push_subscriptions');
    }
};
