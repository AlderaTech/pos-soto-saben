<?php

namespace Database\Seeders;

use App\Models\PengaturanToko;
use Illuminate\Database\Seeder;

class PengaturanTokoSeeder extends Seeder
{
    public function run(): void
    {
        PengaturanToko::query()->firstOrCreate([
            'nama_toko' => 'Soto Saben',
        ], [
            'alamat' => 'Jl. Kaliurang KM 5, Caturtunggal, Sleman, Yogyakarta',
            'nomor_telepon' => '0812-3456-7890',
            'teks_struk' => 'Terima kasih sudah menikmati Soto Saben.',
        ]);
    }
}
