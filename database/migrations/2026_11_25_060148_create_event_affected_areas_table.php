
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_affected_areas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('disaster_event_id')
                ->constrained('disaster_events')
                ->cascadeOnDelete();

            $table->string('area_name');
            $table->string('status')->default('Affected');
            $table->string('location')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['disaster_event_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_affected_areas');
    }
};
