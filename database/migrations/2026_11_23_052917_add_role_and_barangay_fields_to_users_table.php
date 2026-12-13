
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->enum('role', [
                'superadmin',
                'admin',
                'user'
            ])->default('user');

            $table->enum('status', [
                'pending',
                'approved',
                'rejected',
                'active'
            ])->default('pending');

            $table->string('contact_number')->nullable();

            $table->string('position')->nullable();

            $table->foreignId('barangay_id')
                  ->nullable()
                  ->constrained('barangays')
                  ->nullOnDelete();

            $table->foreignId('created_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->string('appointment_letter_path')->nullable();

            $table->string('government_id_path')->nullable();

            $table->string('barangay_authorization_path')->nullable();

            $table->text('rejection_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->dropForeign(['barangay_id']);
            $table->dropForeign(['created_by']);

            $table->dropColumn([
                'role',
                'status',
                'contact_number',
                'position',
                'barangay_id',
                'created_by',
                'appointment_letter_path',
                'government_id_path',
                'barangay_authorization_path',
                'rejection_reason'
            ]);
        });
    }
};
