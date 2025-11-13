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
        $this->addTimestampsToTable('mitra');
        $this->addTimestampsToTable('proposal_status_log');
        $this->addTimestampsToTable('proposal_keputusan');
        $this->addTimestampsToTable('kontrak');
        $this->addTimestampsToTable('kontrak_termin');
        $this->addTimestampsToTable('pencairan');
        $this->addTimestampsToTable('spj');
        $this->addTimestampsToTable('spj_item');
        $this->addTimestampsToTable('monev_logbook');
        $this->addTimestampsToTable('monev_laporan');
        $this->addTimestampsToTable('laporan_monev');
        $this->addTimestampsToTable('laporan_monev_luaran');
        $this->addTimestampsToTable('reviewer_kepakaran');
        $this->addTimestampsToTable('proposal_file');
        $this->addTimestampsToTable('dokumen');
        $this->addTimestampsToTable('notifikasi');
        $this->addTimestampsToTable('notification_template');
        $this->addTimestampsToTable('user_pref_notify');
        $this->addTimestampsToTable('plagiarism_check');
        $this->addTimestampsToTable('audit_log');
        $this->addTimestampsToTable('user_role');
        $this->addTimestampsToTable('role_permission');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Note: This is a comprehensive migration, reversing it would be complex and risky,
        // so it's better to handle reversals on a case-by-case basis if needed
    }
    
    private function addTimestampsToTable(string $tableName): void
    {
        if (Schema::hasTable($tableName)) {
            $columns = Schema::getColumnListing($tableName);
            
            if (!in_array('created_at', $columns)) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->timestamp('created_at')->nullable();
                });
            }
            
            if (!in_array('updated_at', $columns)) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->timestamp('updated_at')->nullable();
                });
            }
        }
    }
};