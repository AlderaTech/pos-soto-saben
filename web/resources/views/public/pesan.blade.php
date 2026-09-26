<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#08784e">
    <title>Menu Soto Saben · Pesan Online</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-menu-body min-h-screen font-sans text-zinc-900">
    <a href="#menu-publik" class="skip-link">Lewati ke daftar menu</a>
    <header class="public-menu-header">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('pesan') }}" class="flex min-w-0 items-center gap-3" aria-label="Soto Saben, halaman menu">
                <img src="{{ asset('images/logo-soto-saben.png') }}" alt="" class="h-11 w-11 rounded-2xl bg-white p-1 shadow-sm ring-1 ring-emerald-100">
                <span class="min-w-0"><strong class="block truncate text-lg tracking-tight text-emerald-950">Soto Saben</strong><span class="block text-xs text-zinc-500">Menu dan pemesanan</span></span>
            </a>
            <a href="#keranjang-publik" class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-emerald-800 px-3.5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-900 sm:px-4 lg:hidden">
                <x-lucide-shopping-bag class="h-4 w-4" aria-hidden="true" />
                <span>Keranjang</span>
                <span data-public-cart-count class="rounded-full bg-white/15 px-2 py-0.5 text-xs tabular-nums">0</span>
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 pb-16 pt-6 sm:px-6 sm:pt-9 lg:px-8">
        <section class="public-menu-hero relative overflow-hidden rounded-[1.75rem] px-5 py-8 text-white shadow-lg shadow-emerald-950/10 sm:px-9 sm:py-10 lg:px-12">
            <div aria-hidden="true" class="pointer-events-none absolute -right-12 -top-24 h-72 w-72 rounded-full border border-white/10"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -right-2 -top-14 h-52 w-52 rounded-full border border-white/10"></div>
            <div class="relative max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-200">Menu Soto Saben</p>
                <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Makan enak, pesan lebih mudah.</h1>
                <p class="mt-3 max-w-xl text-sm leading-6 text-emerald-50/85 sm:text-base">Pilih menu favorit, kirim pesanan, lalu tunggu konfirmasi dari tim kami. Setelah diterima, bayar online atau di kedai dan ambil pesanan sesuai jadwal.</p>
                <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-xs font-medium text-emerald-50/90 sm:text-sm">
                    <span class="inline-flex items-center gap-2"><x-lucide-store class="h-4 w-4" aria-hidden="true" />Ambil di kedai</span>
                    <span class="inline-flex items-center gap-2"><x-lucide-phone class="h-4 w-4" aria-hidden="true" />Konfirmasi melalui telepon</span>
                </div>
            </div>
        </section>

        @if (session('status'))
            <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-sm text-emerald-950" role="status">
                <div class="flex gap-3"><x-lucide-circle-check class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" aria-hidden="true" /><p>{{ session('status') }}</p></div>
            </div>
        @endif
        @if ($errors->any())
            <div class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-4 text-sm text-red-900" role="alert" aria-live="assertive">
                <p class="font-semibold">Pesanan belum dapat dikirim.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="mt-7 grid min-w-0 gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start xl:grid-cols-[minmax(0,1fr)_24rem]">
            <section id="menu-publik" class="min-w-0" aria-labelledby="judul-daftar-menu">
                <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                    <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Dari dapur kami</p><h2 id="judul-daftar-menu" class="mt-1 text-xl font-bold tracking-tight text-zinc-950 sm:text-2xl">Pilih menu</h2></div>
                    <p class="text-xs text-zinc-500">{{ number_format($daftarMenu->total(), 0, ',', '.') }} pilihan menu</p>
                </div>

                <form action="{{ route('pesan') }}" method="get" class="mb-4 rounded-2xl border border-zinc-200 bg-white p-3 shadow-sm sm:p-4">
                    <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(10rem,0.55fr)_auto]">
                        <label class="sr-only" for="cari-menu-publik">Cari menu</label>
                        <div class="relative"><x-lucide-search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" aria-hidden="true" /><input id="cari-menu-publik" name="cari" value="{{ $cari }}" placeholder="Cari menu favorit" class="input-admin w-full pl-9" autocomplete="off"></div>
                        <label class="sr-only" for="kategori-menu-publik">Pilih kategori menu</label>
                        <select id="kategori-menu-publik" name="kategori" class="input-admin">
                            <option value="">Semua kategori</option>
                            @foreach ($daftarKategori as $kategori)
                                <option value="{{ $kategori->id }}" @selected((string) $kategoriAktif === (string) $kategori->id)>{{ $kategori->nama }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="tombol-utama min-h-10">Cari menu</button>
                    </div>
                    @if (filled($cari) || filled($kategoriAktif))<a href="{{ route('pesan') }}" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-emerald-800 hover:text-emerald-950"><x-lucide-x class="h-3.5 w-3.5" aria-hidden="true" />Hapus filter</a>@endif
                </form>

                <form method="post" action="{{ route('pesanan.buat') }}" data-public-order-form>
                    @csrf
                    <input type="text" name="website" value="" class="absolute left-[-10000px] top-auto h-px w-px overflow-hidden opacity-0" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <div data-public-hidden-cart></div>
                    <div class="grid min-w-0 grid-cols-2 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @forelse ($daftarMenu as $menu)
                            <article class="public-menu-card group flex min-w-0 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-sm shadow-zinc-950/5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
                                <div class="relative aspect-[4/3] overflow-hidden bg-emerald-50">
                                    @if ($menu->gambar_url)
                                        <img src="{{ $menu->gambar_url }}" alt="Foto {{ $menu->nama }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]" loading="lazy">
                                    @else
                                        <div class="flex h-full items-center justify-center bg-gradient-to-br from-emerald-50 to-amber-50 text-emerald-700"><x-lucide-utensils class="h-8 w-8" aria-hidden="true" /></div>
                                    @endif
                                    <span class="absolute left-2 top-2 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $menu->tersedia ? 'bg-white/95 text-emerald-800' : 'bg-zinc-900/80 text-white' }}">{{ $menu->tersedia ? ($menu->kategori?->nama ?? 'Menu') : 'Habis' }}</span>
                                </div>
                                <div class="flex flex-1 flex-col p-3 sm:p-4">
                                    <div class="min-w-0"><h3 class="line-clamp-2 min-h-10 text-sm font-bold leading-5 text-zinc-950 sm:text-base">{{ $menu->nama }}</h3><p class="mt-1 line-clamp-2 min-h-8 text-xs leading-4 text-zinc-500">{{ $menu->deskripsi ?: 'Disiapkan segar oleh dapur Soto Saben.' }}</p></div>
                                    <div class="mt-auto pt-3"><div class="mb-3 flex items-center justify-between gap-2"><span class="text-sm font-bold text-emerald-800 sm:text-base">Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}</span>@if (! $menu->tersedia)<span class="text-[10px] font-semibold text-zinc-500">Tidak tersedia</span>@endif</div>
                                        <div class="flex items-center justify-between gap-2 rounded-xl border border-zinc-200 bg-zinc-50 p-1.5">
                                            <button type="button" class="public-qty-button" data-public-qty-change="-1" aria-label="Kurangi {{ $menu->nama }}" @disabled(! $menu->tersedia)><x-lucide-minus class="h-4 w-4" aria-hidden="true" /></button>
                                            <label class="sr-only" for="jumlah-menu-{{ $menu->id }}">Jumlah {{ $menu->nama }}</label>
                                            <input id="jumlah-menu-{{ $menu->id }}" name="rincian[{{ $menu->id }}]" type="number" min="0" max="50" step="1" inputmode="numeric" value="{{ old('rincian.'.$menu->id, 0) }}" class="public-qty-input" data-public-qty data-product-id="{{ $menu->id }}" data-product-name="{{ $menu->nama }}" data-product-price="{{ $menu->harga_jual }}" data-product-available="{{ $menu->tersedia ? '1' : '0' }}" @disabled(! $menu->tersedia)>
                                            <button type="button" class="public-qty-button" data-public-qty-change="1" aria-label="Tambah {{ $menu->nama }}" @disabled(! $menu->tersedia)><x-lucide-plus class="h-4 w-4" aria-hidden="true" /></button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="col-span-full rounded-2xl border border-dashed border-emerald-200 bg-white px-5 py-12 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700"><x-lucide-search-x class="h-6 w-6" aria-hidden="true" /></span>
                                <p class="mt-3 font-semibold text-zinc-900">Menu tidak ditemukan</p><p class="mt-1 text-sm text-zinc-500">Coba ubah kata pencarian atau pilih kategori lain.</p>
                                <a href="{{ route('pesan') }}" class="tombol-sekunder mt-4">Lihat semua menu</a>
                            </div>
                        @endforelse
                    </div>
                    @if ($daftarMenu->hasPages())
                        <nav class="mt-5 rounded-2xl border border-zinc-200 bg-white p-4" aria-label="Halaman menu">{{ $daftarMenu->withQueryString()->links() }}</nav>
                    @endif

                    <section id="keranjang-publik" class="mt-6 rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-5 lg:hidden" aria-labelledby="judul-keranjang-mobile">
                        <h2 id="judul-keranjang-mobile" class="font-bold text-zinc-950">Ringkasan keranjang</h2><div class="mt-3" data-public-cart-items><p class="text-sm text-zinc-500">Pilih menu dan jumlahnya untuk mulai memesan.</p></div>
                        <div class="mt-3 flex items-center justify-between border-t border-zinc-100 pt-3"><span class="text-sm font-semibold text-zinc-600">Perkiraan total</span><strong class="text-base text-emerald-900" data-public-cart-total>Rp 0</strong></div>
                    </section>

                    <section class="mt-6 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 sm:p-5" aria-labelledby="judul-detail-pemesanan">
                        <div><p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-800">Langkah terakhir</p><h2 id="judul-detail-pemesanan" class="mt-1 text-lg font-bold text-zinc-950">Data pemesanan</h2><p class="mt-1 text-xs leading-5 text-zinc-600">Kami akan menghubungi Anda untuk memverifikasi pesanan sebelum diproses.</p></div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div><label for="nama-pemesan" class="label-admin mb-1 block">Nama pemesan</label><input id="nama-pemesan" name="nama" value="{{ old('nama') }}" required maxlength="100" autocomplete="name" class="input-admin w-full" placeholder="Nama Anda"></div>
                            <div><label for="telepon-pemesan" class="label-admin mb-1 block">Nomor telepon / WhatsApp</label><input id="telepon-pemesan" name="nomor_telepon" value="{{ old('nomor_telepon') }}" required maxlength="30" autocomplete="tel" inputmode="tel" class="input-admin w-full" placeholder="08xxxxxxxxxx"></div>
                            <div><label for="email-pemesan" class="label-admin mb-1 block">Email <span class="font-normal text-zinc-500">(maks. 50 karakter)</span></label><input id="email-pemesan" name="email" type="email" value="{{ old('email') }}" required maxlength="50" autocomplete="email" class="input-admin w-full" placeholder="nama@email.com">@error('email')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror</div>
                            <div><label for="jadwal-ambil" class="label-admin mb-1 block">Jadwal pengambilan</label><input id="jadwal-ambil" name="jadwal_ambil" type="datetime-local" value="{{ old('jadwal_ambil', $jadwalDefault) }}" min="{{ now()->addMinutes(15)->format('Y-m-d\TH:i') }}" max="{{ now()->addDays(7)->format('Y-m-d\TH:i') }}" required class="input-admin w-full"></div>
                            <div><label for="catatan-pesanan" class="label-admin mb-1 block">Catatan <span class="font-normal text-zinc-500">(opsional)</span></label><input id="catatan-pesanan" name="catatan" value="{{ old('catatan') }}" maxlength="500" class="input-admin w-full" placeholder="Contoh: tanpa sambal"></div>
                        </div>
                        <div class="mt-4 flex items-start gap-2 rounded-xl border border-emerald-100 bg-white px-3 py-2.5 text-xs leading-5 text-zinc-600"><x-lucide-info class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true" /><p>Kasir akan menghubungi Anda untuk memverifikasi pesanan. Jika pesanan diterima, Anda dapat membayar online melalui Duitku atau membayar di kedai. Email digunakan untuk proses pembayaran online.</p></div>
                        <button type="submit" class="tombol-utama mt-4 min-h-11 w-full" data-public-order-submit>Kirim pesanan</button>
                        <p class="mt-2 text-center text-[11px] leading-4 text-zinc-500" data-public-order-status aria-live="polite">Pilih setidaknya satu menu untuk melanjutkan.</p>
                    </section>
                </form>
            </section>

            <aside class="hidden min-w-0 lg:sticky lg:top-6 lg:block" aria-labelledby="judul-keranjang-desktop">
                <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm shadow-zinc-950/5">
                    <div class="border-b border-zinc-100 bg-gradient-to-r from-emerald-50 to-white p-5"><p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-800">Pesanan Anda</p><h2 id="judul-keranjang-desktop" class="mt-1 text-lg font-bold text-zinc-950">Keranjang</h2><p class="mt-1 text-sm text-zinc-500"><span data-public-cart-count>0</span> item dipilih</p></div>
                    <div class="max-h-[45vh] min-h-28 overflow-y-auto p-4" data-public-cart-items><p class="py-5 text-center text-sm text-zinc-500">Pilih menu dan jumlahnya untuk mulai memesan.</p></div>
                    <div class="border-t border-zinc-100 bg-zinc-50/70 p-4"><div class="flex items-center justify-between gap-3"><span class="text-sm font-semibold text-zinc-600">Perkiraan total</span><strong class="text-lg text-emerald-900" data-public-cart-total>Rp 0</strong></div><a href="#judul-detail-pemesanan" class="tombol-utama mt-4 w-full">Isi data pemesan</a><p class="mt-3 text-center text-[11px] leading-4 text-zinc-500">Harga akhir dikonfirmasi oleh kasir.</p></div>
                </section>
            </aside>
        </div>
    </main>

    <footer class="border-t border-emerald-900/10 bg-white/70 py-5 text-center text-xs text-zinc-500">© {{ now()->year }} Soto Saben · Pesanan dikonfirmasi oleh tim kedai.</footer>
</body>
</html>
