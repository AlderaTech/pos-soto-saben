<?php

namespace App\Http\Controllers;

use App\Layanan\LayananStruk;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Http\Request;

class PengendaliStrukApi extends Controller
{
    public function unduh(Request $request, Transaksi $transaksi, LayananStruk $layananStruk)
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna
            && ($pengguna->adalahAdmin() || ($pengguna->adalahKasir() && $transaksi->pengguna_id === $pengguna->id)), 403);
        abort_unless($transaksi->status === 'selesai', 404);

        return $layananStruk->unduh($transaksi);
    }
}
