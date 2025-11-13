<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('proposal_keputusan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->onDelete('cascade');
            $table->decimal('final_score', 5, 2);
            $table->enum('rekomendasi', ['diterima', 'ditolak', 'revisi']);
            $table->foreignId('decided_by')->constrained('users')->onDelete('cascade');
            $table->timestamp('decided_at')->useCurrent();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['proposal_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('proposal_keputusan');
    }
};