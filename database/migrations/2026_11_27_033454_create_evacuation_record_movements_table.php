
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('evacuation_record_movements')) {
            Schema::create('evacuation_record_movements', function (Blueprint $table) {
                $table->id();

                $table->foreignId('evacuation_record_id')
                    ->constrained('evacuation_records')
                    ->cascadeOnDelete();

                $table->foreignId('performed_by')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->foreignId('from_center_id')
                    ->nullable()
                    ->constrained('evacuation_centers')
                    ->restrictOnDelete();

                $table->foreignId('to_center_id')
                    ->nullable()
                    ->constrained('evacuation_centers')
                    ->restrictOnDelete();

                $table->string('movement_type', 50);
                $table->string('previous_status', 40)->nullable();
                $table->string('new_status', 40)->nullable();
                $table->dateTime('movement_at');
                $table->text('remarks')->nullable();

                $table->timestamps();

                $table->index(
                    ['evacuation_record_id', 'movement_at'],
                    'erm_record_movement_idx'
                );
            });

            return;
        }

        // The table already exists; only add the index if missing.
        $indexExists = DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', 'evacuation_record_movements')
            ->where('index_name', 'erm_record_movement_idx')
            ->exists();

        if (!$indexExists) {
            Schema::table('evacuation_record_movements', function (Blueprint $table) {
                $table->index(
                    ['evacuation_record_id', 'movement_at'],
                    'erm_record_movement_idx'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('evacuation_record_movements');
    }
};
