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
        $hariIni = today();

        return view('livewire.ringkasan-dasbor', [
            'penjualanHariIni' => Transaksi::query()->where('status', 'selesai')->whereDate('tanggal_transaksi', $hariIni)->sum('total_bayar'),
            'jumlahTransaksiHariIni' => Transaksi::query()->whereDate('tanggal_transaksi', $hariIni)->count(),
            'jumlahMenuHabis' => Menu::query()->where('stok_menu', '<=', 0)->count(),
            'jumlahBahanAktif' => Bahan::query()->where('status_aktif', true)->count(),
        ]);
    }
}
