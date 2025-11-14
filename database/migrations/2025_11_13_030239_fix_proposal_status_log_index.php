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
        // Add the index if it doesn't exist
        if (Schema::hasTable('proposal_status_log')) {
            // Add the correct index
            Schema::table('proposal_status_log', function (Blueprint $table) {
                if (!Schema::hasIndex('proposal_status_log', 'ix_psl_prop_time')) {
                    $table->index(['proposal_id', 'noted_at'], 'ix_psl_prop_time');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('proposal_status_log')) {
            Schema::table('proposal_status_log', function (Blueprint $table) {
                $table->dropIndex('ix_psl_prop_time');
            });
        }
    }
};
