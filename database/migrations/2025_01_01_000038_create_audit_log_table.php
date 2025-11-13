<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->timestamp('occured_at')->useCurrent();
            $table->bigInteger('user_id')->nullable();
            $table->string('action', 120);
            $table->string('target_table', 64)->nullable();
            $table->bigInteger('target_id')->nullable();
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->string('ip_addr', 64)->nullable();
            $table->string('ua', 255)->nullable();
            $table->timestamps();

            $table->index(['action', 'target_table', 'target_id']);
            $table->index(['occured_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('audit_log');
    }
};