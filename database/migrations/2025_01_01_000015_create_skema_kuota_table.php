<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('skema_kuota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skema_id')->constrained('skema_hibah')->onDelete('cascade');
            $table->foreignId('prodi_id')->constrained('prodi')->onDelete('cascade');
            $table->integer('kuota')->default(0);
            $table->decimal('max_plafon_per_proposal', 16, 2)->default(0.00);
            $table->timestamps();

            $table->unique(['skema_id', 'prodi_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('skema_kuota');
    }
};