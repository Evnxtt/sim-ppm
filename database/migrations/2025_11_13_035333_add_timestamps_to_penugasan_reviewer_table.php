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
        // Add timestamps columns if they don't exist
        if (Schema::hasTable('penugasan_reviewer')) {
            $columns = Schema::getColumnListing('penugasan_reviewer');
            
            if (!in_array('created_at', $columns)) {
                Schema::table('penugasan_reviewer', function (Blueprint $table) {
                    $table->timestamp('created_at')->nullable();
                });
            }
            
            if (!in_array('updated_at', $columns)) {
                Schema::table('penugasan_reviewer', function (Blueprint $table) {
                    $table->timestamp('updated_at')->nullable();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('penugasan_reviewer')) {
            Schema::table('penugasan_reviewer', function (Blueprint $table) {
                $table->dropColumn(['created_at', 'updated_at']);
            });
        }
    }
};