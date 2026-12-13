<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('household_registration_reviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('household_id')
                ->constrained('households')
                ->cascadeOnDelete();

            $table->foreignId('reviewed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->enum('action', [
                'approved',
                'returned',
            ]);

            $table->text('remarks')->nullable();

            $table->timestamps();

            $table->index(['household_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('household_registration_reviews');
    }
};