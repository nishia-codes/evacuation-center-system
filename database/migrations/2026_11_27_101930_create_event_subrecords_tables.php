<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('event_affected_areas')) {
            Schema::create('event_affected_areas', function (Blueprint $table) {
                $table->id();$table->foreignId('disaster_event_id')->constrained('disaster_events')->cascadeOnDelete();
                $table->string('area_name');$table->string('status', 100)->default('Affected');
                $table->string('location_label')->nullable();$table->timestamps();
            });
        }

        if (!Schema::hasTable('event_instructions')) {
            Schema::create('event_instructions', function (Blueprint $table) {
                $table->id();$table->foreignId('disaster_event_id')->constrained('disaster_events')->cascadeOnDelete();
                $table->string('title');$table->string('audience')->default('All Residents & Responders');
                $table->text('body');$table->timestamps();
            });
        }

        if (!Schema::hasTable('event_announcements')) {
            Schema::create('event_announcements', function (Blueprint $table) {$table->id();
                $table->foreignId('disaster_event_id')->constrained('disaster_events')->cascadeOnDelete();$table->string('title');
                $table->text('message');$table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event_announcements');
        Schema::dropIfExists('event_instructions');
        Schema::dropIfExists('event_affected_areas');
    }
};