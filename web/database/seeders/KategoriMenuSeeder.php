<?php

namespace Database\Seeders;

use App\Models\KategoriMenu;
use Illuminate\Database\Seeder;

class KategoriMenuSeeder extends Seeder
{
    public function run(): void
    {
        $daftarKategori = [
            ['nama' => 'Soto', 'deskripsi' => 'Menu soto utama dengan kuah kaldu khas Soto Saben.', 'status_aktif' => true],
            ['nama' => 'Nasi & Paket', 'deskripsi' => 'Nasi putih dan paket makan lengkap untuk layanan cepat.', 'status_aktif' => true],
            ['nama' => 'Sate & Lauk', 'deskripsi' => 'Lauk pendamping seperti sate, gorengan, dan pelengkap porsi.', 'status_aktif' => true],
            ['nama' => 'Minuman', 'deskripsi' => 'Minuman dingin dan hangat yang paling sering dipesan pelanggan.', 'status_aktif' => true],
            ['nama' => 'Menu Musiman', 'deskripsi' => 'Menu terbatas yang hanya dijual pada periode tertentu.', 'status_aktif' => false],
        ];

        foreach ($daftarKategori as $kategori) {
            KategoriMenu::query()->updateOrCreate(
                ['nama' => $kategori['nama']],
                $kategori
            );
        }
    }
}
