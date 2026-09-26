<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#08784e">
    <meta name="robots" content="noindex,nofollow,noarchive">
    @if (in_array($pesanan->status, ['menunggu_verifikasi', 'diterima'], true))
        <meta http-equiv="refresh" content="30">
    @endif
    <title>Status {{ $pesanan->kode }} · Soto Saben</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-menu-body min-h-screen font-sans text-zinc-900" data-clear-public-cart="true">
    <main class="mx-auto flex min-h-screen max-w-3xl items-center px-4 py-8 sm:px-6">
        <article class="w-full overflow-hidden rounded-3xl border border-zinc-200/80 bg-white shadow-xl shadow-emerald-950/5">
            <header class="bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 px-5 py-6 text-white sm:px-8 sm:py-8">
                <a href="{{ route('pesan') }}" class="inline-flex items-center gap-3"><img src="{{ asset('images/logo-soto-saben.png') }}" alt="" class="h-10 w-10 rounded-xl bg-white p-1"><span><strong class="block text-base">Soto Saben</strong><span class="text-xs text-emerald-100/80">Status pesanan</span></span></a>
                <div class="mt-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-200">Kode pesanan</p><h1 class="mt-1 break-all text-2xl font-bold tracking-tight sm:text-3xl">{{ $pesanan->kode }}</h1></div>
                    @php
                        $statusTampilan = [
                            'menunggu_verifikasi' => ['Menunggu verifikasi', 'bg-amber-100 text-amber-950'],
                            'diterima' => ['Diterima kasir', 'bg-sky-100 text-sky-950'],
                            'ditolak' => ['Tidak dapat diproses', 'bg-red-100 text-red-950'],
                            'dibatalkan' => ['Dibatalkan', 'bg-zinc-100 text-zinc-800'],
                            'kedaluwarsa' => ['Kedaluwarsa', 'bg-zinc-100 text-zinc-800'],
                            'selesai' => ['Selesai dibayar', 'bg-emerald-100 text-emerald-950'],
                        ];
                        [$labelStatus, $kelasStatus] = $statusTampilan[$pesanan->status] ?? [ucfirst(str_replace('_', ' ', $pesanan->status)), 'bg-white/15 text-white'];
                    @endphp
                    <span class="inline-flex w-fit items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold {{ $kelasStatus }}"><span class="h-2 w-2 rounded-full bg-current opacity-70" aria-hidden="true"></span>{{ $labelStatus }}</span>
                </div>
            </header>

            <div class="space-y-5 p-5 sm:p-8">
                @if (session('status'))
                    <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm leading-6 text-sky-950" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-900" role="alert">
                        <p class="font-semibold">Checkout Duitku belum dapat dibuka.</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($pesanan->status === 'menunggu_verifikasi')
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950"><div class="flex gap-3"><x-lucide-clock-3 class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" /><p>Pesanan Anda telah dikirim. Kasir akan menghubungi Anda untuk memastikan pesanan sebelum menyiapkannya. Pesanan belum dibayar.</p></div></div>
                @elseif ($pesanan->status === 'diterima')
                    <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm leading-6 text-sky-950"><div class="flex gap-3"><x-lucide-circle-check class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" /><p>Pesanan sudah dikonfirmasi. Anda dapat membayar online atau membayar langsung di kedai. Status halaman diperbarui otomatis setiap 30 detik.</p></div></div>

                    @if ($pembayaranAktif && $pembayaranAktif->status === 'pending')
                        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5" aria-labelledby="judul-pembayaran-pending">
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-amber-800 shadow-sm" aria-hidden="true"><x-lucide-clock-3 class="h-5 w-5" /></span>
                                <div class="min-w-0">
                                    <h2 id="judul-pembayaran-pending" class="font-bold text-amber-950">Pembayaran online menunggu</h2>
                                    <p class="mt-1 text-sm leading-5 text-amber-900">Selesaikan pembayaran melalui Duitku. Kami akan memperbarui status pesanan setelah pembayaran terkonfirmasi.</p>
                                    @if ($pembayaranAktif->kedaluwarsa_pada)
                                        <p class="mt-2 text-xs font-semibold text-amber-900">Batas pembayaran: {{ \Illuminate\Support\Carbon::parse($pembayaranAktif->kedaluwarsa_pada)->format('d/m/Y H:i') }}</p>
                                    @endif
                                </div>
                            </div>
                            @if (filled($pembayaranAktif->payment_url))
                                <a href="{{ $pembayaranAktif->payment_url }}" class="tombol-utama mt-4 min-h-11 w-full">Lanjutkan pembayaran Duitku</a>
                            @else
                                <form method="post" action="{{ route('pesanan.bayar', ['token' => request()->route('token')]) }}" class="mt-4">
                                    @csrf
                                    <button type="submit" class="tombol-utama min-h-11 w-full">Siapkan checkout Duitku</button>
                                </form>
                            @endif
                            <p class="mt-2 text-center text-xs leading-5 text-amber-900/80">Pembayaran di kedai dapat dipilih setelah percobaan ini berhasil, gagal, atau kedaluwarsa.</p>
                        </section>
                    @elseif ($dapatBayarOnline)
                        <section class="grid gap-3 sm:grid-cols-2" aria-label="Pilih cara pembayaran">
                            <div class="flex flex-col rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-emerald-800 shadow-sm" aria-hidden="true"><x-lucide-credit-card class="h-5 w-5" /></span>
                                <h2 class="mt-3 font-bold text-zinc-950">Bayar online</h2>
                                <p class="mt-1 flex-1 text-sm leading-5 text-zinc-600">Bayar aman melalui halaman pembayaran Duitku.</p>
                                <form method="post" action="{{ route('pesanan.bayar', ['token' => request()->route('token')]) }}" class="mt-4">
                                    @csrf
                                    <button type="submit" class="tombol-utama min-h-11 w-full">Bayar Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</button>
                                </form>
                            </div>
                            <div class="rounded-2xl border border-zinc-200 bg-white p-4">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-zinc-50 text-zinc-700" aria-hidden="true"><x-lucide-store class="h-5 w-5" /></span>
                                <h2 class="mt-3 font-bold text-zinc-950">Bayar di kedai</h2>
                                <p class="mt-1 text-sm leading-5 text-zinc-600">Lewati pembayaran online dan bayar kepada kasir saat mengambil pesanan.</p>
                                <p class="mt-3 rounded-xl bg-zinc-50 px-3 py-2 text-xs leading-5 text-zinc-600">Tunjukkan kode <strong class="text-zinc-900">{{ $pesanan->kode }}</strong> kepada kasir.</p>
                            </div>
                        </section>
                    @endif
                @elseif ($pesanan->status === 'selesai')
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-6 text-emerald-950"><div class="flex gap-3"><x-lucide-circle-check class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" /><p>Pesanan telah dibayar dan selesai. Anda dapat mengunduh struk melalui tombol di bawah.</p></div></div>
                @elseif (in_array($pesanan->status, ['ditolak', 'dibatalkan', 'kedaluwarsa'], true))
                    <div class="rounded-2xl border border-zinc-200 bg-zinc-50 p-4 text-sm leading-6 text-zinc-700"><div class="flex gap-3"><x-lucide-info class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" /><p>Pesanan ini tidak lagi aktif. Silakan hubungi kedai atau buat pesanan baru jika masih ingin memesan.</p></div></div>
                @endif

                <section aria-labelledby="judul-info-pesanan">
                    <div class="flex items-end justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-800">Detail</p><h2 id="judul-info-pesanan" class="mt-1 text-lg font-bold text-zinc-950">Ringkasan pesanan</h2></div><span class="text-xs text-zinc-500">Atas nama {{ $pesanan->nama }}</span></div>
                    <div class="mt-4 divide-y divide-zinc-100 rounded-2xl border border-zinc-200">
                        @foreach ($pesanan->rincian as $item)
                            <div class="flex items-start justify-between gap-4 px-4 py-3.5"><div class="min-w-0"><p class="font-semibold text-zinc-900">{{ $item->nama_menu }}</p><p class="mt-1 text-xs text-zinc-500">{{ $item->jumlah }} × Rp {{ number_format($item->harga_jual, 0, ',', '.') }}</p></div><p class="shrink-0 text-sm font-semibold tabular-nums text-zinc-800">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</p></div>
                        @endforeach
                        <div class="flex items-center justify-between gap-3 bg-zinc-50 px-4 py-3.5"><span class="text-sm font-bold text-zinc-900">Total pesanan</span><strong class="text-base tabular-nums text-emerald-900">Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</strong></div>
                    </div>
                </section>

                <section class="grid gap-3 {{ $pesanan->catatan ? 'sm:grid-cols-2' : 'sm:grid-cols-1' }}" aria-label="Waktu dan catatan pesanan">
                    <div class="flex min-w-0 items-center gap-4 rounded-2xl border border-emerald-100 bg-gradient-to-r from-emerald-50/80 to-white p-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white text-emerald-800 shadow-sm ring-1 ring-emerald-100" aria-hidden="true"><x-lucide-calendar-days class="h-5 w-5" /></span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-emerald-800">Jadwal pengambilan</p>
                            <p class="mt-1 text-base font-bold tabular-nums text-zinc-950">{{ \Illuminate\Support\Carbon::parse($pesanan->jadwal_ambil)->format('d/m/Y') }} <span class="mx-1 font-normal text-zinc-300">·</span> {{ \Illuminate\Support\Carbon::parse($pesanan->jadwal_ambil)->format('H:i') }}</p>
                        </div>
                    </div>
                    @if ($pesanan->catatan)
                        <div class="flex min-w-0 items-center gap-4 rounded-2xl border border-zinc-200 bg-zinc-50/60 p-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white text-zinc-600 shadow-sm ring-1 ring-zinc-200" aria-hidden="true"><x-lucide-notebook-pen class="h-5 w-5" /></span>
                            <div class="min-w-0"><p class="text-[11px] font-bold uppercase tracking-[0.12em] text-zinc-500">Catatan pesanan</p><p class="mt-1 break-words text-sm font-medium text-zinc-800">{{ $pesanan->catatan }}</p></div>
                        </div>
                    @endif
                </section>

                <section class="overflow-hidden rounded-2xl border border-emerald-200 bg-emerald-50/50" aria-labelledby="judul-tautan-pesanan">
                    <div class="flex items-start gap-3 p-4 sm:p-5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-800 shadow-sm ring-1 ring-emerald-100" aria-hidden="true"><x-lucide-bookmark class="h-5 w-5" /></span>
                        <div class="min-w-0">
                            <h2 id="judul-tautan-pesanan" class="font-bold text-emerald-950">Simpan tautan pesanan</h2>
                            <p class="mt-1 text-sm leading-5 text-emerald-950/75">Buka kembali halaman ini untuk memeriksa status dan mengunduh struk setelah pesanan selesai.</p>
                        </div>
                    </div>
                    <div class="border-t border-emerald-100 bg-white/70 p-4 sm:px-5">
                        <div class="flex flex-col gap-2 sm:flex-row">
                            @if ($urlStruk)
                            <a href="{{ $urlStruk }}" class="tombol-utama min-h-11 sm:flex-1"><x-lucide-download class="mr-2 h-4 w-4" aria-hidden="true" />Unduh struk PDF</a>
                            @endif
                            <a href="{{ route('pesan') }}" class="{{ $urlStruk ? 'tombol-sekunder sm:flex-1' : 'tombol-utama w-full sm:w-auto' }} min-h-11"><x-lucide-utensils class="mr-2 h-4 w-4" aria-hidden="true" />Lihat menu lagi</a>
                        </div>
                        <p class="mt-3 flex items-start justify-center gap-1.5 text-center text-[11px] leading-5 text-zinc-500"><x-lucide-shield-check class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-700" aria-hidden="true" /><span>Halaman ini hanya dapat dibuka melalui tautan status pribadi. Jangan bagikan tautan kepada orang lain.</span></p>
                    </div>
                </section>
            </div>
        </article>
    </main>
</body>
</html>
