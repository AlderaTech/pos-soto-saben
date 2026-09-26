<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\PembayaranDuitku;
use App\Models\Pengguna;
use App\Models\PesananOnline;
use App\Models\RiwayatStokMenu;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PesananOnlineService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{pesanan: PesananOnline, token: string}
     */
    public function buat(array $data): array
    {
        $token = Str::random(64);

        $pesanan = DB::transaction(function () use ($data, $token): PesananOnline {
            $rincianInput = collect($data['rincian'])
                ->map(fn ($jumlah, $menuId): array => [
                    'menu_id' => (int) $menuId,
                    'jumlah' => (int) $jumlah,
                ])
                ->filter(fn (array $baris): bool => $baris['menu_id'] > 0 && $baris['jumlah'] > 0)
                ->values();

            if ($rincianInput->isEmpty() || $rincianInput->count() !== count($data['rincian'])) {
                throw ValidationException::withMessages([
                    'rincian' => 'Pilih minimal satu menu yang tersedia.',
                ]);
            }

            if ($rincianInput->count() > 30) {
                throw ValidationException::withMessages([
                    'rincian' => 'Keranjang maksimal memuat 30 jenis menu.',
                ]);
            }

            $menuIds = $rincianInput->pluck('menu_id')->unique()->sort()->values();
            $daftarMenu = Menu::query()
                ->with('kategori:id,nama,status_aktif')
                ->whereIn('id', $menuIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0.0;
            foreach ($rincianInput as $baris) {
                /** @var Menu|null $menu */
                $menu = $daftarMenu->get($baris['menu_id']);
                if (! $menu || ! $this->menuPublikAktif($menu)) {
                    throw ValidationException::withMessages([
                        'rincian' => 'Ada menu yang sudah tidak tersedia. Perbarui keranjang lalu coba lagi.',
                    ]);
                }

                if ($menu->stok_menu < $baris['jumlah']) {
                    throw ValidationException::withMessages([
                        'rincian' => "Stok {$menu->nama} tidak cukup. Perbarui keranjang lalu coba lagi.",
                    ]);
                }

                $subtotal += (float) $menu->harga_jual * $baris['jumlah'];
            }

            $pesanan = PesananOnline::query()->create([
                'kode' => $this->kodePesanan(),
                'token_hash' => hash('sha256', $token),
                'nama' => trim($data['nama']),
                'nomor_telepon' => trim($data['nomor_telepon']),
                'email' => strtolower(trim($data['email'])),
                'jadwal_ambil' => CarbonImmutable::parse($data['jadwal_ambil'], config('app.timezone')),
                'catatan' => filled($data['catatan'] ?? null) ? trim($data['catatan']) : null,
                'status' => 'menunggu_verifikasi',
                'subtotal' => $subtotal,
                'total_bayar' => $subtotal,
            ]);

            foreach ($rincianInput as $baris) {
                /** @var Menu $menu */
                $menu = $daftarMenu->get($baris['menu_id']);
                $harga = (float) $menu->harga_jual;
                $pesanan->rincian()->create([
                    'menu_id' => $menu->id,
                    'nama_menu' => $menu->nama,
                    'harga_jual' => $harga,
                    'jumlah' => $baris['jumlah'],
                    'subtotal' => $harga * $baris['jumlah'],
                ]);
            }

            return $pesanan->load('rincian');
        });

        return ['pesanan' => $pesanan, 'token' => $token];
    }

    public function terima(int $id, Pengguna $kasir): PesananOnline
    {
        return DB::transaction(function () use ($id, $kasir): PesananOnline {
            $pesanan = PesananOnline::query()->with('rincian')->lockForUpdate()->findOrFail($id);
            if ($pesanan->status === 'diterima') {
                return $pesanan;
            }
            if ($pesanan->status !== 'menunggu_verifikasi') {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan ini tidak lagi menunggu verifikasi kasir.',
                ]);
            }
            if ($pesanan->jadwal_ambil->lte(now())) {
                throw ValidationException::withMessages([
                    'jadwal_ambil' => 'Jadwal ambil sudah lewat. Tolak pesanan ini dan minta customer membuat pesanan baru.',
                ]);
            }

            $menuIds = $pesanan->rincian->pluck('menu_id')->filter()->unique()->sort()->values();
            $daftarMenu = Menu::query()
                ->with('kategori:id,nama,status_aktif')
                ->whereIn('id', $menuIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($pesanan->rincian as $rincian) {
                /** @var Menu|null $menu */
                $menu = $daftarMenu->get($rincian->menu_id);
                if (! $menu || ! $this->menuPublikAktif($menu)) {
                    throw ValidationException::withMessages([
                        'pesanan' => "Menu {$rincian->nama_menu} sudah tidak tersedia. Tolak pesanan dan hubungi customer.",
                    ]);
                }
                if ($menu->stok_menu < $rincian->jumlah) {
                    throw ValidationException::withMessages([
                        'pesanan' => "Stok {$menu->nama} tidak cukup untuk menerima pesanan ini.",
                    ]);
                }
            }

            foreach ($pesanan->rincian as $rincian) {
                /** @var Menu $menu */
                $menu = $daftarMenu->get($rincian->menu_id);
                $stokSebelum = $menu->stok_menu;
                $menu->decrement('stok_menu', $rincian->jumlah);
                RiwayatStokMenu::query()->create([
                    'menu_id' => $menu->id,
                    'pengguna_id' => $kasir->id,
                    'tipe_pergerakan' => 'keluar',
                    'jumlah' => $rincian->jumlah,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSebelum - $rincian->jumlah,
                    'keterangan' => "Reservasi {$pesanan->kode}",
                ]);
            }

            $pesanan->update([
                'status' => 'diterima',
                'diterima_oleh' => $kasir->id,
                'diterima_pada' => now(),
                'kedaluwarsa_pada' => $pesanan->jadwal_ambil->copy()->addMinutes(30),
            ]);

            return $pesanan->refresh()->load('rincian');
        });
    }

    public function tolak(int $id, ?string $alasan = null): PesananOnline
    {
        return DB::transaction(function () use ($id, $alasan): PesananOnline {
            $pesanan = PesananOnline::query()->lockForUpdate()->findOrFail($id);
            if ($pesanan->status === 'ditolak') {
                return $pesanan;
            }
            if ($pesanan->status !== 'menunggu_verifikasi') {
                throw ValidationException::withMessages([
                    'pesanan' => 'Hanya pesanan yang menunggu verifikasi yang dapat ditolak.',
                ]);
            }

            $pesanan->update([
                'status' => 'ditolak',
                'alasan_penolakan' => filled($alasan) ? trim($alasan) : null,
            ]);

            return $pesanan->refresh();
        });
    }

    public function batalkan(int $id, Pengguna $kasir, ?string $alasan = null): PesananOnline
    {
        return DB::transaction(function () use ($id, $kasir, $alasan): PesananOnline {
            $pesanan = PesananOnline::query()->with('rincian')->lockForUpdate()->findOrFail($id);
            if ($pesanan->status === 'dibatalkan') {
                return $pesanan;
            }
            if ($pesanan->status !== 'diterima') {
                throw ValidationException::withMessages([
                    'pesanan' => 'Hanya pesanan yang diterima dan belum dibayar yang dapat dibatalkan.',
                ]);
            }

            if (PembayaranDuitku::query()->where('pesanan_online_id', $pesanan->id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan memiliki pembayaran online yang masih menunggu. Tunggu status pembayaran sebelum membatalkan.',
                ]);
            }

            $this->lepaskanStok($pesanan, $kasir);
            $pesanan->update([
                'status' => 'dibatalkan',
                'alasan_penolakan' => filled($alasan) ? trim($alasan) : 'Dibatalkan oleh kasir.',
            ]);

            return $pesanan->refresh()->load('rincian');
        });
    }

    public function kedaluwarsakan(): int
    {
        $jumlah = 0;
        $ids = PesananOnline::query()
            ->where('status', 'diterima')
            ->whereNotNull('kedaluwarsa_pada')
            ->where('kedaluwarsa_pada', '<=', now())
            ->whereDoesntHave('pembayaranDuitku', fn ($payment) => $payment->where('status', 'pending'))
            ->orderBy('kedaluwarsa_pada')
            ->limit(200)
            ->pluck('id');

        foreach ($ids as $id) {
            $berhasil = $this->kedaluwarsakanSatu((int) $id);
            $jumlah += (int) $berhasil;
        }

        $idPesananMenunggu = PesananOnline::query()
            ->where('status', 'menunggu_verifikasi')
            ->where('jadwal_ambil', '<=', now())
            ->limit(200)
            ->pluck('id');

        if ($idPesananMenunggu->isNotEmpty()) {
            $jumlah += PesananOnline::query()
                ->whereIn('id', $idPesananMenunggu)
                ->where('status', 'menunggu_verifikasi')
                ->update(['status' => 'kedaluwarsa']);
        }

        return $jumlah;
    }

    public function kedaluwarsakanSatu(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $pesanan = PesananOnline::query()->with('rincian')->lockForUpdate()->find($id);
            if (! $pesanan) {
                return false;
            }

            if ($pesanan->status === 'menunggu_verifikasi' && $pesanan->jadwal_ambil?->lte(now())) {
                $pesanan->update(['status' => 'kedaluwarsa']);

                return true;
            }

            if ($pesanan->status !== 'diterima' || $pesanan->kedaluwarsa_pada?->gt(now())) {
                return false;
            }

            if (PembayaranDuitku::query()->where('pesanan_online_id', $pesanan->id)->where('status', 'pending')->exists()) {
                return false;
            }

            $this->lepaskanStok($pesanan, null);
            $pesanan->update(['status' => 'kedaluwarsa']);

            return true;
        });
    }

    private function lepaskanStok(PesananOnline $pesanan, ?Pengguna $kasir): void
    {
        $menuIds = $pesanan->rincian->pluck('menu_id')->filter()->unique()->sort()->values();
        /** @var Collection<int, Menu> $daftarMenu */
        $daftarMenu = Menu::query()
            ->whereIn('id', $menuIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($pesanan->rincian as $rincian) {
            /** @var Menu|null $menu */
            $menu = $daftarMenu->get($rincian->menu_id);
            if (! $menu) {
                throw ValidationException::withMessages([
                    'pesanan' => "Menu {$rincian->nama_menu} tidak ditemukan; stok reservasi tidak dapat dipulihkan.",
                ]);
            }

            $stokSebelum = $menu->stok_menu;
            $menu->increment('stok_menu', $rincian->jumlah);
            RiwayatStokMenu::query()->create([
                'menu_id' => $menu->id,
                'pengguna_id' => $kasir?->id,
                'tipe_pergerakan' => 'pembatalan',
                'jumlah' => $rincian->jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSebelum + $rincian->jumlah,
                'keterangan' => "Pelepasan reservasi {$pesanan->kode}",
            ]);
        }
    }

    private function menuPublikAktif(Menu $menu): bool
    {
        return $menu->status_aktif && ($menu->kategori_menu_id === null || $menu->kategori?->status_aktif === true);
    }

    private function kodePesanan(): string
    {
        do {
            $kode = 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (PesananOnline::query()->where('kode', $kode)->exists());

        return $kode;
    }
}
