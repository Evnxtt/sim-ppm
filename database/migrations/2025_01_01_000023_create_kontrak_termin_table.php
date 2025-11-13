<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('kontrak_termin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kontrak_id')->constrained('kontrak')->onDelete('cascade');
            $table->integer('termin_no');
            $table->decimal('persentase', 5, 2);
            $table->decimal('nilai', 18, 2)->default(0.00);
            $table->date('target_tanggal')->nullable();
            $table->enum('status', ['rencana', 'siap_cair', 'dicairkan'])->default('rencana');
            $table->timestamp('dicairkan_pada')->nullable();
            $table->foreignId('dicairkan_oleh')->nullable()->constrained('users')->onDelete('set null');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['kontrak_id', 'termin_no']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('kontrak_termin');
    }
};