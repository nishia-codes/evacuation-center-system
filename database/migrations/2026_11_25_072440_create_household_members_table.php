<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('household_members', function (Blueprint $table) {
            $table->id();

            $table->foreignId('household_id')
                ->constrained('households')
                ->cascadeOnDelete();

            $table->string('name');
            $table->date('birthdate')->nullable();

            $table->enum('sex', [
                'Male',
                'Female',
                'Other',
            ]);

            $table->string('relationship', 100);

            $table->string('contact_number', 30)->nullable();

            $table->string('vulnerability', 100)
                ->default('None');

            $table->text('health_concern')->nullable();

            $table->boolean('is_household_head')->default(false);

            $table->timestamps();

            $table->index(['household_id', 'is_household_head']);
            $table->index('vulnerability');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('household_members');
    }
};