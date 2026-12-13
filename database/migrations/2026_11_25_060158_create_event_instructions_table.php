
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_instructions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('disaster_event_id')
                ->constrained('disaster_events')
                ->cascadeOnDelete();

            $table->string('title');
            $table->string('priority')->default('Normal');
            $table->text('details');

            $table->timestamps();

            $table->index(['disaster_event_id', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_instructions');
    }
};
