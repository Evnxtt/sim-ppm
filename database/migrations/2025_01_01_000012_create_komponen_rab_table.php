<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('komponen_rab', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20);
            $table->string('nama', 200);
            $table->enum('kategori', ['honor', 'peralatan', 'bahan', 'perjalanan', 'jasa', 'lainnya'])->default('lainnya');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('komponen_rab');
    }
};