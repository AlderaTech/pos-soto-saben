<?php

namespace App\Http\Controllers;

use App\Layanan\LayananTransaksi;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PengendaliApi extends Controller
{
    public function masuk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $pengguna = Pengguna::query()->where('email', $data['email'])->first();

        if (! $pengguna || ! $pengguna->status_aktif || ! Hash::check($data['password'], $pengguna->kata_sandi)) {
            return response()->json(['message' => 'Email atau kata sandi tidak sesuai.'], 422);
        }

        if (! $pengguna->adalahKasir() && ! $pengguna->adalahAdmin()) {
            return response()->json(['message' => 'Akun tidak memiliki akses aplikasi kasir.'], 403);
        }

        return response()->json([
            'message' => 'Berhasil masuk.',
            'token' => $pengguna->createToken('aplikasi-kasir')->plainTextToken,
            'data' => $pengguna,
        ]);
    }

    public function keluar(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function saya(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()]);
    }

    public function menu(): JsonResponse
    {
        return response()->json([
            'data' => Menu::query()
                ->with('kategori')
                ->where('status_aktif', true)
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function transaksi(Request $request): JsonResponse
    {
        return response()->json([
            'data' => Transaksi::query()
                ->with('rincian')
                ->where('pengguna_id', $request->user()->id)
                ->latest('tanggal_transaksi')
                ->limit(50)
                ->get(),
        ]);
    }

    public function simpanTransaksi(Request $request, LayananTransaksi $layananTransaksi): JsonResponse
    {
        $data = $request->validate([
            'rincian' => ['required', 'array', 'min:1'],
            'rincian.*.menu_id' => ['required', 'integer', 'exists:menu,id'],
            'rincian.*.jumlah' => ['required', 'integer', 'min:1'],
            'uang_diterima' => ['required', 'numeric', 'min:0'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'qris', 'debit'])],
            'catatan' => ['nullable', 'string'],
        ]);

        $transaksi = $layananTransaksi->buat(
            $data['rincian'],
            (float) $data['uang_diterima'],
            $data['metode_pembayaran'],
            (float) ($data['diskon'] ?? 0),
            $request->user(),
            $data['catatan'] ?? null,
        );

        return response()->json([
            'message' => 'Transaksi berhasil disimpan.',
            'data' => $transaksi,
        ], 201);
    }

    public function detailTransaksi(Request $request, Transaksi $transaksi): JsonResponse
    {
        if ($request->user()->adalahKasir() && $transaksi->pengguna_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke transaksi ini.'], 403);
        }

        return response()->json([
            'data' => $transaksi->load('rincian', 'pemakaianBahan'),
        ]);
    }
}
