<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add password_hash column if it doesn't exist
        if (!Schema::hasColumn('users', 'password_hash')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('password_hash')->after('email')->nullable();
            });
            
            // Copy data from password to password_hash if password_hash is empty
            // This would be done in a separate script or manually after the migration
        }
        
        // Check if we need to add nama_lengkap column if name doesn't exist in the way the model expects
        if (!Schema::hasColumn('users', 'nama_lengkap') && Schema::hasColumn('users', 'name')) {
            // Rename name to nama_lengkap
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('name', 'nama_lengkap');
            });
        } elseif (!Schema::hasColumn('users', 'nama_lengkap') && !Schema::hasColumn('users', 'name')) {
            // If neither exists, add nama_lengkap
            Schema::table('users', function (Blueprint $table) {
                $table->string('nama_lengkap')->after('email')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'password_hash')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('password_hash');
            });
        }
        
        if (Schema::hasColumn('users', 'nama_lengkap') && Schema::hasColumn('users', 'name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('nama_lengkap', 'name');
            });
        }
    }
};
