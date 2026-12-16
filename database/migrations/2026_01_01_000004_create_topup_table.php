<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topup', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id')->index('user_id');
            $table->string('kode', 12)->unique('uq_kode');
            $table->integer('total')->default(0);
            $table->enum('status', ['menunggu', 'berhasil', 'dibatalkan', 'kedaluwarsa'])->default('menunggu');
            $table->string('snap_token', 100)->nullable();
            $table->string('metode', 40)->nullable();
            $table->tinyInteger('percobaan')->default(0);
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('dibayar_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topup');
    }
};
