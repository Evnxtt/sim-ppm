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
            // Check if the index exists and drop it if it's the incorrect one
            try {
                Schema::table('proposal_status_log', function (Blueprint $table) {
                    $table->dropIndex(['proposal_id', 'noted_at']); // Drop incorrect index if it exists
                });
            } catch (\Exception $e) {
                // Index didn't exist, that's fine
            }
            
            // Add the correct index
            Schema::table('proposal_status_log', function (Blueprint $table) {
                $table->index(['proposal_id', 'created_at'], 'proposal_status_log_proposal_created_at_index');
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
                $table->dropIndex('proposal_status_log_proposal_created_at_index');
            });
        }
    }
};
