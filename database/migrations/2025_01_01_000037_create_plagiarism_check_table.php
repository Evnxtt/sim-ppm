<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('plagiarism_check', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->enum('source', ['proposal', 'laporan_kemajuan', 'laporan_akhir'])->default('proposal');
            $table->string('file_url', 255)->nullable();
            $table->decimal('similarity', 5, 2)->nullable();
            $table->string('report_url', 255)->nullable();
            $table->enum('status', ['queued', 'done', 'failed'])->default('queued');
            $table->timestamp('checked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('plagiarism_check');
    }
};