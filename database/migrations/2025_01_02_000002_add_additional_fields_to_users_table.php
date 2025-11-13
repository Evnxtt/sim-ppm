<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip_nidn', 30)->nullable(); // Add without specifying position since 'password' column might not exist
            $table->foreignId('homebase_jurusan_id')->nullable()->constrained('jurusan')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nip_nidn', 'jurusan_id', 'is_active', 'prodi_id']);
        });
    }
};