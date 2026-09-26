<?php

namespace App\Http\Controllers;

use App\Services\PesananOnlineService;
use App\Services\TransaksiService;
use App\Services\PembayaranDuitkuService;
use App\Models\Pengguna;
use App\Models\PesananOnline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PesananOnlineApiController extends Controller
{
    public function index(Request $request, PesananOnlineService $layanan): JsonResponse
    {
        $this->pengguna($request);

        $filter = $request->validate([
            'status' => ['required', Rule::in(['menunggu_verifikasi', 'diterima'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        if ($filter['status'] === 'diterima') {
            $layanan->kedaluwarsakan();
        }

        $daftarPesanan = PesananOnline::query()
            ->with([
                'rincian',
                'pembayaranDuitku' => fn ($query) => $query
                    ->select(['id', 'pesanan_online_id', 'metode', 'status', 'expires_at', 'payment_url'])
                    ->where('status', 'pending')
                    ->orderByDesc('id'),
            ])
            ->where('status', $filter['status'])
            ->when($filter['status'] === 'menunggu_verifikasi', fn ($query) => $query->where('jadwal_ambil', '>', now()))
            ->when($filter['status'] === 'diterima', fn ($query) => $query->where('kedaluwarsa_pada', '>', now()))
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id')
            ->simplePaginate((int) ($filter['per_page'] ?? 25), ['*'], 'page', (int) ($filter['page'] ?? 1));

        $daftarPesanan->getCollection()->each(function (PesananOnline $pesanan): void {
            $pembayaran = $pesanan->pembayaranDuitku->first();
            $pesanan->setAttribute('pembayaran_aktif', $pembayaran?->only([
                'id',
                'metode',
                'status',
                'expires_at',
                'payment_url',
            ]));
            $pesanan->unsetRelation('pembayaranDuitku');
        });

        return response()->json([
            'data' => $daftarPesanan->items(),
            'meta' => [
                'current_page' => $daftarPesanan->currentPage(),
                'per_page' => $daftarPesanan->perPage(),
                'has_more' => $daftarPesanan->hasMorePages(),
            ],
        ]);
    }

    public function terima(Request $request, int $pesanan, PesananOnlineService $layanan): JsonResponse
    {
        $kasir = $this->pengguna($request);
        $request->validate(['kontak_terverifikasi' => ['required', 'accepted']]);
        $hasil = $layanan->terima($pesanan, $kasir);

        return response()->json(['message' => 'Pesanan diterima dan stok berhasil direservasi.', 'data' => $hasil]);
    }

    public function tolak(Request $request, int $pesanan, PesananOnlineService $layanan): JsonResponse
    {
        $this->pengguna($request);
        $data = $request->validate(['alasan' => ['nullable', 'string', 'max:255']]);
        $hasil = $layanan->tolak($pesanan, $data['alasan'] ?? null);

        return response()->json(['message' => 'Pesanan ditolak.', 'data' => $hasil]);
    }

    public function batalkan(Request $request, int $pesanan, PesananOnlineService $layanan): JsonResponse
    {
        $data = $request->validate(['alasan' => ['nullable', 'string', 'max:255']]);
        $hasil = $layanan->batalkan($pesanan, $this->pengguna($request), $data['alasan'] ?? null);

        return response()->json(['message' => 'Pesanan dibatalkan dan stok reservasi dikembalikan.', 'data' => $hasil]);
    }

    public function bayar(
        Request $request,
        int $pesanan,
        PesananOnlineService $layananPesananOnline,
        TransaksiService $layananTransaksi,
    ): JsonResponse {
        $data = $request->validate([
            'metode_pembayaran' => ['required', Rule::in(['tunai'])],
            'uang_diterima' => ['required', 'numeric', 'min:0'],
        ]);
        $pengguna = $this->pengguna($request);

        $pesananOnline = PesananOnline::query()->findOrFail($pesanan);
        try {
            $transaksi = $layananTransaksi->buatDariPesananOnline(
                $pesananOnline,
                (float) $data['uang_diterima'],
                $data['metode_pembayaran'],
                $pengguna,
            );
        } catch (ValidationException $exception) {
            $pesananTerbaru = PesananOnline::query()->find($pesanan);
            if ($pesananTerbaru?->status === 'diterima' && $pesananTerbaru->kedaluwarsa_pada?->lte(now())) {
                $layananPesananOnline->kedaluwarsakanSatu($pesananTerbaru->id);
            }

            if ($pesananTerbaru?->status === 'kedaluwarsa'
                || ($pesananTerbaru?->status === 'diterima' && $pesananTerbaru->kedaluwarsa_pada?->lte(now()))) {
                return response()->json([
                    'message' => 'Waktu pengambilan sudah lewat. Pesanan kedaluwarsa dan stok reservasi dikembalikan.',
                ], 422);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Pembayaran berhasil disimpan.',
            'data' => $transaksi->load('rincian', 'pemakaianBahan'),
        ], $transaksi->wasRecentlyCreated ? 201 : 200);
    }

    public function bayarQris(Request $request, int $pesanan, PembayaranDuitkuService $layanan): JsonResponse
    {
        $kasir = $this->pengguna($request);
        $pembayaran = $layanan->buatQrisPesananOnline($pesanan, $kasir);
        $transaksi = $pembayaran->transaksi;

        return response()->json([
            'message' => 'QRIS Duitku dibuat untuk pesanan. Pesanan selesai setelah pembayaran terkonfirmasi.',
            'data' => [
                'id' => $pembayaran->id,
                'status' => $pembayaran->status === 'paid' ? 'success' : $pembayaran->status,
                'merchant_order_id' => $pembayaran->merchant_order_id,
                'reference' => $pembayaran->reference,
                'qr_string' => $pembayaran->qr_string,
                'payment_url' => $pembayaran->payment_url,
                'amount' => (float) $pembayaran->amount,
                'expires_at' => $pembayaran->expires_at?->toIso8601String(),
                'transaksi' => $transaksi ? [
                    'id' => $transaksi->id,
                    'kode_transaksi' => $transaksi->kode_transaksi,
                    'total_bayar' => (float) $transaksi->total_bayar,
                    'status' => $transaksi->status,
                ] : null,
            ],
        ], 201);
    }

    public function bayarPop(Request $request, int $pesanan, PembayaranDuitkuService $layanan): JsonResponse
    {
        $kasir = $this->pengguna($request);
        $pembayaran = $layanan->buatPopPesananOnline($pesanan, $kasir);
        $transaksi = $pembayaran->transaksi;

        return response()->json([
            'message' => 'Checkout Duitku dibuat untuk pesanan. Pesanan selesai setelah pembayaran terkonfirmasi.',
            'data' => [
                'id' => $pembayaran->id,
                'metode' => $pembayaran->metode,
                'status' => $pembayaran->status === 'paid' ? 'success' : $pembayaran->status,
                'merchant_order_id' => $pembayaran->merchant_order_id,
                'reference' => $pembayaran->reference,
                'payment_url' => $pembayaran->payment_url,
                'amount' => (float) $pembayaran->amount,
                'expires_at' => $pembayaran->expires_at?->toIso8601String(),
                'transaksi' => $transaksi ? [
                    'id' => $transaksi->id,
                    'kode_transaksi' => $transaksi->kode_transaksi,
                    'total_bayar' => (float) $transaksi->total_bayar,
                    'status' => $transaksi->status,
                ] : null,
            ],
        ], 201);
    }

    private function pengguna(Request $request): Pengguna
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna && ($pengguna->adalahKasir() || $pengguna->adalahAdmin()), 403);

        return $pengguna;
    }
}
