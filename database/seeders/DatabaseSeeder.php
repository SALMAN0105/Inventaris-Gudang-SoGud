<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User; // Pastikan ini mengarah ke Model User Mas
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run()
    {
        // 1. BUAT USER ADMIN DEFAULT
        // Data ini akan selalu dibuat ulang setiap kali migrasi di-refresh
        User::create([
            'name'      => 'Administrator',
            'email'     => 'admin@gmail.com',
            'password'  => Hash::make('password123'), // Password login: password123
            'role'   => 'admin', // Hapus tanda // di depan jika tabel user punya kolom role/level
        ]);

        // 2. PANGGIL SEEDER PELATIHAN
        $this->call([
            PelatihanSeeder::class,
            PerlengkapanPelatihanSeeder::class,
            BahanOtomotifSeeder::class,
        ]);
    }
}