
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_announcements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('disaster_event_id')
                ->constrained('disaster_events')
                ->cascadeOnDelete();

            $table->string('title');
            $table->string('priority')->default('Normal');

            // Examples: All Puroks, Purok 1, BHW Pokay
            $table->string('target_scope')->default('All Puroks');

            $table->text('details');

            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            $table->index(['disaster_event_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_announcements');
    }
};
