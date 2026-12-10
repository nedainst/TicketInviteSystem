<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('event_name');
            $table->string('slug')->unique();
            $table->string('category', 100)->default('Seminar');
            $table->string('organizer')->nullable();
            $table->date('event_date');
            $table->time('event_time');
            $table->time('event_end_time')->nullable();
            $table->string('event_location');
            $table->text('event_description')->nullable();
            $table->unsignedInteger('quota')->default(0);
            $table->string('status', 30)->default('active');
            $table->boolean('registration_open')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('event_date');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
