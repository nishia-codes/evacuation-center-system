<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('household_registration_reviews') && Schema::hasColumn('household_registration_reviews', 'action')) {
            DB::statement("ALTER TABLE `household_registration_reviews` MODIFY `action` VARCHAR(50) NOT NULL");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('household_registration_reviews') && Schema::hasColumn('household_registration_reviews', 'action')) {
            DB::statement("ALTER TABLE `household_registration_reviews` MODIFY `action` VARCHAR(50) NOT NULL");
        }
    }
};