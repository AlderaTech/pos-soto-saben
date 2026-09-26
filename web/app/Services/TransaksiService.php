<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\PembayaranDuitku;
use App\Models\PemakaianBahan;
use App\Models\Pengguna;
use App\Models\PesananOnline;
use App\Models\RincianTransaksi;
use App\Models\RiwayatStokMenu;
use App\Models\Transaksi;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransaksiService
{
    /**
     * @param  array<int, array{menu_id:int,jumlah:int}>  $rincian
     */
    public function buat(
        array $rincian,
        float $uangDiterima,
        string $metodePembayaran,
        float $diskon,
        Pengguna $pengguna,
        string $idempotencyKey,
        ?string $catatan = null,
        bool $izinkanPembayaranMenunggu = false,
    ): Transaksi {
        if (! preg_match('/\A[a-f0-9]{32}\z/', $idempotencyKey)) {
            throw ValidationException::withMessages(['idempotency_key' => 'Kunci idempotensi harus berupa 32 karakter heksadesimal lowercase.']);
        }
        if ($metodePembayaran !== 'tunai') {
            throw ValidationException::withMessages(['metode_pembayaran' => 'Transaksi langsung di kasir hanya mendukung pembayaran tunai.']);
        }

        $requestHash = $this->hashPermintaanTransaksi($rincian, $uangDiterima, $metodePembayaran, $diskon, $catatan);

        try {
            return DB::transaction(function () use ($rincian, $uangDiterima, $metodePembayaran, $diskon, $pengguna, $catatan, $idempotencyKey, $requestHash, $izinkanPembayaranMenunggu): Transaksi {
                if ($pengguna && $metodePembayaran === 'tunai') {
                    // Serialize payment-method changes against pending digital checkout attempts.
                    Pengguna::query()->lockForUpdate()->findOrFail($pengguna->id);
                }

                $existing = Transaksi::query()
                    ->where('pengguna_id', $pengguna->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return $this->transaksiIdempotenYangSama($existing, $requestHash);
                }

                if (! $izinkanPembayaranMenunggu && $pengguna && $metodePembayaran === 'tunai') {
                    $pembayaranDigitalMenunggu = PembayaranDuitku::query()
                        ->where('status', 'pending')
                        ->where('jenis', 'transaksi')
                        ->whereHas('transaksi', fn ($query) => $query->where('pengguna_id', $pengguna->id))
                        ->orderBy('id')
                        ->first(['id']);
                    if ($pembayaranDigitalMenunggu) {
                        throw new KonflikPembayaranQrisKasir((int) $pembayaranDigitalMenunggu->id);
                    }
                }

                $barisValid = collect($rincian)
                    ->map(fn (array $baris) => [
                        'menu_id' => (int) $baris['menu_id'],
                        'jumlah' => (int) $baris['jumlah'],
                    ])
                    ->filter(fn (array $baris) => $baris['menu_id'] > 0 && $baris['jumlah'] > 0)
                    ->groupBy('menu_id')
                    ->map(fn ($barisMenu, $menuId) => [
                        'menu_id' => (int) $menuId,
                        'jumlah' => (int) $barisMenu->sum('jumlah'),
                    ])
                    ->values();

                if ($barisValid->isEmpty()) {
                    throw ValidationException::withMessages([
                        'rincian' => 'Minimal satu menu harus dipilih.',
                    ]);
                }

                $menuIds = $barisValid->pluck('menu_id')->all();
                $daftarMenu = Menu::query()
                    ->with('resep.bahan')
                    ->whereIn('id', $menuIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $subtotal = 0;
                foreach ($barisValid as $baris) {
                    $menu = $daftarMenu->get($baris['menu_id']);

                    if (! $menu || ! $menu->status_aktif) {
                        throw ValidationException::withMessages([
                            'rincian' => 'Menu yang dipilih tidak tersedia.',
                        ]);
                    }

                    if ($menu->stok_menu < $baris['jumlah']) {
                        throw ValidationException::withMessages([
                            'rincian' => "Stok {$menu->nama} tidak cukup.",
                        ]);
                    }

                    $subtotal += (float) $menu->harga_jual * $baris['jumlah'];
                }

                $totalBayar = max($subtotal - $diskon, 0);

                if ($uangDiterima < $totalBayar) {
                    throw ValidationException::withMessages([
                        'uang_diterima' => 'Uang diterima kurang dari total bayar.',
                    ]);
                }

                $transaksi = Transaksi::query()->create([
                    'kode_transaksi' => $this->kodeTransaksi(),
                    'pengguna_id' => $pengguna?->id,
                    'nama_kasir' => $pengguna?->nama ?? 'Admin',
                    'tanggal_transaksi' => now(),
                    'subtotal' => $subtotal,
                    'diskon' => $diskon,
                    'total_bayar' => $totalBayar,
                    'uang_diterima' => $uangDiterima,
                    'uang_kembali' => $uangDiterima - $totalBayar,
                    'metode_pembayaran' => $metodePembayaran,
                    'status' => 'selesai',
                    'idempotency_key' => $idempotencyKey,
                    'request_hash' => $requestHash,
                    'catatan' => $catatan,
                ]);

                foreach ($barisValid as $baris) {
                    /** @var Menu $menu */
                    $menu = $daftarMenu->get($baris['menu_id']);
                    $stokSebelum = $menu->stok_menu;
                    $menu->decrement('stok_menu', $baris['jumlah']);

                    RiwayatStokMenu::query()->create([
                        'menu_id' => $menu->id,
                        'pengguna_id' => $pengguna?->id,
                        'tipe_pergerakan' => 'keluar',
                        'jumlah' => $baris['jumlah'],
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSebelum - $baris['jumlah'],
                        'keterangan' => "Transaksi {$transaksi->kode_transaksi}",
                    ]);

                    $rincianTransaksi = RincianTransaksi::query()->create([
                        'transaksi_id' => $transaksi->id,
                        'menu_id' => $menu->id,
                        'nama_menu' => $menu->nama,
                        'harga_jual' => $menu->harga_jual,
                        'jumlah' => $baris['jumlah'],
                        'subtotal' => (float) $menu->harga_jual * $baris['jumlah'],
                    ]);

                    foreach ($menu->resep as $resep) {
                        $bahan = $resep->bahan;
                        $jumlahBahan = (float) $resep->jumlah_bahan * $baris['jumlah'];

                        PemakaianBahan::query()->create([
                            'transaksi_id' => $transaksi->id,
                            'rincian_transaksi_id' => $rincianTransaksi->id,
                            'bahan_id' => $bahan->id,
                            'nama_bahan' => $bahan->nama,
                            'jumlah_bahan' => $jumlahBahan,
                            'satuan' => $bahan->satuan,
                        ]);
                    }
                }

                return $transaksi->load('rincian', 'pemakaianBahan');
            }, 5);
        } catch (QueryException $exception) {
            // A simultaneous insert can win the unique key after both requests pass their initial lookup.
            $existing = Transaksi::query()
                ->where('pengguna_id', $pengguna->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if (! $existing) {
                throw $exception;
            }

            return $this->transaksiIdempotenYangSama($existing, $requestHash);
        }
    }

    private function transaksiIdempotenYangSama(Transaksi $transaksi, ?string $requestHash): Transaksi
    {
        if ($requestHash === null || ! hash_equals((string) $transaksi->request_hash, $requestHash)) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Kunci idempotensi ini sudah digunakan untuk data transaksi yang berbeda.',
            ]);
        }

        return $transaksi->load('rincian', 'pemakaianBahan');
    }

    /** @param array<int, array{menu_id:int|string,jumlah:int|string}> $rincian */
    private function hashPermintaanTransaksi(array $rincian, float $uangDiterima, string $metodePembayaran, float $diskon, ?string $catatan): string
    {
        $rincianKanonik = collect($rincian)
            ->groupBy(fn (array $baris): int => (int) $baris['menu_id'])
            ->map(fn ($baris, $menuId): array => [
                'menu_id' => (int) $menuId,
                'jumlah' => (int) $baris->sum(fn (array $item): int => (int) $item['jumlah']),
            ])
            ->sortKeys()
            ->values()
            ->all();

        return hash('sha256', json_encode([
            'rincian' => $rincianKanonik,
            'uang_diterima' => number_format($uangDiterima, 2, '.', ''),
            'metode_pembayaran' => $metodePembayaran,
            'diskon' => number_format($diskon, 2, '.', ''),
            'catatan' => $catatan,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Membuat transaksi pembayaran digital yang stoknya langsung direservasi, tetapi belum dihitung sebagai penjualan.
     *
     * @param  array<int, array{menu_id:int,jumlah:int}>  $rincian
     */
    public function buatMenungguQris(array $rincian, float $diskon, ?Pengguna $pengguna, ?string $catatan = null): Transaksi
    {
        return $this->buatMenungguPembayaranDigital($rincian, $diskon, $pengguna, $catatan, 'qris');
    }

    /**
     * @param  array<int, array{menu_id:int,jumlah:int}>  $rincian
     */
    public function buatMenungguPembayaranDigital(
        array $rincian,
        float $diskon,
        ?Pengguna $pengguna,
        ?string $catatan = null,
        string $metodePembayaran = 'qris',
    ): Transaksi {
        if (! in_array($metodePembayaran, ['qris', 'duitku'], true)) {
            throw ValidationException::withMessages(['metode_pembayaran' => 'Metode pembayaran digital tidak valid.']);
        }

        return DB::transaction(function () use ($rincian, $diskon, $pengguna, $catatan, $metodePembayaran): Transaksi {
            $barisValid = collect($rincian)
                ->map(fn (array $baris): array => [
                    'menu_id' => (int) $baris['menu_id'],
                    'jumlah' => (int) $baris['jumlah'],
                ])
                ->filter(fn (array $baris): bool => $baris['menu_id'] > 0 && $baris['jumlah'] > 0)
                ->groupBy('menu_id')
                ->map(fn ($barisMenu, $menuId): array => [
                    'menu_id' => (int) $menuId,
                    'jumlah' => (int) $barisMenu->sum('jumlah'),
                ])
                ->values();

            if ($barisValid->isEmpty()) {
                throw ValidationException::withMessages(['rincian' => 'Minimal satu menu harus dipilih.']);
            }

            $daftarMenu = Menu::query()
                ->whereIn('id', $barisValid->pluck('menu_id')->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0.0;
            foreach ($barisValid as $baris) {
                /** @var Menu|null $menu */
                $menu = $daftarMenu->get($baris['menu_id']);
                if (! $menu || ! $menu->status_aktif) {
                    throw ValidationException::withMessages(['rincian' => 'Menu yang dipilih tidak tersedia.']);
                }
                if ($menu->stok_menu < $baris['jumlah']) {
                    throw ValidationException::withMessages(['rincian' => "Stok {$menu->nama} tidak cukup."]);
                }
                $subtotal += (float) $menu->harga_jual * $baris['jumlah'];
            }

            if ($diskon < 0 || $diskon > $subtotal) {
                throw ValidationException::withMessages(['diskon' => 'Diskon tidak valid untuk subtotal transaksi.']);
            }

            $totalBayar = max($subtotal - $diskon, 0);
            if ($totalBayar < 10000 || abs($totalBayar - round($totalBayar)) > 0.00001) {
                throw ValidationException::withMessages(['rincian' => 'Pembayaran digital Duitku minimal Rp10.000 dengan nominal rupiah utuh.']);
            }

            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => $this->kodeTransaksi(),
                'pengguna_id' => $pengguna?->id,
                'nama_kasir' => $pengguna?->nama ?? 'Admin',
                'tanggal_transaksi' => now(),
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total_bayar' => $totalBayar,
                'uang_diterima' => 0,
                'uang_kembali' => 0,
                'metode_pembayaran' => $metodePembayaran,
                'status' => 'menunggu_pembayaran',
                'catatan' => $catatan,
            ]);

            foreach ($barisValid as $baris) {
                /** @var Menu $menu */
                $menu = $daftarMenu->get($baris['menu_id']);
                $stokSebelum = $menu->stok_menu;
                $menu->decrement('stok_menu', $baris['jumlah']);
                RiwayatStokMenu::query()->create([
                    'menu_id' => $menu->id,
                    'pengguna_id' => $pengguna?->id,
                    'tipe_pergerakan' => 'keluar',
                    'jumlah' => $baris['jumlah'],
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSebelum - $baris['jumlah'],
                    'keterangan' => "Reservasi pembayaran digital {$transaksi->kode_transaksi}",
                ]);

                $transaksi->rincian()->create([
                    'menu_id' => $menu->id,
                    'nama_menu' => $menu->nama,
                    'harga_jual' => $menu->harga_jual,
                    'jumlah' => $baris['jumlah'],
                    'subtotal' => (float) $menu->harga_jual * $baris['jumlah'],
                ]);
            }

            return $transaksi->load('rincian');
        }, 5);
    }

    public function selesaikanQrisMenunggu(Transaksi $transaksi): Transaksi
    {
        return $this->selesaikanPembayaranDigitalMenunggu($transaksi);
    }

    public function selesaikanPembayaranDigitalMenunggu(Transaksi $transaksi): Transaksi
    {
        return DB::transaction(function () use ($transaksi): Transaksi {
            $transaksi = Transaksi::query()->with('rincian')->lockForUpdate()->findOrFail($transaksi->id);
            if ($transaksi->status === 'selesai') {
                return $transaksi->load('rincian', 'pemakaianBahan');
            }
            if ($transaksi->status !== 'menunggu_pembayaran') {
                throw ValidationException::withMessages(['transaksi' => 'Transaksi digital sudah tidak menunggu pembayaran.']);
            }

            $this->catatPemakaianBahan($transaksi);
            $transaksi->update([
                'status' => 'selesai',
                'uang_diterima' => $transaksi->total_bayar,
                'uang_kembali' => 0,
            ]);

            return $transaksi->refresh()->load('rincian', 'pemakaianBahan');
        });
    }

    public function buatDariPesananOnline(PesananOnline $pesananOnline, float $uangDiterima, string $metodePembayaran, ?Pengguna $kasir): Transaksi
    {
        if (! in_array($metodePembayaran, ['tunai', 'qris', 'duitku'], true)) {
            throw ValidationException::withMessages(['metode_pembayaran' => 'Pesanan hanya dapat dibayar tunai atau melalui pembayaran digital.']);
        }

        return DB::transaction(function () use ($pesananOnline, $uangDiterima, $metodePembayaran, $kasir): Transaksi {
            $pesanan = PesananOnline::query()
                ->with('rincian', 'transaksi.rincian')
                ->lockForUpdate()
                ->findOrFail($pesananOnline->id);

            if ($pesanan->transaksi_id && $pesanan->transaksi) {
                return $pesanan->transaksi;
            }

            if ($pesanan->status !== 'diterima') {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan belum diterima kasir atau sudah selesai diproses.',
                ]);
            }

            if ($metodePembayaran === 'tunai'
                && PembayaranDuitku::query()->where('pesanan_online_id', $pesanan->id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan memiliki pembayaran Duitku yang masih menunggu. Tunggu status pembayaran sebelum mencatat metode lain.',
                ]);
            }

            if ($pesanan->kedaluwarsa_pada?->lte(now())) {
                $metodeDuitku = match ($metodePembayaran) {
                    'qris' => 'qris',
                    'duitku' => 'pop',
                    default => null,
                };
                $masihAdaPembayaranDuitkuAktif = $metodeDuitku !== null
                    && PembayaranDuitku::query()
                        ->where('pesanan_online_id', $pesanan->id)
                        ->where('metode', $metodeDuitku)
                        ->where('status', 'pending')
                        ->exists();

                if (! $masihAdaPembayaranDuitkuAktif) {
                    throw ValidationException::withMessages([
                        'pesanan' => 'Waktu pengambilan sudah lewat. Stok reservasi akan dilepas dan pesanan tidak dapat dibayar.',
                    ]);
                }
            }

            $totalBayar = (float) $pesanan->total_bayar;
            if ($uangDiterima < $totalBayar) {
                throw ValidationException::withMessages([
                    'uang_diterima' => 'Uang diterima kurang dari total pesanan.',
                ]);
            }

            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => $this->kodeTransaksi(),
                'pengguna_id' => $kasir?->id,
                'nama_kasir' => $kasir?->nama ?? 'Pembayaran Duitku',
                'tanggal_transaksi' => now(),
                'subtotal' => $pesanan->subtotal,
                'diskon' => 0,
                'total_bayar' => $totalBayar,
                'uang_diterima' => $uangDiterima,
                'uang_kembali' => $uangDiterima - $totalBayar,
                'metode_pembayaran' => $metodePembayaran,
                'status' => 'selesai',
                'catatan' => $pesanan->catatan,
            ]);

            $menuIds = $pesanan->rincian->pluck('menu_id')->filter()->unique()->values();
            $daftarMenu = Menu::query()
                ->with('resep.bahan')
                ->whereIn('id', $menuIds)
                ->get()
                ->keyBy('id');

            foreach ($pesanan->rincian as $item) {
                $rincianTransaksi = RincianTransaksi::query()->create([
                    'transaksi_id' => $transaksi->id,
                    'menu_id' => $item->menu_id,
                    'nama_menu' => $item->nama_menu,
                    'harga_jual' => $item->harga_jual,
                    'jumlah' => $item->jumlah,
                    'subtotal' => $item->subtotal,
                ]);

                /** @var Menu|null $menu */
                $menu = $daftarMenu->get($item->menu_id);
                foreach ($menu?->resep ?? [] as $resep) {
                    $bahan = $resep->bahan;
                    if (! $bahan) {
                        continue;
                    }

                    PemakaianBahan::query()->create([
                        'transaksi_id' => $transaksi->id,
                        'rincian_transaksi_id' => $rincianTransaksi->id,
                        'bahan_id' => $bahan->id,
                        'nama_bahan' => $bahan->nama,
                        'jumlah_bahan' => (float) $resep->jumlah_bahan * $item->jumlah,
                        'satuan' => $bahan->satuan,
                    ]);
                }
            }

            $pesanan->update([
                'status' => 'selesai',
                'transaksi_id' => $transaksi->id,
            ]);

            return $transaksi->load('rincian', 'pemakaianBahan');
        }, 5);
    }

    public function batalkan(Transaksi $transaksi, ?Pengguna $pengguna, string $alasan): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $pengguna, $alasan): Transaksi {
            $transaksi = Transaksi::query()->with('rincian', 'pemakaianBahan')->lockForUpdate()->findOrFail($transaksi->id);

            if ($transaksi->status === 'dibatalkan') {
                return $transaksi;
            }

            $idPesananOnline = PesananOnline::query()->where('transaksi_id', $transaksi->id)->value('id');
            $statusPembayaran = PembayaranDuitku::query()
                ->where(function ($query) use ($transaksi, $idPesananOnline): void {
                    $query->where('transaksi_id', $transaksi->id);
                    if ($idPesananOnline) {
                        $query->orWhere('pesanan_online_id', $idPesananOnline);
                    }
                })
                ->pluck('status');

            if ($statusPembayaran->contains('paid')) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Pembayaran digital sudah berhasil. Proses pengembalian dana melalui Duitku sebelum membatalkan transaksi ini.',
                ]);
            }

            if ($statusPembayaran->contains('pending')) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Transaksi memiliki pembayaran digital yang masih dapat dibayar. Tunggu status gagal atau kedaluwarsa sebelum membatalkan.',
                ]);
            }

            foreach ($transaksi->rincian as $rincian) {
                if (! $rincian->menu_id) {
                    continue;
                }

                $menu = Menu::query()->lockForUpdate()->find($rincian->menu_id);
                if ($menu) {
                    $stokSebelum = $menu->stok_menu;
                    $menu->increment('stok_menu', $rincian->jumlah);
                    RiwayatStokMenu::query()->create([
                        'menu_id' => $menu->id,
                        'pengguna_id' => $pengguna?->id,
                        'tipe_pergerakan' => 'pembatalan',
                        'jumlah' => $rincian->jumlah,
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSebelum + $rincian->jumlah,
                        'keterangan' => "Pembatalan {$transaksi->kode_transaksi}",
                    ]);
                }
            }

            $transaksi->update([
                'status' => 'dibatalkan',
                'dibatalkan_oleh' => $pengguna?->id,
                'dibatalkan_pada' => now(),
                'alasan_pembatalan' => $alasan,
            ]);

            return $transaksi->refresh()->load('rincian', 'pemakaianBahan');
        });
    }

    private function catatPemakaianBahan(Transaksi $transaksi): void
    {
        if ($transaksi->pemakaianBahan()->exists()) {
            return;
        }

        $transaksi->loadMissing('rincian');
        $menuIds = $transaksi->rincian->pluck('menu_id')->filter()->unique()->values();
        $daftarMenu = Menu::query()->with('resep.bahan')->whereIn('id', $menuIds)->get()->keyBy('id');

        foreach ($transaksi->rincian as $rincian) {
            /** @var Menu|null $menu */
            $menu = $daftarMenu->get($rincian->menu_id);
            foreach ($menu?->resep ?? [] as $resep) {
                $bahan = $resep->bahan;
                if (! $bahan) {
                    continue;
                }

                PemakaianBahan::query()->create([
                    'transaksi_id' => $transaksi->id,
                    'rincian_transaksi_id' => $rincian->id,
                    'bahan_id' => $bahan->id,
                    'nama_bahan' => $bahan->nama,
                    'jumlah_bahan' => (float) $resep->jumlah_bahan * $rincian->jumlah,
                    'satuan' => $bahan->satuan,
                ]);
            }
        }
    }

    private function kodeTransaksi(): string
    {
        $awalHariIni = today()->startOfDay();
        $awalBesok = $awalHariIni->copy()->addDay();
        $urutan = Transaksi::query()
            ->where('tanggal_transaksi', '>=', $awalHariIni)
            ->where('tanggal_transaksi', '<', $awalBesok)
            ->lockForUpdate()
            ->count() + 1;

        return 'TRX-'.now()->format('Ymd').'-'.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}
