<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('dokumen', function (Blueprint $table) {
            $table->id();
            $table->enum('owner_type', ['proposal', 'laporan_monev', 'kontrak', 'spj', 'luaran', 'lainnya']);
            $table->integer('owner_id');
            $table->string('kategori', 50);
            $table->string('original_name', 255);
            $table->string('storage_uri', 255);
            $table->string('mime', 100)->nullable();
            $table->bigInteger('size')->nullable();
            $table->string('hash', 128)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();

            $table->index(['owner_type', 'owner_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('dokumen');
    }
};