<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $daftarPengguna = [
            [
                'nama' => 'Pemilik Soto Saben',
                'email' => 'admin@gmail.com',
                'peran' => 'pemilik',
                'status_aktif' => true,
            ],
            [
                'nama' => 'Kasir',
                'email' => 'kasir@gmail.com',
                'peran' => 'kasir',
                'status_aktif' => true,
            ],
        ];

        foreach ($daftarPengguna as $pengguna) {
            Pengguna::query()->firstOrCreate([
                'email' => $pengguna['email'],
            ], $pengguna + [
                'kata_sandi' => Hash::make('password'),
            ]);
        }
    }
}
