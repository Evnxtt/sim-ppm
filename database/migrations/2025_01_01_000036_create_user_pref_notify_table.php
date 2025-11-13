<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('user_pref_notify', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('inapp_enabled')->default(true);
            $table->boolean('email_enabled')->default(false);
            $table->boolean('digest_enabled')->default(false);
            $table->enum('digest_day', ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])->default('Mon');
            $table->tinyInteger('digest_hour')->default(8);
            $table->timestamps();

            $table->primary(['user_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_pref_notify');
    }
};