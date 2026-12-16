<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('nama', 100);
            $table->string('email', 100)->unique('email');
            $table->string('password', 255);
            $table->tinyInteger('gagal')->default(0);
            $table->dateTime('terkunci_sampai')->nullable();
            $table->dateTime('dibuat_pada')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin');
    }
};
