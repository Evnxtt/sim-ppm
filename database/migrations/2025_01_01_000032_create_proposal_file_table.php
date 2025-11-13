<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('proposal_file', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->enum('jenis', ['surat_pernyataan', 'biodata', 'surat_mitra', 'dokumen_lain'])->default('dokumen_lain');
            $table->string('file_url', 255)->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('proposal_file');
    }
};