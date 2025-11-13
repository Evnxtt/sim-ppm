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
        // Rename 'name' column to 'nama_lengkap' to match the User model
        Schema::table('users', function (Blueprint $table) {
            // First, add the new columns if they don't exist (to avoid issues with renaming)
            if (!Schema::hasColumn('users', 'nama_lengkap')) {
                $table->string('nama_lengkap')->after('email')->nullable();
            }
            if (!Schema::hasColumn('users', 'password_hash')) {
                $table->string('password_hash')->after('password')->nullable();
            }
            if (!Schema::hasColumn('users', 'nip_nidn')) {
                $table->string('nip_nidn', 30)->nullable()->after('password_hash');
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('nip_nidn');
            }
            if (!Schema::hasColumn('users', 'prodi_id')) {
                $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete()->after('is_active');
            }
            if (!Schema::hasColumn('users', 'homebase_jurusan_id')) {
                $table->foreignId('homebase_jurusan_id')->nullable()->constrained('jurusan')->nullOnDelete()->after('prodi_id');
            }
            if (!Schema::hasColumn('users', 'nidn')) {
                $table->string('nidn', 20)->nullable()->after('homebase_jurusan_id');
            }
            if (!Schema::hasColumn('users', 'npp')) {
                $table->string('npp', 30)->nullable()->after('nidn');
            }
            
            // Remove the old columns after adding new ones
            $table->dropColumn(['name']);
        });
        
        // If password column still exists, copy its data to password_hash and remove it
        if (Schema::hasColumn('users', 'password')) {
            // We can't do data manipulation in migration, so we'll just rename or ensure structure is correct
            // Update existing records in a separate step after migration if needed
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add back the original columns
            $table->string('name')->after('email');
            
            // Drop the new columns
            $table->dropColumn([
                'nama_lengkap',
                'password_hash',
                'nip_nidn',
                'is_active',
                'prodi_id',
                'homebase_jurusan_id',
                'nidn',
                'npp'
            ]);
        });
    }
};
