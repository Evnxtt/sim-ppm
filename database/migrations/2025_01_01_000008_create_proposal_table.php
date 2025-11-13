<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('proposal', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->foreignId('skema_hibah_id')->constrained('skema_hibah')->onDelete('cascade');
            $table->foreignId('dosen_ketua_id')->constrained('users')->onDelete('cascade');
            $table->string('judul', 300);
            $table->text('ringkasan');
            $table->string('bidang', 150)->nullable();
            $table->string('kata_kunci', 255)->nullable();
            $table->date('tgl_usul');
            $table->enum('status', [
                'draft', 'submitted', 'lolos_adm', 'dinilai', 'revisi', 'ditolak', 
                'diterima', 'dikontrak', 'berjalan', 'monev', 'selesai', 'arsip'
            ])->default('draft');
            $table->decimal('total_usulan', 16, 2)->default(0.00);
            $table->boolean('mitra_required')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('proposal');
    }
};