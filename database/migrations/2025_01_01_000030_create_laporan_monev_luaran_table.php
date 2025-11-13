<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('laporan_monev_luaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_monev_id')->constrained('laporan_monev')->onDelete('cascade');
            $table->foreignId('luaran_proposal_id')->constrained('luaran_proposal')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['laporan_monev_id', 'luaran_proposal_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('laporan_monev_luaran');
    }
};