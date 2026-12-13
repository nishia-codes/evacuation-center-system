
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disaster_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('barangay_id')
                ->constrained('barangays')
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('event_name');
            $table->string('event_type');
            $table->string('severity');

            // Active, Monitoring, Resolved, Closed, Scheduled
            $table->string('status')->default('Active');

            $table->text('description')->nullable();

            // Can be a past, present, or future date.
            $table->dateTime('event_date');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['barangay_id', 'status']);
            $table->index(['barangay_id', 'event_date']);
            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disaster_events');
    }
};
