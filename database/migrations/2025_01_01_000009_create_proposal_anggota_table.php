<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('proposal_anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('peran', ['anggota_dosen', 'mahasiswa', 'mitra']);
            $table->decimal('kontribusi_persen', 5, 2)->nullable();
            $table->boolean('pbl_tefa_flag')->default(false);
            $table->timestamps();

            $table->unique(['proposal_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('proposal_anggota');
    }
};