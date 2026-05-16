<?php

namespace App\Layanan;

use App\Models\Menu;
use App\Models\PemakaianBahan;
use App\Models\Pengguna;
use App\Models\RincianTransaksi;
use App\Models\RiwayatStokMenu;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LayananTransaksi
{
    /**
     * @param  array<int, array{menu_id:int,jumlah:int}>  $rincian
     */
    public function buat(array $rincian, float $uangDiterima, string $metodePembayaran, float $diskon, ?Pengguna $pengguna, ?string $catatan = null): Transaksi
    {
        return DB::transaction(function () use ($rincian, $uangDiterima, $metodePembayaran, $diskon, $pengguna, $catatan): Transaksi {
            $barisValid = collect($rincian)
                ->map(fn (array $baris) => [
                    'menu_id' => (int) $baris['menu_id'],
                    'jumlah' => (int) $baris['jumlah'],
                ])
                ->filter(fn (array $baris) => $baris['menu_id'] > 0 && $baris['jumlah'] > 0)
                ->groupBy('menu_id')
                ->map(fn ($barisMenu, $menuId) => [
                    'menu_id' => (int) $menuId,
                    'jumlah' => (int) $barisMenu->sum('jumlah'),
                ])
                ->values();

            if ($barisValid->isEmpty()) {
                throw ValidationException::withMessages([
                    'rincian' => 'Minimal satu menu harus dipilih.',
                ]);
            }

            $menuIds = $barisValid->pluck('menu_id')->all();
            $daftarMenu = Menu::query()
                ->with('resep.bahan')
                ->whereIn('id', $menuIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            foreach ($barisValid as $baris) {
                $menu = $daftarMenu->get($baris['menu_id']);

                if (! $menu || ! $menu->status_aktif) {
                    throw ValidationException::withMessages([
                        'rincian' => 'Menu yang dipilih tidak tersedia.',
                    ]);
                }

                if ($menu->stok_menu < $baris['jumlah']) {
                    throw ValidationException::withMessages([
                        'rincian' => "Stok {$menu->nama} tidak cukup.",
                    ]);
                }

                $subtotal += (float) $menu->harga_jual * $baris['jumlah'];
            }

            $totalBayar = max($subtotal - $diskon, 0);

            if ($uangDiterima < $totalBayar) {
                throw ValidationException::withMessages([
                    'uang_diterima' => 'Uang diterima kurang dari total bayar.',
                ]);
            }

            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => $this->kodeTransaksi(),
                'pengguna_id' => $pengguna?->id,
                'nama_kasir' => $pengguna?->nama ?? 'Admin',
                'tanggal_transaksi' => now(),
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total_bayar' => $totalBayar,
                'uang_diterima' => $uangDiterima,
                'uang_kembali' => $uangDiterima - $totalBayar,
                'metode_pembayaran' => $metodePembayaran,
                'status' => 'selesai',
                'catatan' => $catatan,
            ]);

            foreach ($barisValid as $baris) {
                /** @var Menu $menu */
                $menu = $daftarMenu->get($baris['menu_id']);
                $stokSebelum = $menu->stok_menu;
                $menu->decrement('stok_menu', $baris['jumlah']);

                RiwayatStokMenu::query()->create([
                    'menu_id' => $menu->id,
                    'pengguna_id' => $pengguna?->id,
                    'tipe_pergerakan' => 'keluar',
                    'jumlah' => $baris['jumlah'],
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSebelum - $baris['jumlah'],
                    'keterangan' => "Transaksi {$transaksi->kode_transaksi}",
                ]);

                $rincianTransaksi = RincianTransaksi::query()->create([
                    'transaksi_id' => $transaksi->id,
                    'menu_id' => $menu->id,
                    'nama_menu' => $menu->nama,
                    'harga_jual' => $menu->harga_jual,
                    'jumlah' => $baris['jumlah'],
                    'subtotal' => (float) $menu->harga_jual * $baris['jumlah'],
                ]);

                foreach ($menu->resep as $resep) {
                    $bahan = $resep->bahan;
                    $jumlahBahan = (float) $resep->jumlah_bahan * $baris['jumlah'];

                    PemakaianBahan::query()->create([
                        'transaksi_id' => $transaksi->id,
                        'rincian_transaksi_id' => $rincianTransaksi->id,
                        'bahan_id' => $bahan->id,
                        'nama_bahan' => $bahan->nama,
                        'jumlah_bahan' => $jumlahBahan,
                        'satuan' => $bahan->satuan,
                    ]);
                }
            }

            return $transaksi->load('rincian', 'pemakaianBahan');
        });
    }

    public function batalkan(Transaksi $transaksi, ?Pengguna $pengguna, string $alasan): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $pengguna, $alasan): Transaksi {
            $transaksi = Transaksi::query()->with('rincian', 'pemakaianBahan')->lockForUpdate()->findOrFail($transaksi->id);

            if ($transaksi->status === 'dibatalkan') {
                return $transaksi;
            }

            foreach ($transaksi->rincian as $rincian) {
                if (! $rincian->menu_id) {
                    continue;
                }

                $menu = Menu::query()->lockForUpdate()->find($rincian->menu_id);
                if ($menu) {
                    $stokSebelum = $menu->stok_menu;
                    $menu->increment('stok_menu', $rincian->jumlah);
                    RiwayatStokMenu::query()->create([
                        'menu_id' => $menu->id,
                        'pengguna_id' => $pengguna?->id,
                        'tipe_pergerakan' => 'pembatalan',
                        'jumlah' => $rincian->jumlah,
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSebelum + $rincian->jumlah,
                        'keterangan' => "Pembatalan {$transaksi->kode_transaksi}",
                    ]);
                }
            }

            $transaksi->update([
                'status' => 'dibatalkan',
                'dibatalkan_oleh' => $pengguna?->id,
                'dibatalkan_pada' => now(),
                'alasan_pembatalan' => $alasan,
            ]);

            return $transaksi->refresh()->load('rincian', 'pemakaianBahan');
        });
    }

    private function kodeTransaksi(): string
    {
        $urutan = Transaksi::query()
            ->whereDate('tanggal_transaksi', today())
            ->lockForUpdate()
            ->count() + 1;

        return 'TRX-'.now()->format('Ymd').'-'.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}
