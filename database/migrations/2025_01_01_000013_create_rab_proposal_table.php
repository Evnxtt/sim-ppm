<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('rab_proposal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->foreignId('komponen_rab_id')->constrained('komponen_rab')->onDelete('cascade');
            $table->string('uraian', 255);
            $table->decimal('qty', 10, 2)->default(1.00);
            $table->decimal('harga_satuan', 16, 2)->default(0.00);
            $table->decimal('subtotal', 16, 2);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('rab_proposal');
    }
};