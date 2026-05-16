<?php

namespace Database\Seeders;

use App\Models\Bahan;
use Illuminate\Database\Seeder;

class BahanSeeder extends Seeder
{
    public function run(): void
    {
        $daftarBahan = [
            ['nama' => 'Ayam Suwir', 'satuan' => 'gram', 'status_aktif' => true],
            ['nama' => 'Daging Sapi Iris', 'satuan' => 'gram', 'status_aktif' => true],
            ['nama' => 'Kuah Soto', 'satuan' => 'ml', 'status_aktif' => true],
            ['nama' => 'Nasi Putih', 'satuan' => 'porsi', 'status_aktif' => true],
            ['nama' => 'Bihun', 'satuan' => 'gram', 'status_aktif' => true],
            ['nama' => 'Tauge', 'satuan' => 'gram', 'status_aktif' => true],
            ['nama' => 'Kol Iris', 'satuan' => 'gram', 'status_aktif' => true],
            ['nama' => 'Telur Rebus', 'satuan' => 'butir', 'status_aktif' => true],
            ['nama' => 'Daun Bawang', 'satuan' => 'gram', 'status_aktif' => true],
            ['nama' => 'Bawang Goreng', 'satuan' => 'gram', 'status_aktif' => true],
            ['nama' => 'Sambal Soto', 'satuan' => 'gram', 'status_aktif' => true],
            ['nama' => 'Kecap Manis', 'satuan' => 'ml', 'status_aktif' => true],
            ['nama' => 'Kerupuk', 'satuan' => 'pcs', 'status_aktif' => true],
            ['nama' => 'Perkedel', 'satuan' => 'pcs', 'status_aktif' => true],
            ['nama' => 'Sate Telur Puyuh', 'satuan' => 'tusuk', 'status_aktif' => true],
            ['nama' => 'Sate Usus', 'satuan' => 'tusuk', 'status_aktif' => true],
            ['nama' => 'Tempe Goreng', 'satuan' => 'pcs', 'status_aktif' => true],
            ['nama' => 'Tahu Goreng', 'satuan' => 'pcs', 'status_aktif' => true],
            ['nama' => 'Teh Seduh', 'satuan' => 'ml', 'status_aktif' => true],
            ['nama' => 'Gula Pasir', 'satuan' => 'gram', 'status_aktif' => true],
            ['nama' => 'Es Batu', 'satuan' => 'gram', 'status_aktif' => true],
            ['nama' => 'Jeruk Peras', 'satuan' => 'ml', 'status_aktif' => true],
            ['nama' => 'Kemasan Lama', 'satuan' => 'pcs', 'status_aktif' => false],
        ];

        foreach ($daftarBahan as $bahan) {
            $model = Bahan::query()->firstOrCreate(
                ['nama' => $bahan['nama']],
                $bahan
            );

            $model->fill([
                'satuan' => $bahan['satuan'],
                'status_aktif' => $bahan['status_aktif'],
            ])->save();
        }
    }
}
