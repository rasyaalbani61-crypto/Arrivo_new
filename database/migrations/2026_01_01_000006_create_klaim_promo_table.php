<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klaim_promo', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->string('promo', 60);
            $table->dateTime('dibuat_pada')->useCurrent();

            $table->unique(['user_id', 'promo'], 'user_promo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klaim_promo');
    }
};
