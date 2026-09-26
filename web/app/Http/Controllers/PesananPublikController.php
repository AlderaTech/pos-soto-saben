<?php

namespace App\Http\Controllers;

use App\Services\PesananOnlineService;
use App\Services\PembayaranDuitkuService;
use App\Services\StrukService;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PesananOnline;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class PesananPublikController extends Controller
{
    public function katalog(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:120'],
            'kategori' => ['nullable', 'integer', 'min:1'],
            'halaman' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Menu::query()
            ->with('kategori:id,nama')
            ->select(['id', 'kategori_menu_id', 'nama', 'deskripsi', 'gambar_menu', 'harga_jual', 'stok_menu'])
            ->where('status_aktif', true)
            ->where(function ($query): void {
                $query
                    ->whereNull('kategori_menu_id')
                    ->orWhereHas('kategori', fn ($kategori) => $kategori->where('status_aktif', true));
            });

        if (($filter['cari'] ?? '') !== '') {
            $kataKunci = trim($filter['cari']);
            $query->where(function ($query) use ($kataKunci): void {
                $query
                    ->where('nama', 'like', '%'.$kataKunci.'%')
                    ->orWhere('deskripsi', 'like', '%'.$kataKunci.'%');
            });
        }

        if (! empty($filter['kategori'])) {
            $query->where('kategori_menu_id', $filter['kategori']);
        }

        $kategoriAktif = (int) ($filter['kategori'] ?? 0);

        return view('public.pesan', [
            'daftarMenu' => $query
                ->orderBy('nama')
                ->orderBy('id')
                ->paginate(12, ['*'], 'halaman')
                ->withQueryString()
                ->through(function (Menu $menu): Menu {
                    $menu->setAttribute('tersedia', $menu->stok_menu > 0);

                    return $menu;
                }),
            'daftarKategori' => KategoriMenu::query()
                ->where('status_aktif', true)
                ->whereHas('menu', fn ($menu) => $menu->where('status_aktif', true))
                ->orderBy('nama')
                ->get(['id', 'nama']),
            'kategoriAktif' => $kategoriAktif,
            'cari' => $filter['cari'] ?? '',
            'jadwalDefault' => now()->addMinutes(30)->format('Y-m-d\TH:i'),
        ]);
    }

    public function buat(Request $request, PesananOnlineService $layananPesananOnline): RedirectResponse
    {
        if ($request->filled('website')) {
            return back()->with('status', 'Jika pesanan sudah dikirim, tautan status akan ditampilkan.');
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nomor_telepon' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'max:50'],
            'jadwal_ambil' => ['required', 'date_format:Y-m-d\\TH:i', 'after:now', 'before:7 days'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'rincian' => ['required', 'array', 'min:1', 'max:60'],
            'rincian.*' => ['required', 'integer', 'min:0', 'max:50'],
        ], [
            'rincian.required' => 'Pilih minimal satu menu sebelum mengirim pesanan.',
            'rincian.min' => 'Pilih minimal satu menu sebelum mengirim pesanan.',
            'jadwal_ambil.after' => 'Jadwal ambil harus lebih dari sekarang.',
            'jadwal_ambil.before' => 'Jadwal ambil maksimal tujuh hari dari sekarang.',
        ]);

        $data['rincian'] = collect($data['rincian'])
            ->map(fn ($jumlah): int => (int) $jumlah)
            ->filter(fn (int $jumlah): bool => $jumlah > 0)
            ->all();

        if ($data['rincian'] === []) {
            throw ValidationException::withMessages([
                'rincian' => 'Pilih minimal satu menu sebelum mengirim pesanan.',
            ]);
        }

        if (count($data['rincian']) > 30) {
            throw ValidationException::withMessages([
                'rincian' => 'Keranjang maksimal memuat 30 jenis menu. Hapus sebagian menu lalu coba lagi.',
            ]);
        }

        $jadwalAmbil = CarbonImmutable::parse($data['jadwal_ambil'], config('app.timezone'));
        if ($jadwalAmbil->lt(now()->addMinutes(15))) {
            throw ValidationException::withMessages([
                'jadwal_ambil' => 'Jadwalkan pengambilan minimal 15 menit dari sekarang.',
            ]);
        }

        $hasil = $layananPesananOnline->buat($data);
        $pathStatus = route('pesanan.status', ['token' => $hasil['token']], false);
        $urlStatus = rtrim((string) config('app.url'), '/').$pathStatus;

        return redirect()->to($urlStatus)->with('status', 'Pesanan terkirim. Simpan tautan ini untuk melihat konfirmasi kasir.');
    }

    public function status(
        string $token,
        PesananOnlineService $layananPesananOnline,
        PembayaranDuitkuService $layananPembayaranDuitku,
    ): Response
    {
        $pesanan = PesananOnline::query()
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();

        if (($pesanan->status === 'menunggu_verifikasi' && $pesanan->jadwal_ambil?->lte(now()))
            || ($pesanan->status === 'diterima' && $pesanan->kedaluwarsa_pada?->lte(now()))) {
            $layananPesananOnline->kedaluwarsakanSatu($pesanan->id);
            $pesanan->refresh();
        }

        $pembayaranAktif = $layananPembayaranDuitku->pembayaranAktifUntukPesanan($pesanan);
        if ($pembayaranAktif) {
            $pembayaranAktif = (object) [
                'status' => $pembayaranAktif->status,
                'kedaluwarsa_pada' => $pembayaranAktif->expires_at,
                'payment_url' => $pembayaranAktif->payment_url,
            ];
        }
        $pesanan->refresh()->load('rincian');
        $dapatBayarOnline = $pesanan->status === 'diterima'
            && $pesanan->kedaluwarsa_pada?->gt(now())
            && $pesanan->transaksi_id === null
            && $pembayaranAktif === null;

        return response()->view('public.pesanan-status', [
            'pesanan' => $pesanan,
            'pembayaranAktif' => $pembayaranAktif,
            'dapatBayarOnline' => $dapatBayarOnline,
            'urlStruk' => $pesanan->status === 'selesai'
                ? route('pesanan.struk', ['token' => $token])
                : null,
        ])->withHeaders($this->headerPrivat());
    }

    public function bayarOnline(string $token, PembayaranDuitkuService $layananPembayaranDuitku): RedirectResponse
    {
        $pembayaran = $layananPembayaranDuitku->buatAtauGunakanPop($token);
        if (filled($pembayaran->payment_url)) {
            return redirect()->away($pembayaran->payment_url);
        }

        return redirect()
            ->route('pesanan.status', ['token' => $token])
            ->with('status', 'Pembayaran sedang diproses. Muat ulang status sebentar lagi sebelum mencoba kembali.');
    }

    public function struk(string $token, StrukService $layananStruk)
    {
        $pesanan = PesananOnline::query()
            ->with('transaksi.rincian')
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();

        if ($pesanan->status !== 'selesai' || ! $pesanan->transaksi) {
            abort(404);
        }

        return $layananStruk->unduh($pesanan->transaksi, $pesanan->nama)->withHeaders($this->headerPrivat());
    }

    /** @return array<string, string> */
    private function headerPrivat(): array
    {
        return [
            'Cache-Control' => 'private, no-store, no-cache, max-age=0',
            'Pragma' => 'no-cache',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ];
    }
}
