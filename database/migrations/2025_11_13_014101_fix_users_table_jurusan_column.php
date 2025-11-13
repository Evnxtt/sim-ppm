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
        // Check if 'jurusan_id' column exists and rename it to 'homebase_jurusan_id'
        if (Schema::hasColumn('users', 'jurusan_id') && !Schema::hasColumn('users', 'homebase_jurusan_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('jurusan_id', 'homebase_jurusan_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'homebase_jurusan_id') && !Schema::hasColumn('users', 'jurusan_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('homebase_jurusan_id', 'jurusan_id');
            });
        }
    }
};
