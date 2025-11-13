<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('monev_logbook', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->date('tanggal');
            $table->string('aktivitas', 255);
            $table->decimal('progres_persen', 5, 2)->default(0.00);
            $table->text('kendala')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['proposal_id', 'tanggal']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('monev_logbook');
    }
};