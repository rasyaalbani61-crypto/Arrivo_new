<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemesanan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id')->index('user_id');
            $table->string('kode', 12)->unique('uq_kode');
            $table->string('asal', 60);
            $table->string('tujuan', 60);
            $table->string('kelas', 20)->nullable();
            $table->tinyInteger('jumlah_penumpang')->default(1);
            $table->date('tanggal_berangkat');
            $table->integer('total')->default(0);
            $table->enum('status', ['menunggu', 'berhasil', 'dibatalkan', 'kedaluwarsa'])->default('menunggu');
            $table->enum('status_perjalanan', ['belum_naik', 'dalam_perjalanan', 'selesai'])->default('belum_naik');
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->string('nama_pemesan', 100)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->text('penumpang')->nullable();
            $table->string('snap_token', 100)->nullable();
            $table->string('metode', 40)->nullable();
            $table->dateTime('dibayar_pada')->nullable();
            $table->tinyInteger('percobaan')->default(0);
            $table->dateTime('diverifikasi_pada')->nullable();
            $table->dateTime('selesai_pada')->nullable();
            $table->enum('status_acc', ['menunggu', 'acc', 'ditolak'])->default('menunggu');
            $table->dateTime('acc_pada')->nullable();
            $table->string('acc_oleh', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemesanan');
    }
};
