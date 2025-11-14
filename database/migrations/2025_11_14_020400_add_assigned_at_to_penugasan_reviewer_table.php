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
        Schema::table('penugasan_reviewer', function (Blueprint $table) {
            // Add assigned_at column if it doesn't exist
            if (!Schema::hasColumn('penugasan_reviewer', 'assigned_at')) {
                $table->timestamp('assigned_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penugasan_reviewer', function (Blueprint $table) {
            $table->dropColumn('assigned_at');
        });
    }
};
