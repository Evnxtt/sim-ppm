<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('luaran_proposal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->enum('kanal', ['jurnal', 'prosiding', 'paten', 'hak_cipta', 'buku', 'produk', 'ttg']);
            $table->string('judul', 300);
            $table->string('level_mutu', 50)->nullable();
            $table->string('link_bukti', 255)->nullable();
            $table->date('tanggal')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('luaran_proposal');
    }
};