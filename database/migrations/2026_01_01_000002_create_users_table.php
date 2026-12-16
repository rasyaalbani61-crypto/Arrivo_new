<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('nama', 100);
            $table->string('email', 100)->unique('email');
            $table->string('no_hp', 20);
            $table->string('password', 255);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->integer('saldo')->default(0);
            $table->integer('poin')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
