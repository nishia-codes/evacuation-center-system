<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('households', function (Blueprint $table) {
            $table->id();

            $table->string('household_code')->unique();

            $table->foreignId('barangay_id')
                ->constrained('barangays')
                ->restrictOnDelete();

            $table->foreignId('registered_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('household_head_name');
            $table->string('purok', 100);
            $table->string('contact_number', 30)->nullable();
            $table->text('complete_address');
            $table->text('notes')->nullable();

            $table->enum('status', [
                'pending',
                'approved',
                'returned',
                'archived',
            ])->default('pending')->index();

            $table->timestamp('submitted_at')->nullable();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('return_remarks')->nullable();

            $table->foreignId('archived_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('archived_at')->nullable();
            $table->text('archive_reason')->nullable();

            $table->timestamps();

            $table->index(['barangay_id', 'status']);
            $table->index(['registered_by', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('households');
    }
};