<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::table('admin')->updateOrInsert(
            ['email' => 'admin@gmail.com'],
            [
                'nama'        => 'Admin Arrivo',
                'password'    => Hash::make('admin123'),
                'gagal'       => 0,
                'dibuat_pada' => now(),
            ]
        );

        DB::table('users')->updateOrInsert(
            ['email' => 'user@arrivo.test'],
            [
                'nama'       => 'Pengguna Demo',
                'no_hp'      => '081234567890',
                'password'   => Hash::make('123456'),
                'saldo'      => 500000,
                'poin'       => 100,
                'created_at' => now(),
            ]
        );
    }
}
