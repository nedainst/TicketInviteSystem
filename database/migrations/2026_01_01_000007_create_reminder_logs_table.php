<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('invitation_id')->constrained('invitations')->cascadeOnDelete();
            $table->string('reminder_type', 10);
            $table->date('sent_date');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['event_id', 'invitation_id', 'reminder_type', 'sent_date'], 'unique_reminder_log');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
    }
};
