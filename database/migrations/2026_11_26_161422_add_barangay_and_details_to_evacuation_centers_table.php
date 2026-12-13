<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evacuation_centers', function (Blueprint $table) {
            $table->foreignId('barangay_id')
                ->after('id')
                ->constrained('barangays')
                ->restrictOnDelete();

            $table->string('center_name', 150);
            $table->string('contact_person', 150)->nullable();
            $table->string('purok', 100);
            $table->string('contact_number', 30)->nullable();
            $table->string('facility_type', 50);
            $table->unsignedInteger('capacity');
            $table->string('status', 30)->default('Available');
            $table->text('notes')->nullable();

            $table->index(['barangay_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('evacuation_centers', function (Blueprint $table) {
            $table->dropForeign(['barangay_id']);
            $table->dropIndex(['barangay_id', 'status']);

            $table->dropColumn([
                'barangay_id',
                'center_name',
                'contact_person',
                'purok',
                'contact_number',
                'facility_type',
                'capacity',
                'status',
                'notes',
            ]);
        });
    }
};