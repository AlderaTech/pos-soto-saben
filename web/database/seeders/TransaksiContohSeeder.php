<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\PemakaianBahan;
use App\Models\Pengguna;
use App\Models\RincianTransaksi;
use App\Models\RiwayatStokMenu;
use App\Models\Transaksi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TransaksiContohSeeder extends Seeder
{
    public function run(): void
    {
        $kasirPagi = Pengguna::query()->where('email', 'kasir@gmail.com')->first();
        $kasirSore = Pengguna::query()->where('email', 'kasir.sore@sotosaben.local')->first() ?? $kasirPagi;

        if (! $kasirPagi) {
            return;
        }

        $daftarTransaksi = [
            [
                'kode' => 'TRX-20260514-0001',
                'tanggal' => '2026-05-14 09:12:00',
                'pengguna' => $kasirPagi,
                'metode' => 'tunai',
                'uang_diterima' => 50000,
                'catatan' => 'Sarapan pelanggan reguler.',
                'status' => 'selesai',
                'rincian' => ['Paket Soto Ayam Nasi' => 2, 'Es Teh Manis' => 2],
            ],
            [
                'kode' => 'TRX-20260514-0002',
                'tanggal' => '2026-05-14 12:40:00',
                'pengguna' => $kasirPagi,
                'metode' => 'qris',
                'uang_diterima' => 40000,
                'catatan' => 'Makan siang tanpa sambal tambahan.',
                'status' => 'selesai',
                'rincian' => ['Soto Daging' => 1, 'Nasi Putih' => 1, 'Sate Telur Puyuh' => 3],
            ],
            [
                'kode' => 'TRX-20260515-0001',
                'tanggal' => '2026-05-15 10:05:00',
                'pengguna' => $kasirPagi,
                'metode' => 'debit',
                'uang_diterima' => 65000,
                'catatan' => null,
                'status' => 'selesai',
                'rincian' => ['Soto Ayam Reguler' => 3, 'Perkedel' => 3, 'Teh Hangat' => 2],
            ],
            [
                'kode' => 'TRX-20260515-0002',
                'tanggal' => '2026-05-15 18:30:00',
                'pengguna' => $kasirSore,
                'metode' => 'tunai',
                'uang_diterima' => 80000,
                'catatan' => 'Pesanan makan malam untuk dua orang.',
                'status' => 'selesai',
                'rincian' => ['Paket Soto Daging Nasi' => 2, 'Es Jeruk' => 2, 'Tahu Goreng' => 4],
            ],
            [
                'kode' => 'TRX-20260516-0001',
                'tanggal' => '2026-05-16 08:50:00',
                'pengguna' => $kasirPagi,
                'metode' => 'qris',
                'uang_diterima' => 40000,
                'catatan' => null,
                'status' => 'selesai',
                'rincian' => ['Soto Campur' => 1, 'Tempe Goreng' => 2, 'Es Teh Manis' => 1],
            ],
            [
                'kode' => 'TRX-20260516-0002',
                'tanggal' => '2026-05-16 09:15:00',
                'pengguna' => $kasirPagi,
                'metode' => 'tunai',
                'uang_diterima' => 30000,
                'catatan' => 'Dibatalkan karena pelanggan mengganti pesanan sebelum disajikan.',
                'status' => 'dibatalkan',
                'rincian' => ['Soto Ayam Jumbo' => 1, 'Es Teh Manis' => 1],
            ],
        ];

        foreach ($daftarTransaksi as $transaksi) {
            $this->buatTransaksiJikaBelumAda($transaksi);
        }
    }

    /**
     * @param  array{kode:string,tanggal:string,pengguna:Pengguna,metode:string,uang_diterima:int,catatan:?string,status:string,rincian:array<string,int>}  $data
     */
    private function buatTransaksiJikaBelumAda(array $data): void
    {
        if (Transaksi::query()->where('kode_transaksi', $data['kode'])->exists()) {
            return;
        }

        DB::transaction(function () use ($data): void {
            $menu = Menu::query()
                ->with('resep.bahan')
                ->whereIn('nama', array_keys($data['rincian']))
                ->lockForUpdate()
                ->get()
                ->keyBy('nama');

            if ($menu->count() !== count($data['rincian'])) {
                return;
            }

            $subtotal = 0;
            foreach ($data['rincian'] as $namaMenu => $jumlah) {
                $itemMenu = $menu[$namaMenu];

                if (! $itemMenu->status_aktif || $itemMenu->stok_menu < $jumlah) {
                    return;
                }

                $subtotal += (float) $itemMenu->harga_jual * $jumlah;
            }

            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => $data['kode'],
                'pengguna_id' => $data['pengguna']->id,
                'nama_kasir' => $data['pengguna']->nama,
                'tanggal_transaksi' => $data['tanggal'],
                'subtotal' => $subtotal,
                'diskon' => 0,
                'total_bayar' => $subtotal,
                'uang_diterima' => $data['uang_diterima'],
                'uang_kembali' => $data['uang_diterima'] - $subtotal,
                'metode_pembayaran' => $data['metode'],
                'status' => $data['status'],
                'catatan' => $data['catatan'],
            ]);

            foreach ($data['rincian'] as $namaMenu => $jumlah) {
                $itemMenu = $menu[$namaMenu];
                $stokSebelum = $itemMenu->stok_menu;
                $itemMenu->decrement('stok_menu', $jumlah);

                RiwayatStokMenu::query()->create([
                    'menu_id' => $itemMenu->id,
                    'pengguna_id' => $data['pengguna']->id,
                    'tipe_pergerakan' => 'keluar',
                    'jumlah' => $jumlah,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSebelum - $jumlah,
                    'keterangan' => "Seeder transaksi {$data['kode']}",
                ]);

                $rincian = RincianTransaksi::query()->create([
                    'transaksi_id' => $transaksi->id,
                    'menu_id' => $itemMenu->id,
                    'nama_menu' => $itemMenu->nama,
                    'harga_jual' => $itemMenu->harga_jual,
                    'jumlah' => $jumlah,
                    'subtotal' => (float) $itemMenu->harga_jual * $jumlah,
                ]);

                foreach ($itemMenu->resep as $resep) {
                    $bahan = $resep->bahan;

                    if (! $bahan) {
                        continue;
                    }

                    $jumlahBahan = (float) $resep->jumlah_bahan * $jumlah;

                    PemakaianBahan::query()->create([
                        'transaksi_id' => $transaksi->id,
                        'rincian_transaksi_id' => $rincian->id,
                        'bahan_id' => $bahan->id,
                        'nama_bahan' => $bahan->nama,
                        'jumlah_bahan' => $jumlahBahan,
                        'satuan' => $bahan->satuan,
                    ]);
                }
            }

            if ($data['status'] === 'dibatalkan') {
                $this->kembalikanStokTransaksiDibatalkan($transaksi, $data['pengguna']);
            }
        });
    }

    private function kembalikanStokTransaksiDibatalkan(Transaksi $transaksi, Pengguna $pengguna): void
    {
        foreach ($transaksi->rincian as $rincian) {
            if (! $rincian->menu_id) {
                continue;
            }

            $menu = Menu::query()->lockForUpdate()->find($rincian->menu_id);
            if (! $menu) {
                continue;
            }

            $stokSebelum = $menu->stok_menu;
            $menu->increment('stok_menu', $rincian->jumlah);
            RiwayatStokMenu::query()->create([
                'menu_id' => $menu->id,
                'pengguna_id' => $pengguna->id,
                'tipe_pergerakan' => 'pembatalan',
                'jumlah' => $rincian->jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSebelum + $rincian->jumlah,
                'keterangan' => "Seeder pembatalan {$transaksi->kode_transaksi}",
            ]);
        }
    }
}
