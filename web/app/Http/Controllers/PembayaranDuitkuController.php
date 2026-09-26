<?php

namespace App\Http\Controllers;

use App\Services\PembayaranDuitkuService;
use App\Models\PembayaranDuitku;
use App\Models\PembayaranDuitkuIdempotensi;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PembayaranDuitkuController extends Controller
{
    public function callback(Request $request, PembayaranDuitkuService $layanan): Response
    {
        if (! $layanan->prosesCallback($request->all())) {
            return response('Invalid Duitku callback', 400);
        }

        return response('OK', 200);
    }

    public function statusApi(Request $request, int $pembayaran, PembayaranDuitkuService $layanan): JsonResponse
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

    public function statusPos(Request $request, int $pembayaran, PembayaranDuitkuService $layanan): JsonResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna && ($pengguna->adalahAdmin() || $pengguna->adalahKasir()), 403);

        $record = PembayaranDuitku::query()->with('transaksi')->findOrFail($pembayaran);
        if ($pengguna->adalahKasir() && $record->transaksi?->pengguna_id !== $pengguna->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke pembayaran ini.'], 403);
        }

        return response()->json(['data' => $layanan->jsonStatus($record)]);
    }

    public function ulangiQrisPos(Request $request, int $pembayaran, PembayaranDuitkuService $layanan): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna instanceof Pengguna && ($pengguna->adalahAdmin() || $pengguna->adalahKasir()), 403);

        $data = $request->validate([
            'idempotency_key' => ['required', 'regex:/\A[a-f0-9]{32}\z/'],
        ]);
        $record = PembayaranDuitku::query()->with(['transaksi.rincian', 'transaksi.pengguna', 'kasir'])->findOrFail($pembayaran);
        $transaksi = $record->transaksi;
        $pemilikKasir = $record->kasir ?? $transaksi?->pengguna;
        abort_unless($transaksi && $pemilikKasir instanceof Pengguna, 404);
        if ($pengguna->adalahKasir() && (int) $transaksi->pengguna_id !== (int) $pengguna->id) {
            abort(403);
        }

        $kunci = (string) $data['idempotency_key'];
        $kunciBerlaku = filled($record->idempotency_key) && hash_equals((string) $record->idempotency_key, $kunci);
        if (! $kunciBerlaku) {
            $kunciBerlaku = PembayaranDuitkuIdempotensi::query()
                ->where('kasir_id', $pemilikKasir->id)
                ->where('pembayaran_duitku_id', $record->id)
                ->where('idempotency_key', $kunci)
                ->exists();
        }
        abort_unless($kunciBerlaku, 403);

        $hasil = $layanan->ulangiQrisKasir($record, $pemilikKasir, $kunci);
        $kunciBaru = filled($hasil->idempotency_key) ? (string) $hasil->idempotency_key : $kunci;
        $percobaanBaru = ! hash_equals($kunci, $kunciBaru);

        $redirect = redirect()
            ->route('pos', ['pembayaran' => $hasil->id, 'percobaan' => $kunciBaru]);
        if ($percobaanBaru) {
            $redirect->with('pos_attempt_rekey', [
                'from' => $kunci,
                'to' => $kunciBaru,
                'payment_id' => (string) $hasil->id,
            ]);
        }

        return $redirect
            ->with('status', filled($hasil->qr_string)
                ? ($percobaanBaru ? 'QRIS baru berhasil dibuat dengan masa berlaku baru.' : 'QRIS siap dipindai.')
                : ($hasil->status === 'pending' ? 'Duitku belum memberikan QRIS. Coba buat ulang beberapa saat lagi.' : 'Status pembayaran sudah berubah.'));
    }

    public function kembali(Request $request, PembayaranDuitkuService $layanan): RedirectResponse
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
