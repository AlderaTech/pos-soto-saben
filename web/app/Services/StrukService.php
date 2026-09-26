<?php

namespace App\Services;

use App\Models\PengaturanToko;
use App\Models\Transaksi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class StrukService
{
    public function unduh(Transaksi $transaksi, ?string $namaPelanggan = null): Response
    {
        $transaksi->loadMissing('rincian');

        $pengaturanToko = PengaturanToko::query()->first();
        $namaPelanggan = filled($namaPelanggan) ? trim($namaPelanggan) : null;
        $kodeBerkas = Str::slug($transaksi->kode_transaksi) ?: 'transaksi-'.$transaksi->id;

        return Pdf::loadView('pdf.struk', [
            'transaksi' => $transaksi,
            'pengaturanToko' => $pengaturanToko,
            'namaPelanggan' => $namaPelanggan,
        ])
            ->setPaper([0, 0, 226.77, 510.24])
            ->download('struk-'.$kodeBerkas.'.pdf');
    }
}
