<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('invitation_id')->nullable()->constrained('invitations')->cascadeOnDelete();
            $table->foreignId('registration_id')->nullable()->constrained('registrations')->cascadeOnDelete();
            $table->string('source', 30)->default('invitation');
            $table->string('scanned_code', 100);
            $table->string('guest_name');
            $table->foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scan_time')->useCurrent();
            $table->timestamps();

            $table->unique(['event_id', 'scanned_code'], 'unique_event_scanned_code');
            $table->index('scan_time');
            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
