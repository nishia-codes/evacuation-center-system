<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evacuation_record_members', function (Blueprint $table) {
            $table->id();

            $table->foreignId('evacuation_record_id')
                ->constrained('evacuation_records')
                ->cascadeOnDelete();

            $table->foreignId('household_member_id')
                ->constrained('household_members')
                ->restrictOnDelete();

            // Snapshot of household member information
            $table->string('member_name');
            $table->string('relationship')->nullable();

            $table->string('vulnerability')
                ->default('None');

            $table->text('health_concern')->nullable();

            $table->boolean('is_household_head')
                ->default(false);

            // Checked by the BHW during actual evacuation
            $table->boolean('is_present')
                ->default(false);

            // Optional details for an absent member
            $table->string('absence_reason')->nullable();

            // Individual arrival time, when known
            $table->dateTime('arrived_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['evacuation_record_id', 'household_member_id'],
                'evac_record_member_unique'
            );

            $table->index(['evacuation_record_id', 'is_present']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evacuation_record_members');
    }
};