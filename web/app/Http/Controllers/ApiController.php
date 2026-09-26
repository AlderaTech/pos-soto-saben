<?php

namespace App\Http\Controllers;

use App\Services\TransaksiService;
use App\Services\PembayaranDuitkuService;
use App\Services\KonflikPembayaranQrisKasir;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ApiController extends Controller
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

    public function menu(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:120'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategori_menu,id'],
            'ids' => ['sometimes', 'array', 'max:50'],
            'ids.*' => ['integer', 'min:1'],
        ]);
        $perPage = (int) ($filter['per_page'] ?? 50);
        $page = (int) ($filter['page'] ?? 1);
        $query = Menu::query()
            ->with('kategori:id,nama')
            ->where('status_aktif', true);

        $categories = KategoriMenu::query()
            ->where('status_aktif', true)
            ->whereHas('menu', fn ($menu) => $menu->where('status_aktif', true))
            ->orderBy('nama')
            ->get(['id', 'nama']);

        if (array_key_exists('ids', $filter)) {
            $menus = $query
                ->whereIn('id', $filter['ids'])
                ->orderBy('nama')
                ->orderBy('id')
                ->get();

            return response()->json([
                'data' => $menus,
                'meta' => [
                    'current_page' => 1,
                    'per_page' => max(1, $menus->count()),
                    'has_more' => false,
                ],
                'categories' => $categories,
            ]);
        }

        if (($filter['search'] ?? '') !== '') {
            $query->where(function ($query) use ($filter): void {
                $query
                    ->where('nama', 'like', '%'.$filter['search'].'%')
                    ->orWhereHas('kategori', fn ($kategori) => $kategori->where('nama', 'like', '%'.$filter['search'].'%'));
            });
        }

        if (! empty($filter['kategori_id'])) {
            $query->where('kategori_menu_id', $filter['kategori_id']);
        }

        $menus = $query
            ->orderBy('nama')
            ->orderBy('id')
            ->simplePaginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $menus->items(),
            'meta' => [
                'current_page' => $menus->currentPage(),
                'per_page' => $menus->perPage(),
                'has_more' => $menus->hasMorePages(),
            ],
            'categories' => $categories,
        ]);
    }

    public function transaksi(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'cari' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['semua', 'selesai', 'dibatalkan', 'menunggu_pembayaran'])],
        ]);
        $perPage = (int) ($filter['per_page'] ?? 25);
        $page = (int) ($filter['page'] ?? 1);
        $query = Transaksi::query()
            ->select([
                'id',
                'kode_transaksi',
                'pengguna_id',
                'nama_kasir',
                'tanggal_transaksi',
                'subtotal',
                'diskon',
                'total_bayar',
                'uang_diterima',
                'uang_kembali',
                'metode_pembayaran',
                'status',
                'alasan_pembatalan',
                'catatan',
            ])
            ->where('pengguna_id', $request->user()->id);

        if (($filter['cari'] ?? '') !== '') {
            $query->where(function ($query) use ($filter): void {
                $query
                    ->where('kode_transaksi', 'like', '%'.$filter['cari'].'%')
                    ->orWhere('catatan', 'like', '%'.$filter['cari'].'%');
            });
        }

        if (in_array($filter['status'] ?? 'semua', ['selesai', 'dibatalkan', 'menunggu_pembayaran'], true)) {
            $query->where('status', $filter['status']);
        }

        $transaksi = $query
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->simplePaginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $transaksi->items(),
            'meta' => [
                'current_page' => $transaksi->currentPage(),
                'per_page' => $transaksi->perPage(),
                'has_more' => $transaksi->hasMorePages(),
            ],
        ]);
    }

    public function simpanTransaksi(Request $request, TransaksiService $layananTransaksi): JsonResponse
    {
        $data = $request->validate([
            'rincian' => ['required', 'array', 'min:1'],
            'rincian.*.menu_id' => ['required', 'integer', 'exists:menu,id'],
            'rincian.*.jumlah' => ['required', 'integer', 'min:1'],
            'uang_diterima' => ['required', 'numeric', 'min:0'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran' => ['required', Rule::in(['tunai'])],
            'catatan' => ['nullable', 'string'],
            'idempotency_key' => ['required', 'regex:/\A[a-f0-9]{32}\z/'],
        ]);

        try {
            $transaksi = $layananTransaksi->buat(
                $data['rincian'],
                (float) $data['uang_diterima'],
                $data['metode_pembayaran'],
                (float) ($data['diskon'] ?? 0),
                $request->user(),
                $data['idempotency_key'],
                $data['catatan'] ?? null,
            );
        } catch (KonflikPembayaranQrisKasir $exception) {
            return response()->json([
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
                'payment_id' => $exception->paymentId,
            ], 409);
        }

        return response()->json([
            'message' => 'Transaksi berhasil disimpan.',
            'data' => $transaksi,
        ], $transaksi->wasRecentlyCreated ? 201 : 200);
    }

    public function simpanTransaksiQris(Request $request, PembayaranDuitkuService $layanan): JsonResponse
    {
        $data = $request->validate([
            'rincian' => ['required', 'array', 'min:1'],
            'rincian.*.menu_id' => ['required', 'integer', 'exists:menu,id'],
            'rincian.*.jumlah' => ['required', 'integer', 'min:1'],
            'uang_diterima' => ['required', 'numeric', 'in:0'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string'],
            'idempotency_key' => ['required', 'regex:/\A[a-f0-9]{32}\z/'],
        ]);

        try {
            $pembayaran = $layanan->buatQrisKasir(
                $data['rincian'],
                (float) ($data['diskon'] ?? 0),
                $request->user(),
                $data['idempotency_key'],
                $data['catatan'] ?? null,
            );
        } catch (KonflikPembayaranQrisKasir $exception) {
            return response()->json([
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
                'payment_id' => $exception->paymentId,
            ], 409);
        }
        $transaksi = $pembayaran->transaksi;

        return response()->json([
            'message' => 'QRIS Duitku dibuat. Transaksi akan selesai setelah pembayaran terkonfirmasi.',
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

    public function simpanTransaksiPop(Request $request, PembayaranDuitkuService $layanan): JsonResponse
    {
        $data = $request->validate([
            'rincian' => ['required', 'array', 'min:1'],
            'rincian.*.menu_id' => ['required', 'integer', 'exists:menu,id'],
            'rincian.*.jumlah' => ['required', 'integer', 'min:1'],
            'uang_diterima' => ['required', 'numeric', 'in:0'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string'],
            'idempotency_key' => ['required', 'regex:/\A[a-f0-9]{32}\z/'],
        ]);

        try {
            $pembayaran = $layanan->buatPopKasir(
                $data['rincian'],
                (float) ($data['diskon'] ?? 0),
                $request->user(),
                $data['idempotency_key'],
                $data['catatan'] ?? null,
            );
        } catch (KonflikPembayaranQrisKasir $exception) {
            return response()->json([
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
                'payment_id' => $exception->paymentId,
            ], 409);
        }

        return response()->json([
            'message' => 'Checkout Duitku dibuat. Transaksi akan selesai setelah pembayaran terkonfirmasi.',
            'data' => [
                'id' => $pembayaran->id,
                'metode' => $pembayaran->metode,
                'status' => $pembayaran->status === 'paid' ? 'success' : $pembayaran->status,
                'merchant_order_id' => $pembayaran->merchant_order_id,
                'reference' => $pembayaran->reference,
                'payment_url' => $pembayaran->payment_url,
                'amount' => (float) $pembayaran->amount,
                'expires_at' => $pembayaran->expires_at?->toIso8601String(),
                'transaksi' => $pembayaran->transaksi ? [
                    'id' => $pembayaran->transaksi->id,
                    'kode_transaksi' => $pembayaran->transaksi->kode_transaksi,
                    'total_bayar' => (float) $pembayaran->transaksi->total_bayar,
                    'status' => $pembayaran->transaksi->status,
                ] : null,
            ],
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
