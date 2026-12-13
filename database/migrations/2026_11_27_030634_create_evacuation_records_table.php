<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evacuation_records', function (Blueprint $table) {
            $table->id();

            // Multi-barangay ownership
            $table->foreignId('barangay_id')
                ->constrained('barangays')
                ->restrictOnDelete();

            // Existing household registration
            $table->foreignId('household_id')
                ->constrained('households')
                ->restrictOnDelete();

            // Existing disaster event
            $table->foreignId('disaster_event_id')
                ->constrained('disaster_events')
                ->restrictOnDelete();

            // Existing evacuation center
            $table->foreignId('evacuation_center_id')
                ->constrained('evacuation_centers')
                ->restrictOnDelete();

            // Original recorder
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Last person who modified the record
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Household head attendance
            $table->boolean('household_head_present')
                ->default(false);

            // Actual evacuation date and time
            $table->dateTime('evacuated_at');

            // Evacuated, For Monitoring, Transferred, Returned Home
            $table->string('status', 40)
                ->default('Evacuated');

            // Person coordinating or representing the household
            $table->string('representative_name')->nullable();

            $table->string('representative_relationship')
                ->nullable();

            // Emergency contact during evacuation
            $table->string('emergency_contact', 30)->nullable();

            // Additional evacuation information
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['barangay_id', 'status'],
                'evac_records_barangay_status_idx'
            );

            $table->index(
                ['barangay_id', 'disaster_event_id'],
                'evac_records_barangay_event_idx'
            );

            $table->index(
                ['household_id', 'disaster_event_id'],
                'evac_records_household_event_idx'
            );

            $table->index('recorded_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evacuation_records');
    }
};