<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('barangays')) {
            Schema::table('barangays', function (Blueprint $table) {
                if (!Schema::hasColumn('barangays', 'max_puroks')) {
                    $table->unsignedTinyInteger('max_puroks')->default(3)->after('address');
                }
                if (!Schema::hasColumn('barangays', 'purok_names')) {
                    $table->json('purok_names')->nullable()->after('max_puroks');
                }
            });
        }

        if (Schema::hasTable('households')) {
            Schema::table('households', function (Blueprint $table) {
                if (!Schema::hasColumn('households', 'resubmitted_at')) {
                    $table->timestamp('resubmitted_at')->nullable()->after('reviewed_at');
                }
                if (!Schema::hasColumn('households', 'updated_by')) {
                    $table->foreignId('updated_by')->nullable()->after('registered_by')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('household_members')) {
            Schema::table('household_members', function (Blueprint $table) {
                if (!Schema::hasColumn('household_members', 'emergency_contact_name')) {
                    $table->string('emergency_contact_name')->nullable()->after('contact_number');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('household_members') && Schema::hasColumn('household_members', 'emergency_contact_name')) {
            Schema::table('household_members', function (Blueprint $table) {$table->dropColumn('emergency_contact_name');
            });
        }

        if (Schema::hasTable('households')) {
            Schema::table('households', function (Blueprint $table) {
                if (Schema::hasColumn('households', 'updated_by')) {
                    $table->dropConstrainedForeignId('updated_by');
                }
                if (Schema::hasColumn('households', 'resubmitted_at')) {
                    $table->dropColumn('resubmitted_at');
                }
            });
        }

        if (Schema::hasTable('barangays')) {
            Schema::table('barangays', function (Blueprint $table) {
                if (Schema::hasColumn('barangays', 'purok_names')) {
                    $table->dropColumn('purok_names');
                }
                if (Schema::hasColumn('barangays', 'max_puroks')) {
                    $table->dropColumn('max_puroks');
                }
            });
        }
    }
};