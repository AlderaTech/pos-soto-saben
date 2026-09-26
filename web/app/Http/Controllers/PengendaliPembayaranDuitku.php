<?php

namespace App\Http\Controllers;

use App\Layanan\LayananPembayaranDuitku;
use App\Models\PembayaranDuitku;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PengendaliPembayaranDuitku extends Controller
{
    public function callback(Request $request, LayananPembayaranDuitku $layanan): Response
    {
        if (! $layanan->prosesCallback($request->all())) {
            return response('Invalid Duitku callback', 400);
        }

        return response('OK', 200);
    }

    public function statusApi(Request $request, int $pembayaran, LayananPembayaranDuitku $layanan): JsonResponse
    {
        $pengguna = $this->penggunaKasir($request);
        $record = PembayaranDuitku::query()->with('transaksi', 'pesananOnline')->findOrFail($pembayaran);
        if ($pengguna->adalahKasir()
            && $record->transaksi_id
            && $record->transaksi?->pengguna_id !== $pengguna->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke pembayaran ini.'], 403);
        }

        return response()->json(['data' => $layanan->jsonStatus($record)]);
    }

    public function statusPos(Request $request, int $pembayaran, LayananPembayaranDuitku $layanan): JsonResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna && ($pengguna->adalahAdmin() || $pengguna->adalahKasir()), 403);

        $record = PembayaranDuitku::query()->with('transaksi')->findOrFail($pembayaran);
        if ($pengguna->adalahKasir() && $record->transaksi?->pengguna_id !== $pengguna->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke pembayaran ini.'], 403);
        }

        return response()->json(['data' => $layanan->jsonStatus($record)]);
    }

    public function kembali(Request $request, LayananPembayaranDuitku $layanan): RedirectResponse
    {
        $data = $request->validate(['merchantOrderId' => ['required', 'string', 'max:50']]);
        $record = PembayaranDuitku::query()->where('merchant_order_id', $data['merchantOrderId'])->firstOrFail();
        $layanan->status($record);

        return redirect()->route('pos', ['pembayaran' => $record->id]);
    }

    private function penggunaKasir(Request $request): Pengguna
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna && ($pengguna->adalahKasir() || $pengguna->adalahAdmin()), 403);

        return $pengguna;
    }
}
