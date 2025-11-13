<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('proposal_status_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->enum('status', [
                'draft', 'submitted', 'lolos_adm', 'dinilai', 'revisi', 'ditolak', 
                'diterima', 'dikontrak', 'berjalan', 'monev', 'selesai', 'arsip'
            ]);
            $table->foreignId('noted_by')->constrained('users')->onDelete('cascade');
            $table->text('reason')->nullable();
            $table->timestamps();
            
            $table->index(['proposal_id', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('proposal_status_log');
    }
};