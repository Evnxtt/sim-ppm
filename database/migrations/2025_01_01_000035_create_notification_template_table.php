<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('notification_template', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->nullable();
            $table->enum('channel', ['inapp', 'email', 'both'])->default('both');
            $table->string('subject_tpl', 200)->nullable();
            $table->text('body_tpl');
            $table->timestamps();

            $table->unique(['code']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('notification_template');
    }
};