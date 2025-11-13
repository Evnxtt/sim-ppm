<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('proposal_mitra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->foreignId('mitra_id')->constrained('mitra')->onDelete('cascade');
            $table->string('bentuk_kerjasama', 200)->nullable();
            $table->string('surat_pernyataan_doc', 255)->nullable();
            $table->timestamps();

            $table->unique(['proposal_id', 'mitra_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('proposal_mitra');
    }
};