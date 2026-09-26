<?php

namespace App\Livewire;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Transaksi;
use Livewire\Component;

class RingkasanDasbor extends Component
{
    public function render()
    {
        $awalHariIni = today()->startOfDay();
        $awalBesok = $awalHariIni->copy()->addDay();
        $ringkasanTransaksiHariIni = Transaksi::query()
            ->where('tanggal_transaksi', '>=', $awalHariIni)
            ->where('tanggal_transaksi', '<', $awalBesok)
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'selesai' THEN total_bayar ELSE 0 END), 0) AS penjualan_hari_ini")
            ->selectRaw('COUNT(*) AS jumlah_transaksi_hari_ini')
            ->selectRaw("COUNT(CASE WHEN status = 'selesai' THEN 1 END) AS jumlah_transaksi_selesai_hari_ini")
            ->first();

        return view('livewire.ringkasan-dasbor', [
            'penjualanHariIni' => $ringkasanTransaksiHariIni->penjualan_hari_ini,
            'jumlahTransaksiHariIni' => $ringkasanTransaksiHariIni->jumlah_transaksi_hari_ini,
            'jumlahTransaksiSelesaiHariIni' => $ringkasanTransaksiHariIni->jumlah_transaksi_selesai_hari_ini,
            'jumlahMenuHabis' => Menu::query()->where('stok_menu', '<=', 0)->count(),
            'jumlahBahanAktif' => Bahan::query()->where('status_aktif', true)->count(),
        ]);
    }
}
