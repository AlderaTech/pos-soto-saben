<?php

namespace App\Services;

use App\Models\PembayaranDuitku;
use App\Models\PembayaranDuitkuIdempotensi;
use App\Models\Pengguna;
use App\Models\PesananOnline;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PembayaranDuitkuService
{
    public function __construct(
        private readonly DuitkuClient $duitku,
        private readonly TransaksiService $layananTransaksi,
        private readonly PesananOnlineService $layananPesananOnline,
    ) {}

    /**
     * @param  array<int, array{menu_id:int,jumlah:int}>  $rincian
     */
    public function buatQrisKasir(
        array $rincian,
        float $diskon,
        Pengguna $kasir,
        string $idempotencyKey,
        ?string $catatan = null,
    ): PembayaranDuitku
    {
        $this->duitku->pastikanSiap();
            if (! preg_match('/\A[a-f0-9]{32}\z/', $idempotencyKey)) {
            throw ValidationException::withMessages(['idempotency_key' => 'Kunci idempotensi harus berupa 32 karakter heksadesimal lowercase.']);
        }
        $emailKasir = $this->emailKasir($kasir);
        $fingerprint = $this->hashPermintaanQris($rincian, $diskon, $catatan, $kasir->id);
        $menitBerlaku = max(1, min(60, (int) config('services.duitku.qris_expiry_minutes', 10)));
        [$pembayaran, $baru] = DB::transaction(function () use ($rincian, $diskon, $kasir, $catatan, $fingerprint, $menitBerlaku, $idempotencyKey): array {
            // Serialize duplicate submissions from the same cashier, including after the app restarts.
            Pengguna::query()->lockForUpdate()->findOrFail($kasir->id);

            $denganKunci = PembayaranDuitkuIdempotensi::query()
                ->where('kasir_id', $kasir->id)
                ->where('idempotency_key', $idempotencyKey)
                ->with('pembayaran.transaksi.rincian')
                ->lockForUpdate()
                ->first();
            if ($denganKunci) {
                if (! hash_equals((string) $denganKunci->request_hash, $fingerprint)) {
                    throw new KonflikPembayaranQrisKasir(
                        (int) $denganKunci->pembayaran_duitku_id,
                        'idempotency_key_conflict',
                        'Kunci idempotensi ini sudah digunakan untuk keranjang atau detail QRIS yang berbeda.',
                    );
                }

                return [$denganKunci->pembayaran, false];
            }

            $aktif = PembayaranDuitku::query()
                ->where('status', 'pending')
                ->where('jenis', 'transaksi')
                ->whereHas('transaksi', fn ($query) => $query->where('pengguna_id', $kasir->id))
                ->with('transaksi.rincian')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($aktif) {
                if (! hash_equals((string) $aktif->request_hash, $fingerprint)) {
                    throw new KonflikPembayaranQrisKasir((int) $aktif->id);
                }

                if (blank($aktif->idempotency_key)) {
                    $aktif->update([
                        'kasir_id' => $kasir->id,
                        'idempotency_key' => $idempotencyKey,
                    ]);
                }
                PembayaranDuitkuIdempotensi::query()->create([
                    'kasir_id' => $kasir->id,
                    'pembayaran_duitku_id' => $aktif->id,
                    'idempotency_key' => $idempotencyKey,
                    'request_hash' => $fingerprint,
                ]);

                return [$aktif, false];
            }

            $transaksi = $this->layananTransaksi->buatMenungguQris($rincian, $diskon, $kasir, $catatan);
            $this->validasiNominal($transaksi->total_bayar);

            $pembayaran = PembayaranDuitku::query()->create([
                'merchant_order_id' => $this->buatMerchantOrderId(),
                'transaksi_id' => $transaksi->id,
                'kasir_id' => $kasir->id,
                'jenis' => 'transaksi',
                'metode' => 'qris',
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $fingerprint,
                'status' => 'pending',
                'amount' => $transaksi->total_bayar,
                'expires_at' => now()->addMinutes($menitBerlaku),
            ]);
            PembayaranDuitkuIdempotensi::query()->create([
                'kasir_id' => $kasir->id,
                'pembayaran_duitku_id' => $pembayaran->id,
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $fingerprint,
            ]);

            return [$pembayaran, true];
        }, 5);

        if (! $baru) {
            $pembayaran = $this->status($pembayaran);
            if ($pembayaran->status !== 'pending' || filled($pembayaran->qr_string)) {
                return $pembayaran;
            }
        }

        return $this->kirimQrisKasir($pembayaran, $kasir, $emailKasir);
    }

    /**
     * Membuat transaksi kasir dengan halaman checkout Duitku yang menyediakan pilihan kanal pembayaran.
     *
     * @param  array<int, array{menu_id:int,jumlah:int}>  $rincian
     */
    public function buatPopKasir(
        array $rincian,
        float $diskon,
        Pengguna $kasir,
        string $idempotencyKey,
        ?string $catatan = null,
    ): PembayaranDuitku {
        $this->duitku->pastikanSiap();
        if (! preg_match('/\A[a-f0-9]{32}\z/', $idempotencyKey)) {
            throw ValidationException::withMessages(['idempotency_key' => 'Kunci idempotensi harus berupa 32 karakter heksadesimal lowercase.']);
        }

        $emailKasir = $this->emailKasir($kasir);
        $fingerprint = hash('sha256', $this->hashPermintaanQris($rincian, $diskon, $catatan, $kasir->id).'|pop');
        $menitBerlaku = max(1, min(60, (int) config('services.duitku.pop_expiry_minutes', 30)));
        [$pembayaran, $baru] = DB::transaction(function () use ($rincian, $diskon, $kasir, $catatan, $fingerprint, $menitBerlaku, $idempotencyKey): array {
            Pengguna::query()->lockForUpdate()->findOrFail($kasir->id);

            $denganKunci = PembayaranDuitkuIdempotensi::query()
                ->where('kasir_id', $kasir->id)
                ->where('idempotency_key', $idempotencyKey)
                ->with('pembayaran.transaksi.rincian')
                ->lockForUpdate()
                ->first();
            if ($denganKunci) {
                if ($denganKunci->pembayaran?->metode !== 'pop' || ! hash_equals((string) $denganKunci->request_hash, $fingerprint)) {
                    throw new KonflikPembayaranQrisKasir(
                        (int) $denganKunci->pembayaran_duitku_id,
                        'idempotency_key_conflict',
                        'Kunci idempotensi ini sudah digunakan untuk transaksi atau metode pembayaran yang berbeda.',
                    );
                }

                return [$denganKunci->pembayaran, false];
            }

            $transaksi = $this->layananTransaksi->buatMenungguPembayaranDigital(
                $rincian,
                $diskon,
                $kasir,
                $catatan,
                'duitku',
            );
            $this->validasiNominal($transaksi->total_bayar);

            $pembayaran = PembayaranDuitku::query()->create([
                'merchant_order_id' => $this->buatMerchantOrderId(),
                'transaksi_id' => $transaksi->id,
                'kasir_id' => $kasir->id,
                'jenis' => 'transaksi',
                'metode' => 'pop',
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $fingerprint,
                'status' => 'pending',
                'amount' => $transaksi->total_bayar,
                'expires_at' => now()->addMinutes($menitBerlaku),
            ]);
            PembayaranDuitkuIdempotensi::query()->create([
                'kasir_id' => $kasir->id,
                'pembayaran_duitku_id' => $pembayaran->id,
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $fingerprint,
            ]);

            return [$pembayaran, true];
        }, 5);

        if (! $baru) {
            $pembayaran = $this->status($pembayaran);
            if ($pembayaran->status !== 'pending' || filled($pembayaran->payment_url)) {
                return $pembayaran;
            }
        }

        return $this->kirimPopKasir($pembayaran, $kasir, $emailKasir);
    }

    public function buatQrisPesananOnline(int $id, Pengguna $kasir): PembayaranDuitku
    {
        $this->duitku->pastikanSiap();
        [$pesanan, $pembayaran, $baru, $emailPembayaran] = DB::transaction(function () use ($id, $kasir): array {
            $pesanan = PesananOnline::query()->with('rincian')->lockForUpdate()->findOrFail($id);
            $this->pastikanPesananDapatDibayar($pesanan);
            $emailPembayaran = $this->emailPesananAtauKasir($pesanan, $kasir);

            $aktif = PembayaranDuitku::query()
                ->where('pesanan_online_id', $pesanan->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first();
            if ($aktif) {
                if ($aktif->metode !== 'qris') {
                    throw ValidationException::withMessages(['pembayaran' => 'Pesanan memiliki pembayaran Duitku lain yang masih menunggu. Tunggu hingga statusnya selesai sebelum memilih QRIS.']);
                }

                return [$pesanan, $aktif, false, $emailPembayaran];
            }

            $this->validasiNominal($pesanan->total_bayar);
            $menitBerlaku = $this->menitSebelumReservasiHabis($pesanan, (int) config('services.duitku.qris_expiry_minutes', 10));

            $pembayaran = PembayaranDuitku::query()->create([
                'merchant_order_id' => $this->buatMerchantOrderId(),
                'pesanan_online_id' => $pesanan->id,
                'kasir_id' => $kasir->id,
                'jenis' => 'pesanan_online',
                'metode' => 'qris',
                'status' => 'pending',
                'amount' => $pesanan->total_bayar,
                'expires_at' => now()->addMinutes($menitBerlaku),
            ]);

            return [$pesanan, $pembayaran, true, $emailPembayaran];
        });

        if (! $baru) {
            $pembayaran = $this->status($pembayaran);
            if ($pembayaran->status !== 'pending' || filled($pembayaran->qr_string) || filled($pembayaran->payment_url)) {
                return $pembayaran;
            }
        }

        if (filled($pembayaran->qr_string) || filled($pembayaran->payment_url)) {
            return $pembayaran->fresh(['transaksi.rincian']);
        }

        try {
            $hasil = $this->duitku->buatQris([
                'paymentAmount' => (int) round((float) $pesanan->total_bayar),
                'paymentMethod' => (string) config('services.duitku.qris_payment_method', 'SP'),
                'merchantOrderId' => $pembayaran->merchant_order_id,
                'productDetails' => 'Pembayaran '.$pesanan->kode,
                'email' => $emailPembayaran,
                'phoneNumber' => $pesanan->nomor_telepon,
                'customerVaName' => mb_substr($pesanan->nama, 0, 20),
                'callbackUrl' => route('api.duitku.callback'),
                'returnUrl' => route('duitku.kembali', ['merchantOrderId' => $pembayaran->merchant_order_id]),
                'expiryPeriod' => $this->sisaMenit($pembayaran->expires_at),
            ]);
            $this->simpanResponsePembuatan($pembayaran, $hasil, true);
        } catch (DuitkuConnectionException $exception) {
            Log::warning('Duitku online QRIS request outcome is unknown; reusing the same payment attempt.', [
                'payment_id' => $pembayaran->id,
                'merchant_order_id' => $pembayaran->merchant_order_id,
                'message' => $exception->getMessage(),
            ]);
        } catch (DuitkuResponseException $exception) {
            if ($this->penolakanDefinitif($exception)) {
                $pembayaran->update(['status' => 'failed', 'status_checked_at' => now()]);
                throw ValidationException::withMessages(['pembayaran' => 'Duitku belum dapat membuat QRIS untuk pesanan ini. Coba kembali.']);
            }
            $this->logHasilAmbigu($pembayaran, $exception);
        }

        return $pembayaran->fresh(['transaksi.rincian']);
    }

    public function buatPopPesananOnline(int $id, Pengguna $kasir): PembayaranDuitku
    {
        $this->duitku->pastikanSiap();
        [$pesanan, $pembayaran, $baru, $emailPembayaran] = DB::transaction(function () use ($id, $kasir): array {
            $pesanan = PesananOnline::query()->with('rincian')->lockForUpdate()->findOrFail($id);
            $this->pastikanPesananDapatDibayar($pesanan);
            $emailPembayaran = $this->emailPesananAtauKasir($pesanan, $kasir);

            $aktif = PembayaranDuitku::query()
                ->where('pesanan_online_id', $pesanan->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first();
            if ($aktif) {
                if ($aktif->metode !== 'pop') {
                    throw ValidationException::withMessages(['pembayaran' => 'Pesanan memiliki pembayaran QRIS yang masih menunggu. Tunggu statusnya selesai sebelum memulai checkout Duitku.']);
                }

                return [$pesanan, $aktif, false, $emailPembayaran];
            }

            $this->validasiNominal($pesanan->total_bayar);
            $menitBerlaku = $this->menitSebelumReservasiHabis($pesanan, (int) config('services.duitku.pop_expiry_minutes', 30));
            $pembayaran = PembayaranDuitku::query()->create([
                'merchant_order_id' => $this->buatMerchantOrderId(),
                'pesanan_online_id' => $pesanan->id,
                'kasir_id' => $kasir->id,
                'jenis' => 'pesanan_online',
                'metode' => 'pop',
                'status' => 'pending',
                'amount' => $pesanan->total_bayar,
                'expires_at' => now()->addMinutes($menitBerlaku),
            ]);

            return [$pesanan, $pembayaran, true, $emailPembayaran];
        });

        if (! $baru) {
            $pembayaran = $this->status($pembayaran);
            if ($pembayaran->status !== 'pending' || filled($pembayaran->payment_url)) {
                return $pembayaran->fresh(['transaksi.rincian', 'pesananOnline.transaksi']);
            }
        }

        try {
            $jumlahPembayaran = (int) round((float) $pesanan->total_bayar);
            $hasil = $this->duitku->buatPop([
                'paymentAmount' => $jumlahPembayaran,
                'merchantOrderId' => $pembayaran->merchant_order_id,
                'productDetails' => 'Pesanan '.$pesanan->kode.' Soto Saben',
                'additionalParam' => '',
                'merchantUserInfo' => $emailPembayaran,
                'customerVaName' => mb_substr($pesanan->nama, 0, 20),
                'email' => $emailPembayaran,
                'phoneNumber' => $pesanan->nomor_telepon,
                'itemDetails' => [[
                    'name' => mb_substr('Pesanan '.$pesanan->kode, 0, 50),
                    'price' => $jumlahPembayaran,
                    'quantity' => 1,
                ]],
                'callbackUrl' => route('api.duitku.callback'),
                'returnUrl' => route('duitku.kembali', ['merchantOrderId' => $pembayaran->merchant_order_id]),
                'expiryPeriod' => $this->sisaMenit($pembayaran->expires_at),
            ]);
            $this->simpanResponsePembuatan($pembayaran, $hasil, false);
        } catch (DuitkuConnectionException $exception) {
            Log::warning('Duitku POP request outcome is unknown for online order; keep and reuse merchant order id.', [
                'payment_id' => $pembayaran->id,
                'merchant_order_id' => $pembayaran->merchant_order_id,
                'message' => $exception->getMessage(),
            ]);
        } catch (DuitkuResponseException $exception) {
            if ($this->penolakanDefinitif($exception)) {
                $pembayaran->update(['status' => 'failed', 'status_checked_at' => now()]);
                throw ValidationException::withMessages(['pembayaran' => 'Duitku belum dapat membuat halaman pembayaran untuk pesanan ini. Coba kembali.']);
            }
            $this->logHasilAmbigu($pembayaran, $exception);
        }

        return $pembayaran->fresh(['transaksi.rincian', 'pesananOnline.transaksi']);
    }

    public function ulangiQrisKasir(PembayaranDuitku $pembayaran, Pengguna $kasir, string $idempotencyKey): PembayaranDuitku
    {
        $transaksi = $pembayaran->loadMissing('transaksi.rincian')->transaksi;
        if (! $transaksi
            || $pembayaran->jenis !== 'transaksi'
            || $pembayaran->metode !== 'qris'
            || (int) $transaksi->pengguna_id !== (int) $kasir->id
            || ($pembayaran->kasir_id && (int) $pembayaran->kasir_id !== (int) $kasir->id)) {
            throw ValidationException::withMessages(['pembayaran' => 'Pembayaran QRIS tidak dapat dibuat ulang.']);
        }

        $pembayaran = $this->status($pembayaran, true, true, true);
        if ($pembayaran->status === 'paid') {
            return $pembayaran;
        }

        $masaBerlakuHabis = ! $pembayaran->expires_at || $pembayaran->expires_at->lte(now());
        if (filled($pembayaran->qr_string) && ! $masaBerlakuHabis && ! in_array($pembayaran->status, ['failed', 'expired'], true)) {
            return $pembayaran;
        }

        if ($pembayaran->status === 'pending' && $masaBerlakuHabis) {
            throw ValidationException::withMessages(['pembayaran' => 'Masa QR lama sudah lewat, tetapi Duitku masih memproses pembayaran. Periksa status lagi beberapa saat sebelum meminta QR baru.']);
        }

        $rincian = $transaksi->rincian
            ->map(fn ($baris): array => ['menu_id' => (int) $baris->menu_id, 'jumlah' => (int) $baris->jumlah])
            ->all();
        if ($rincian === []) {
            throw ValidationException::withMessages(['pembayaran' => 'Rincian transaksi QRIS tidak ditemukan.']);
        }

        $kunciPercobaan = $idempotencyKey;
        $perluPembayaranBaru = in_array($pembayaran->status, ['failed', 'expired'], true);
        if ($perluPembayaranBaru) {
            $kunciPercobaan = bin2hex(random_bytes(16));
        }

        return $this->buatQrisKasir(
            $rincian,
            (float) $transaksi->diskon,
            $kasir,
            $kunciPercobaan,
            $transaksi->catatan,
        );
    }

    public function buatAtauGunakanPop(string $token): PembayaranDuitku
    {
        $this->duitku->pastikanSiap();
        $pesanan = PesananOnline::query()
            ->with('rincian')
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();

        [$pesanan, $pembayaran, $buatBaru] = DB::transaction(function () use ($pesanan): array {
            $pesanan = PesananOnline::query()->with('rincian')->lockForUpdate()->findOrFail($pesanan->id);
            $this->pastikanPesananDapatDibayar($pesanan);
            if (blank($pesanan->email) || mb_strlen($pesanan->email) > 50) {
                throw ValidationException::withMessages(['email' => 'Email pelanggan maksimal 50 karakter diperlukan untuk pembayaran online.']);
            }

            $aktif = PembayaranDuitku::query()
                ->where('pesanan_online_id', $pesanan->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first();
            if ($aktif) {
                if ($aktif->metode !== 'pop') {
                    throw ValidationException::withMessages(['pembayaran' => 'Pesanan memiliki pembayaran QRIS kasir yang masih menunggu. Tunggu hingga statusnya selesai sebelum memulai checkout online.']);
                }

                return [$pesanan, $aktif, false];
            }

            $this->validasiNominal($pesanan->total_bayar);
            $menitBerlaku = $this->menitSebelumReservasiHabis($pesanan, (int) config('services.duitku.pop_expiry_minutes', 30));
            $pembayaran = PembayaranDuitku::query()->create([
                'merchant_order_id' => $this->buatMerchantOrderId(),
                'pesanan_online_id' => $pesanan->id,
                'jenis' => 'pesanan_online',
                'metode' => 'pop',
                'status' => 'pending',
                'amount' => $pesanan->total_bayar,
                'expires_at' => now()->addMinutes($menitBerlaku),
            ]);

            return [$pesanan, $pembayaran, true];
        });

        if (! $buatBaru) {
            // Check an ambiguous earlier creation before resubmitting with the same order id.
            $pembayaran = $this->status($pembayaran);
            if ($pembayaran->status !== 'pending' || filled($pembayaran->payment_url)) {
                return $pembayaran->fresh(['transaksi.rincian']);
            }
        }

        try {
            $jumlahPembayaran = (int) round((float) $pesanan->total_bayar);
            $hasil = $this->duitku->buatPop([
                'paymentAmount' => $jumlahPembayaran,
                'merchantOrderId' => $pembayaran->merchant_order_id,
                'productDetails' => 'Pesanan '.$pesanan->kode.' Soto Saben',
                'additionalParam' => '',
                'merchantUserInfo' => $pesanan->email,
                'customerVaName' => mb_substr($pesanan->nama, 0, 20),
                'email' => $pesanan->email,
                'phoneNumber' => $pesanan->nomor_telepon,
                'itemDetails' => [[
                    'name' => mb_substr('Pesanan '.$pesanan->kode, 0, 50),
                    'price' => $jumlahPembayaran,
                    'quantity' => 1,
                ]],
                'callbackUrl' => route('api.duitku.callback'),
                'returnUrl' => route('pesanan.status', ['token' => $token]),
                'expiryPeriod' => $this->sisaMenit($pembayaran->expires_at),
            ]);
            $this->simpanResponsePembuatan($pembayaran, $hasil, false);
        } catch (DuitkuConnectionException $exception) {
            Log::warning('Duitku POP invoice request outcome is unknown; keep and reuse merchant order id.', [
                'payment_id' => $pembayaran->id,
                'merchant_order_id' => $pembayaran->merchant_order_id,
                'message' => $exception->getMessage(),
            ]);
        } catch (DuitkuResponseException $exception) {
            if ($this->penolakanDefinitif($exception)) {
                $pembayaran->update(['status' => 'failed', 'status_checked_at' => now()]);
                throw ValidationException::withMessages(['pembayaran' => 'Duitku belum dapat membuat halaman pembayaran. Coba kembali.']);
            }
            $this->logHasilAmbigu($pembayaran, $exception);
        }

        return $pembayaran->fresh(['transaksi.rincian']);
    }

    /** @param array<string, mixed> $callback */
    public function prosesCallback(array $callback): bool
    {
        $merchantCode = (string) ($callback['merchantCode'] ?? '');
        $amount = (string) ($callback['amount'] ?? '');
        $merchantOrderId = (string) ($callback['merchantOrderId'] ?? '');
        $signature = (string) ($callback['signature'] ?? '');
        if ($merchantOrderId === '' || $amount === '' || $signature === ''
            || ! $this->duitku->signatureCallbackValid($merchantCode, $amount, $merchantOrderId, $signature)) {
            return false;
        }

        $pembayaran = PembayaranDuitku::query()->where('merchant_order_id', $merchantOrderId)->first();
        if (! $pembayaran || abs((float) $amount - (float) $pembayaran->amount) > 0.00001) {
            return false;
        }

        $reference = filled($callback['reference'] ?? null) ? (string) $callback['reference'] : null;
        $paymentCode = filled($callback['paymentCode'] ?? null) ? (string) $callback['paymentCode'] : null;
        $publisherOrderId = filled($callback['publisherOrderId'] ?? null) ? (string) $callback['publisherOrderId'] : null;
        $statusProvider = (string) ($callback['resultCode'] ?? '');
        $kodeGagalProvider = $pembayaran->metode === 'pop' ? '02' : '01';

        if ($statusProvider === '00') {
            $this->terapkanStatus($pembayaran, 'paid', $reference, $paymentCode, $publisherOrderId);
        } elseif ($statusProvider === $kodeGagalProvider) {
            $statusTerminal = $pembayaran->expires_at?->lte(now()) ? 'expired' : 'failed';
            $this->terapkanStatus($pembayaran, $statusTerminal, $reference, $paymentCode, $publisherOrderId);
        } else {
            return false;
        }

        return true;
    }

    public function status(
        PembayaranDuitku $pembayaran,
        bool $sinkronkan = true,
        bool $lewatiCooldown = false,
        bool $wajibVerifikasi = false,
        ?Pengguna $penggunaPembatalan = null,
        ?string $alasanPembatalan = null,
    ): PembayaranDuitku
    {
        $pembayaran->refresh();
        $bolehSinkron = $sinkronkan && DB::transaction(function () use ($pembayaran, $lewatiCooldown): bool {
            $terkunci = PembayaranDuitku::query()->lockForUpdate()->find($pembayaran->id);
            if (! $terkunci || $terkunci->status !== 'pending' || ! $this->bolehCekStatus($terkunci, $lewatiCooldown)) {
                return false;
            }

            $terkunci->update(['status_checked_at' => now()]);

            return true;
        });

        if ($bolehSinkron) {
            try {
                $hasil = $this->duitku->statusTransaksi($pembayaran->merchant_order_id);
                $statusKode = (string) ($hasil['statusCode'] ?? '01');
                $status = match ($statusKode) {
                    '00' => 'paid',
                    '02' => $pembayaran->expires_at?->lte(now()) ? 'expired' : 'failed',
                    default => 'pending',
                };
                $this->terapkanStatus(
                    $pembayaran,
                    $status,
                    isset($hasil['reference']) ? (string) $hasil['reference'] : null,
                    isset($hasil['paymentCode']) ? (string) $hasil['paymentCode'] : null,
                    isset($hasil['publisherOrderId']) ? (string) $hasil['publisherOrderId'] : null,
                    $penggunaPembatalan,
                    $alasanPembatalan,
                );
            } catch (Throwable $exception) {
                Log::warning('Tidak dapat memeriksa status pembayaran Duitku.', [
                    'payment_id' => $pembayaran->id,
                    'merchant_order_id' => $pembayaran->merchant_order_id,
                    'message' => $exception->getMessage(),
                ]);
                if ($wajibVerifikasi) {
                    throw ValidationException::withMessages(['pembayaran' => 'Status pembayaran Duitku belum dapat dipastikan. Periksa koneksi lalu coba lagi.']);
                }
            }
        }

        return $pembayaran->fresh(['transaksi.rincian', 'pesananOnline.transaksi.rincian']);
    }

    public function pembayaranAktifUntukPesanan(PesananOnline $pesanan): ?PembayaranDuitku
    {
        $pembayaran = PembayaranDuitku::query()
            ->where('pesanan_online_id', $pesanan->id)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        if (! $pembayaran) {
            return null;
        }

        $pembayaran = $this->status($pembayaran);

        return $pembayaran->status === 'pending' ? $pembayaran : null;
    }

    public function rekonsiliasiKedaluwarsa(): int
    {
        $ids = PembayaranDuitku::query()
            ->where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->orderBy('expires_at')
            ->limit(100)
            ->pluck('id');

        foreach ($ids as $id) {
            $pembayaran = PembayaranDuitku::query()->find($id);
            if ($pembayaran) {
                $this->status($pembayaran);
            }
        }

        return $ids->count();
    }

    /** @return array<string, mixed> */
    public function jsonStatus(PembayaranDuitku $pembayaran): array
    {
        $pembayaran = $this->status($pembayaran);
        $transaksi = $pembayaran->transaksi;
        if (! $transaksi && $pembayaran->pesananOnline) {
            $transaksi = $pembayaran->pesananOnline->transaksi;
        }

        return [
            'id' => $pembayaran->id,
            'metode' => $pembayaran->metode,
            'status' => $pembayaran->status === 'paid' ? 'success' : $pembayaran->status,
            'merchant_order_id' => $pembayaran->merchant_order_id,
            'reference' => $pembayaran->reference,
            'amount' => (float) $pembayaran->amount,
            'qr_string' => $pembayaran->qr_string,
            'payment_url' => $pembayaran->payment_url,
            'expires_at' => $pembayaran->expires_at?->toIso8601String(),
            'transaksi' => $transaksi ? [
                'id' => $transaksi->id,
                'kode_transaksi' => $transaksi->kode_transaksi,
                'total_bayar' => (float) $transaksi->total_bayar,
                'status' => $transaksi->status,
            ] : null,
        ];
    }

    private function kirimQrisKasir(PembayaranDuitku $pembayaran, Pengguna $kasir, string $emailKasir): PembayaranDuitku
    {
        $transaksi = $pembayaran->transaksi;
        if (! $transaksi) {
            throw ValidationException::withMessages(['pembayaran' => 'Transaksi QRIS tidak ditemukan.']);
        }

        try {
            $hasil = $this->duitku->buatQris([
                'paymentAmount' => (int) round((float) $transaksi->total_bayar),
                'paymentMethod' => (string) config('services.duitku.qris_payment_method', 'SP'),
                'merchantOrderId' => $pembayaran->merchant_order_id,
                'productDetails' => 'Pembayaran '.$transaksi->kode_transaksi,
                'email' => $emailKasir,
                'phoneNumber' => '',
                'customerVaName' => mb_substr($kasir->nama, 0, 20),
                'callbackUrl' => route('api.duitku.callback'),
                'returnUrl' => route('duitku.kembali', ['merchantOrderId' => $pembayaran->merchant_order_id]),
                'expiryPeriod' => $this->sisaMenit($pembayaran->expires_at),
            ]);
            $this->simpanResponsePembuatan($pembayaran, $hasil, true);
        } catch (DuitkuConnectionException $exception) {
            Log::warning('Duitku QRIS request outcome is unknown; keep the same payment attempt reserved.', [
                'payment_id' => $pembayaran->id,
                'merchant_order_id' => $pembayaran->merchant_order_id,
                'message' => $exception->getMessage(),
            ]);
        } catch (DuitkuResponseException $exception) {
            if ($this->penolakanDefinitif($exception)) {
                $this->gagalkanPembuatan($pembayaran, 'Duitku menolak pembuatan QRIS.');
                throw ValidationException::withMessages(['pembayaran' => 'Duitku belum dapat membuat QRIS. Pastikan kanal QRIS aktif dan coba kembali.']);
            }
            $this->logHasilAmbigu($pembayaran, $exception);
        }

        return $pembayaran->fresh(['transaksi.rincian']);
    }

    private function kirimPopKasir(PembayaranDuitku $pembayaran, Pengguna $kasir, string $emailKasir): PembayaranDuitku
    {
        $transaksi = $pembayaran->loadMissing('transaksi.rincian')->transaksi;
        if (! $transaksi) {
            throw ValidationException::withMessages(['pembayaran' => 'Transaksi pembayaran digital tidak ditemukan.']);
        }

        try {
            $hasil = $this->duitku->buatPop([
                'paymentAmount' => (int) round((float) $transaksi->total_bayar),
                'merchantOrderId' => $pembayaran->merchant_order_id,
                'productDetails' => 'Pembayaran '.$transaksi->kode_transaksi.' Soto Saben',
                'additionalParam' => '',
                'merchantUserInfo' => $emailKasir,
                'customerVaName' => mb_substr($kasir->nama, 0, 20),
                'email' => $emailKasir,
                'phoneNumber' => '',
                'itemDetails' => [[
                    'name' => 'Pembayaran '.$transaksi->kode_transaksi,
                    'price' => (int) round((float) $transaksi->total_bayar),
                    'quantity' => 1,
                ]],
                'callbackUrl' => route('api.duitku.callback'),
                'returnUrl' => route('duitku.kembali', ['merchantOrderId' => $pembayaran->merchant_order_id]),
                'expiryPeriod' => $this->sisaMenit($pembayaran->expires_at),
            ]);
            $this->simpanResponsePembuatan($pembayaran, $hasil, false);
        } catch (DuitkuConnectionException $exception) {
            Log::warning('Duitku POP request outcome is unknown; keep and reuse merchant order id.', [
                'payment_id' => $pembayaran->id,
                'merchant_order_id' => $pembayaran->merchant_order_id,
                'message' => $exception->getMessage(),
            ]);
        } catch (DuitkuResponseException $exception) {
            if ($this->penolakanDefinitif($exception)) {
                $this->gagalkanPembuatan($pembayaran, 'Duitku menolak halaman pembayaran digital.');
                throw ValidationException::withMessages(['pembayaran' => 'Duitku belum dapat membuat halaman pembayaran. Pastikan kanal pembayaran aktif lalu coba kembali.']);
            }
            $this->logHasilAmbigu($pembayaran, $exception);
        }

        return $pembayaran->fresh(['transaksi.rincian']);
    }

    private function simpanResponsePembuatan(PembayaranDuitku $pembayaran, array $hasil, bool $butuhQr): void
    {
        $statusCode = isset($hasil['statusCode']) ? (string) $hasil['statusCode'] : null;
        if ($statusCode !== null && ! in_array($statusCode, ['00', '01'], true)) {
            throw new DuitkuResponseException('Duitku menolak pembuatan pembayaran.', 422, $hasil);
        }

        $perbarui = [
            'reference' => filled($hasil['reference'] ?? null) ? (string) $hasil['reference'] : null,
            'payment_url' => $hasil['paymentUrl'] ?? null,
        ];
        if ($butuhQr) {
            $qrString = trim((string) ($hasil['qrString'] ?? ''));
            $perbarui['qr_string'] = $qrString !== '' ? $qrString : null;
            if ($qrString === '') {
                Log::warning('Duitku accepted QRIS invoice but returned no QR string; keep the reservation pending.', [
                    'payment_id' => $pembayaran->id,
                    'merchant_order_id' => $pembayaran->merchant_order_id,
                ]);
            }
        } elseif (blank($perbarui['payment_url'])) {
            Log::warning('Duitku accepted POP invoice but returned no payment URL; keep the same attempt pending.', [
                'payment_id' => $pembayaran->id,
                'merchant_order_id' => $pembayaran->merchant_order_id,
            ]);
        }

        $pembayaran->update($perbarui);
        if ($statusCode === '01') {
            Log::info('Duitku reports payment creation is still in process; retain this same payment attempt.', [
                'payment_id' => $pembayaran->id,
                'merchant_order_id' => $pembayaran->merchant_order_id,
            ]);
        }
    }

    private function gagalkanPembuatan(PembayaranDuitku $pembayaran, string $alasan): void
    {
        DB::transaction(function () use ($pembayaran, $alasan): void {
            $pembayaran = PembayaranDuitku::query()->lockForUpdate()->findOrFail($pembayaran->id);
            if ($pembayaran->status !== 'pending') {
                return;
            }
            $pembayaran->update(['status' => 'failed', 'status_checked_at' => now()]);
            if ($pembayaran->transaksi) {
                $this->layananTransaksi->batalkan($pembayaran->transaksi, null, $alasan);
            }
        });
    }

    private function terapkanStatus(
        PembayaranDuitku $pembayaran,
        string $status,
        ?string $reference = null,
        ?string $paymentCode = null,
        ?string $publisherOrderId = null,
        ?Pengguna $penggunaPembatalan = null,
        ?string $alasanPembatalan = null,
    ): void {
        DB::transaction(function () use ($pembayaran, $status, $reference, $paymentCode, $publisherOrderId, $penggunaPembatalan, $alasanPembatalan): void {
            $pembayaran = PembayaranDuitku::query()->lockForUpdate()->find($pembayaran->id);
            if (! $pembayaran) {
                return;
            }

            if (in_array($pembayaran->status, ['paid', 'failed', 'expired'], true)) {
                if ($pembayaran->status !== $status) {
                    Log::error('Status callback Duitku bertentangan dengan status terminal lokal; tidak mengubah status atau stok.', [
                        'payment_id' => $pembayaran->id,
                        'local_status' => $pembayaran->status,
                        'provider_status' => $status,
                    ]);
                }

                return;
            }

            if ($status === 'paid') {
                $total = $pembayaran->transaksi?->total_bayar ?? $pembayaran->pesananOnline?->total_bayar;
                if ($total === null || abs((float) $total - (float) $pembayaran->amount) > 0.00001) {
                    Log::error('Nominal pembayaran Duitku tidak cocok dengan order lokal.', ['payment_id' => $pembayaran->id]);

                    return;
                }

                if ($pembayaran->transaksi) {
                    $this->layananTransaksi->selesaikanPembayaranDigitalMenunggu($pembayaran->transaksi);
                } elseif ($pembayaran->pesananOnline) {
                    $jenisMetode = $pembayaran->metode === 'qris' ? 'qris' : 'duitku';
                    $kasirPemilik = $pembayaran->kasir;
                    if (! $kasirPemilik && $pembayaran->metode === 'qris') {
                        // Older cashier QRIS payments predate kasir_id; customer POP is never attributed to staff.
                        $kasirPemilik = $pembayaran->pesananOnline->penerima;
                    }
                    $this->layananTransaksi->buatDariPesananOnline(
                        $pembayaran->pesananOnline,
                        (float) $pembayaran->amount,
                        $jenisMetode,
                        $kasirPemilik,
                    );
                }

                $pembayaran->update([
                    'status' => 'paid',
                    'payment_code' => $paymentCode ?? $pembayaran->payment_code,
                    'reference' => $reference ?? $pembayaran->reference,
                    'publisher_order_id' => $publisherOrderId ?? $pembayaran->publisher_order_id,
                    'paid_at' => now(),
                ]);

                return;
            }

            if ($pembayaran->status !== 'pending') {
                return;
            }

            if (in_array($status, ['failed', 'expired'], true)) {
                $pembayaran->update([
                    'status' => $status,
                    'payment_code' => $paymentCode ?? $pembayaran->payment_code,
                    'reference' => $reference ?? $pembayaran->reference,
                    'publisher_order_id' => $publisherOrderId ?? $pembayaran->publisher_order_id,
                ]);
                if ($pembayaran->transaksi?->status === 'menunggu_pembayaran') {
                    $this->layananTransaksi->batalkan(
                        $pembayaran->transaksi,
                        $penggunaPembatalan,
                        $alasanPembatalan ?? 'Pembayaran Duitku gagal atau kedaluwarsa.',
                    );
                }
            }
        }, 5);

        $pembayaran->refresh();
        if (in_array($pembayaran->status, ['failed', 'expired'], true) && $pembayaran->pesanan_online_id) {
            $this->layananPesananOnline->kedaluwarsakanSatu($pembayaran->pesanan_online_id);
        }
    }

    private function bolehCekStatus(PembayaranDuitku $pembayaran, bool $lewatiCooldown = false): bool
    {
        if ($lewatiCooldown) {
            return true;
        }

        $cooldown = max(15, (int) config('services.duitku.status_check_cooldown_seconds', 30));

        return ! $pembayaran->status_checked_at || $pembayaran->status_checked_at->lte(now()->subSeconds($cooldown));
    }

    private function validasiNominal(float|string $amount): void
    {
        $amount = (float) $amount;
        if ($amount < 10000 || abs($amount - round($amount)) > 0.00001) {
            throw ValidationException::withMessages([
                'pembayaran' => 'Pembayaran digital Duitku minimal Rp10.000 dengan nominal rupiah utuh.',
            ]);
        }
    }

    private function pastikanPesananDapatDibayar(PesananOnline $pesanan): void
    {
        if ($pesanan->transaksi_id || $pesanan->status !== 'diterima') {
            throw ValidationException::withMessages(['pesanan' => 'Pesanan belum diterima atau sudah selesai dibayar.']);
        }
        if ($pesanan->kedaluwarsa_pada?->lte(now())) {
            throw ValidationException::withMessages(['pesanan' => 'Waktu reservasi sudah lewat. Pesanan tidak dapat memulai pembayaran baru.']);
        }
    }

    private function menitSebelumReservasiHabis(PesananOnline $pesanan, int $maksimalMenit): int
    {
        $sisaDetik = $pesanan->kedaluwarsa_pada->getTimestamp() - now()->getTimestamp();
        if ($sisaDetik < 60) {
            throw ValidationException::withMessages(['pesanan' => 'Sisa waktu reservasi terlalu singkat untuk memulai pembayaran.']);
        }

        return max(1, min(max(1, $maksimalMenit), (int) floor($sisaDetik / 60)));
    }

    private function sisaMenit(\Carbon\CarbonInterface $kedaluwarsa): int
    {
        return max(1, (int) floor(($kedaluwarsa->getTimestamp() - now()->getTimestamp()) / 60));
    }

    private function penolakanDefinitif(DuitkuResponseException $exception): bool
    {
        if (in_array($exception->httpStatus, [408, 409, 425, 429], true)) {
            return false;
        }

        if ($exception->httpStatus >= 400 && $exception->httpStatus < 500) {
            return true;
        }

        return isset($exception->responseBody['statusCode'])
            && (string) $exception->responseBody['statusCode'] !== '01'
            && (string) $exception->responseBody['statusCode'] !== '00';
    }

    private function logHasilAmbigu(PembayaranDuitku $pembayaran, DuitkuResponseException $exception): void
    {
        Log::warning('Duitku create response was ambiguous; keep the same merchant order id and stock reservation.', [
            'payment_id' => $pembayaran->id,
            'merchant_order_id' => $pembayaran->merchant_order_id,
            'http_status' => $exception->httpStatus,
            'response_body' => $exception->responseBody,
        ]);
    }

    private function emailKasir(Pengguna $kasir): string
    {
        $email = trim((string) $kasir->email);
        if ($email === '' || mb_strlen($email) > 50) {
            throw ValidationException::withMessages(['pembayaran' => 'Akun kasir perlu memiliki email maksimal 50 karakter untuk membuat transaksi Duitku.']);
        }

        return $email;
    }

    private function emailPesananAtauKasir(PesananOnline $pesanan, Pengguna $kasir): string
    {
        $email = trim((string) $pesanan->email);
        if ($email !== '' && mb_strlen($email) <= 50) {
            return $email;
        }

        return $this->emailKasir($kasir);
    }

    private function buatMerchantOrderId(): string
    {
        return 'SS'.now()->format('ymdHis').Str::upper(Str::random(8));
    }

    /** @param array<int, array{menu_id:int,jumlah:int}> $rincian */
    private function hashPermintaanQris(array $rincian, float $diskon, ?string $catatan, int $kasirId): string
    {
        $rincianKanoni = collect($rincian)
            ->groupBy(fn (array $baris): int => (int) $baris['menu_id'])
            ->map(fn ($baris, $menuId): array => [
                'menu_id' => (int) $menuId,
                'jumlah' => (int) $baris->sum(fn (array $item): int => (int) $item['jumlah']),
            ])
            ->sortKeys()
            ->values()
            ->all();

        return hash('sha256', json_encode([
            'kasir_id' => $kasirId,
            'rincian' => $rincianKanoni,
            'diskon' => number_format($diskon, 2, '.', ''),
            'catatan' => trim((string) $catatan),
        ], JSON_THROW_ON_ERROR));
    }
}
