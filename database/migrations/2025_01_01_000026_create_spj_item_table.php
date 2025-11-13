<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('spj_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spj_id')->constrained('spj')->onDelete('cascade');
            $table->foreignId('rab_proposal_id')->nullable()->constrained('rab_proposal')->onDelete('set null');
            $table->string('uraian', 255);
            $table->decimal('qty', 10, 2);
            $table->decimal('harga_satuan', 16, 2);
            $table->decimal('total', 16, 2);
            $table->string('bukti_uri', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('spj_item');
    }
};