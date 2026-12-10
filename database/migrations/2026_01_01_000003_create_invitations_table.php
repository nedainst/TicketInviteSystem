<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('invitation_code', 100)->unique();
            $table->string('guest_name');
            $table->string('guest_email')->nullable();
            $table->string('guest_phone', 50)->nullable();
            $table->string('guest_organization')->nullable();
            $table->string('ticket_tier', 50)->default('Reguler');
            $table->string('rsvp_status', 30)->default('pending');
            $table->text('rsvp_notes')->nullable();
            $table->timestamp('email_sent_at')->nullable();
            $table->timestamps();

            $table->index('event_id');
            $table->index('rsvp_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
