<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('skema_rab_rule', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skema_hibah_id')->constrained('skema_hibah')->onDelete('cascade');
            $table->decimal('cap_total', 18, 2)->nullable();
            $table->decimal('cap_honor', 18, 2)->nullable();
            $table->decimal('cap_bahan', 18, 2)->nullable();
            $table->decimal('cap_perjalanan', 18, 2)->nullable();
            $table->decimal('cap_jasa', 18, 2)->nullable();
            $table->decimal('pct_honor_max', 5, 2)->nullable();
            $table->decimal('pct_perjalanan_max', 5, 2)->nullable();
            $table->timestamps();
            
            $table->unique(['skema_hibah_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('skema_rab_rule');
    }
};