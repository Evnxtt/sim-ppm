<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('penilaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_id')->constrained('penugasan_reviewer')->onDelete('cascade');
            $table->decimal('total_skor', 5, 2);
            $table->enum('rekomendasi', ['diterima', 'ditolak', 'revisi']);
            $table->text('catatan')->nullable();
            $table->timestamp('dinilai_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('penilaian');
    }
};