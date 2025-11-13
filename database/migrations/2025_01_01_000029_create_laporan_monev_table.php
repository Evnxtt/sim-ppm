<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('laporan_monev', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->enum('periode', ['kemajuan', 'akhir']);
            $table->tinyInteger('persentase')->default(0);
            $table->date('tanggal_lapor');
            $table->enum('status', ['draft', 'submitted', 'dinilai', 'revisi', 'disetujui'])->default('draft');
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('laporan_monev');
    }
};