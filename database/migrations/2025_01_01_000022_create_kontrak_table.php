<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('kontrak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->string('nomor', 100);
            $table->date('tanggal');
            $table->decimal('nilai_disetujui', 16, 2);
            $table->string('dokumen_kontrak', 255)->nullable();
            $table->timestamps();

            $table->unique(['proposal_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('kontrak');
    }
};