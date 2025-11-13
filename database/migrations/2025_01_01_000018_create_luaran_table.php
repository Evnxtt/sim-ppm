<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('luaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->enum('jenis', [
                'artikel_jurnal', 'prosiding', 'hki', 'paten', 'produk', 'prototipe', 
                'buku', 'modul', 'hak_cipta', 'model', 'teknologi_tepat_guna', 'lainnya'
            ]);
            $table->string('judul', 255);
            $table->integer('tahun')->nullable();
            $table->string('url', 255)->nullable();
            $table->string('no_dokumen', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('status_verifikasi', ['draft', 'diajukan', 'valid', 'invalid'])->default('draft');
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('luaran');
    }
};