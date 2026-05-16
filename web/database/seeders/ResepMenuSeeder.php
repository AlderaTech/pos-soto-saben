<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\ResepMenu;
use Illuminate\Database\Seeder;

class ResepMenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = Menu::query()->pluck('id', 'nama');
        $bahan = Bahan::query()->pluck('id', 'nama');

        $daftarResep = [
            'Soto Ayam Reguler' => [
                'Ayam Suwir' => 60, 'Kuah Soto' => 300, 'Bihun' => 35, 'Tauge' => 30, 'Kol Iris' => 25, 'Daun Bawang' => 5, 'Bawang Goreng' => 4, 'Sambal Soto' => 8, 'Kerupuk' => 1,
            ],
            'Soto Ayam Jumbo' => [
                'Ayam Suwir' => 95, 'Kuah Soto' => 420, 'Bihun' => 45, 'Tauge' => 40, 'Kol Iris' => 35, 'Daun Bawang' => 7, 'Bawang Goreng' => 5, 'Sambal Soto' => 10, 'Kerupuk' => 1,
            ],
            'Soto Daging' => [
                'Daging Sapi Iris' => 75, 'Kuah Soto' => 330, 'Bihun' => 35, 'Tauge' => 30, 'Kol Iris' => 25, 'Daun Bawang' => 5, 'Bawang Goreng' => 4, 'Sambal Soto' => 8, 'Kerupuk' => 1,
            ],
            'Soto Campur' => [
                'Ayam Suwir' => 45, 'Daging Sapi Iris' => 45, 'Kuah Soto' => 380, 'Bihun' => 40, 'Tauge' => 35, 'Kol Iris' => 30, 'Daun Bawang' => 6, 'Bawang Goreng' => 5, 'Sambal Soto' => 10, 'Kerupuk' => 1,
            ],
            'Nasi Putih' => ['Nasi Putih' => 1],
            'Paket Soto Ayam Nasi' => [
                'Ayam Suwir' => 60, 'Kuah Soto' => 300, 'Bihun' => 35, 'Tauge' => 30, 'Kol Iris' => 25, 'Daun Bawang' => 5, 'Bawang Goreng' => 4, 'Sambal Soto' => 8, 'Kerupuk' => 1, 'Nasi Putih' => 1,
            ],
            'Paket Soto Daging Nasi' => [
                'Daging Sapi Iris' => 75, 'Kuah Soto' => 330, 'Bihun' => 35, 'Tauge' => 30, 'Kol Iris' => 25, 'Daun Bawang' => 5, 'Bawang Goreng' => 4, 'Sambal Soto' => 8, 'Kerupuk' => 1, 'Nasi Putih' => 1,
            ],
            'Sate Telur Puyuh' => ['Sate Telur Puyuh' => 1, 'Kecap Manis' => 8],
            'Sate Usus' => ['Sate Usus' => 1, 'Kecap Manis' => 8],
            'Perkedel' => ['Perkedel' => 1],
            'Tempe Goreng' => ['Tempe Goreng' => 1],
            'Tahu Goreng' => ['Tahu Goreng' => 1],
            'Es Teh Manis' => ['Teh Seduh' => 250, 'Gula Pasir' => 18, 'Es Batu' => 120],
            'Teh Hangat' => ['Teh Seduh' => 250, 'Gula Pasir' => 16],
            'Es Jeruk' => ['Jeruk Peras' => 70, 'Gula Pasir' => 18, 'Es Batu' => 120],
        ];

        foreach ($daftarResep as $namaMenu => $komposisi) {
            if (! isset($menu[$namaMenu])) {
                continue;
            }

            foreach ($komposisi as $namaBahan => $jumlah) {
                if (! isset($bahan[$namaBahan])) {
                    continue;
                }

                ResepMenu::query()->updateOrCreate([
                    'menu_id' => $menu[$namaMenu],
                    'bahan_id' => $bahan[$namaBahan],
                ], [
                    'jumlah_bahan' => $jumlah,
                ]);
            }
        }
    }
}
