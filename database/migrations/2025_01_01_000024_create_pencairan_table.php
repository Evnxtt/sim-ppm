<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('pencairan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->tinyInteger('termin_ke');
            $table->decimal('nilai_disetujui', 16, 2);
            $table->date('tgl_cair')->nullable();
            $table->string('bukti_transfer', 255)->nullable();
            $table->enum('status', ['draft', 'diajukan', 'disetujui', 'dicairkan', 'ditolak'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->unique(['proposal_id', 'termin_ke']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('pencairan');
    }
};