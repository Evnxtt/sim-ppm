<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('skema_hibah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->onDelete('cascade');
            $table->string('nama_skema', 200);
            $table->enum('jenis', ['penelitian', 'pengabdian']);
            $table->decimal('pagu_total', 16, 2)->default(0.00);
            $table->decimal('plafon_maks', 16, 2)->default(0.00);
            $table->tinyInteger('min_anggota')->default(1);
            $table->tinyInteger('max_anggota')->default(5);
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('skema_hibah');
    }
};