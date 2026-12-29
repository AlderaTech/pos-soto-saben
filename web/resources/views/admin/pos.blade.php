@extends('layouts.admin', ['judul' => 'Transaksi POS'])

@section('konten')
    @php
        $formAktif = old('_form_id') === 'pos-transaksi';
        $kataCariAktif = $formAktif ? old('filter_cari', $menuFilter['cari'] ?? '') : ($menuFilter['cari'] ?? '');
        $kategoriAktif = $formAktif ? old('filter_kategori', $menuFilter['kategori_id'] ?? '') : ($menuFilter['kategori_id'] ?? '');
    @endphp

    @if (session()->has('pos_attempt_rekey'))
        <span hidden data-pos-attempt-rekey-from="{{ data_get(session('pos_attempt_rekey'), 'from') }}" data-pos-attempt-rekey-to="{{ data_get(session('pos_attempt_rekey'), 'to') }}" data-pos-attempt-rekey-payment-id="{{ data_get(session('pos_attempt_rekey'), 'payment_id') }}" data-pos-cashier-id="{{ auth()->id() }}"></span>
    @endif
    @php
        $kunciPercobaanTunaiSelesai = session('pos_attempt_clear_key')
            ?? (($transaksiTerbaru?->metode_pembayaran === 'tunai')
                ? $transaksiTerbaru->idempotency_key
                : $kunciPercobaanTunaiTerakhir);
    @endphp
    @if (filled($kunciPercobaanTunaiSelesai))
        <span hidden data-pos-attempt-clear-key="{{ $kunciPercobaanTunaiSelesai }}" data-pos-cashier-id="{{ auth()->id() }}"></span>
    @endif
    @foreach ($pembayaranPosUntukRekonsiliasi as $pembayaranTersimpan)
        <span hidden data-pos-committed-payment-id="{{ $pembayaranTersimpan->id }}" data-pos-committed-payment-keys="{{ $pembayaranTersimpan->idempotency_keys->toJson() }}" data-pos-cashier-id="{{ auth()->id() }}"></span>
    @endforeach

    @if (isset($pembayaran) && $pembayaran)
        @php
            $pembayaranMenunggu = $pembayaran->status === 'pending';
            $labelStatusPembayaran = match ($pembayaran->status) {
                'success' => 'Pembayaran berhasil',
                'failed' => 'Pembayaran gagal',
                'expired' => 'Pembayaran kedaluwarsa',
                default => 'Menunggu pembayaran',
            };
        @endphp
        <section class="panel-admin mb-5 border-emerald-200 bg-gradient-to-br from-white to-emerald-50/70" data-pos-payment data-status-url="{{ $pembayaran->status_url }}" data-status="{{ $pembayaran->status }}" data-pos-payment-method="{{ $pembayaran->metode }}" data-pos-payment-id="{{ $pembayaran->id }}" data-pos-payment-key="{{ $pembayaran->idempotency_key ?? '' }}" data-pos-cashier-id="{{ auth()->id() }}" aria-labelledby="judul-pembayaran-pos">
            <div class="{{ $pembayaranMenunggu ? 'grid max-w-6xl gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(20rem,1fr)]' : 'max-w-4xl' }}">
                <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Pembayaran kasir</p>
                    <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $pembayaran->status === 'success' ? 'bg-emerald-100 text-emerald-900' : ($pembayaranMenunggu ? 'bg-amber-100 text-amber-950' : 'bg-zinc-100 text-zinc-800') }}" data-pos-payment-badge>{{ $labelStatusPembayaran }}</span>
                </div>
                <h2 id="judul-pembayaran-pos" class="mt-2 text-lg font-bold text-zinc-950">{{ $pembayaranMenunggu ? 'Pilih metode pembayaran di Duitku' : $labelStatusPembayaran }}</h2>
                <p class="mt-1 text-sm text-zinc-600">Transaksi <strong class="text-zinc-900">{{ $pembayaran->kode_transaksi }}</strong></p>
                <p class="mt-2 text-xl font-bold tabular-nums text-emerald-900">Rp {{ number_format($pembayaran->total, 0, ',', '.') }}</p>
                @if ($pembayaranMenunggu && $pembayaran->expires_at)
                    <p class="mt-2 text-sm text-zinc-600">Batas pembayaran {{ \Illuminate\Support\Carbon::parse($pembayaran->expires_at)->format('d/m/Y H:i:s') }}.</p>
                @endif
                <p class="mt-3 text-sm leading-5 text-zinc-600" data-pos-payment-message role="status" aria-live="polite">
                    {{ $pembayaranMenunggu ? 'Pembayaran masih aktif di Duitku. Gunakan checkout untuk menyelesaikan pembayaran atau periksa statusnya.' : ($pembayaran->status === 'success' ? 'Pembayaran telah dikonfirmasi dan transaksi tersimpan.' : 'Pembayaran tidak selesai. Status ini sudah diverifikasi Duitku; Anda dapat kembali ke kasir.') }}
                </p>
                @if ($pembayaranMenunggu)
                    <div class="mt-4 flex flex-wrap items-center gap-2" data-pos-payment-pending-actions>
                        @if (filled($pembayaran->payment_url) && (! $pembayaran->expires_at || $pembayaran->expires_at->gt(now())))
                            <a href="{{ $pembayaran->payment_url }}" target="_blank" rel="noopener" class="tombol-utama min-h-10" data-pos-payment-checkout>Buka checkout Duitku</a>
                        @elseif ($pembayaran->metode === 'qris')
                            <p class="max-w-2xl text-sm text-amber-900">Pembayaran QRIS dari percobaan lama masih menunggu. QR tidak ditampilkan di POS; periksa status. Pembatalan dilakukan otomatis setelah Duitku menyatakan gagal atau kedaluwarsa.</p>
                        @elseif ($pembayaran->expires_at && $pembayaran->expires_at->lte(now()))
                            <p class="max-w-2xl text-sm text-amber-900">Batas waktu lokal terlewati. Periksa status terbaru dari Duitku; transaksi tetap menunggu selama pembayaran dinyatakan aktif.</p>
                        @else
                            <p class="max-w-2xl text-sm text-amber-900">Halaman checkout belum tersedia. Status diperiksa otomatis; coba buka kembali setelah halaman siap.</p>
                        @endif
                        <button type="button" class="tombol-sekunder min-h-10" data-pos-payment-refresh><x-lucide-refresh-cw class="mr-2 h-4 w-4" aria-hidden="true" />Periksa status</button>
                    </div>
                @endif
                <div class="mt-4 {{ $pembayaranMenunggu ? 'hidden' : '' }}" data-pos-payment-continue-wrap>
                    <a href="{{ route('pos') }}" class="tombol-utama min-h-10" data-pos-payment-continue>{{ $pembayaran->status === 'success' ? 'Transaksi baru' : 'Kembali ke POS' }}</a>
                </div>
                </div>
                @if ($pembayaranMenunggu)
                    <aside class="mt-4 w-full self-start rounded-xl border border-amber-200 bg-amber-50/80 p-4 xl:mt-0" data-pos-payment-cancel-note aria-label="Informasi pembayaran yang menunggu">
                        <p class="font-semibold text-amber-950">Pesanan ini masih menunggu pembayaran</p>
                        <p class="mt-2 text-sm leading-relaxed text-amber-900">Checkout Duitku tetap aktif dan pesanan ini masih dapat dibayar. Stoknya sudah disisihkan. Anda dapat membuat transaksi berikutnya di kasir tanpa menutup checkout ini.</p>
                    </aside>
                @endif
            </div>
        </section>
    @endif

    @php
        $pesananLain = $pembayaranPosMenunggu->where('id', '!=', $pembayaran?->id);
    @endphp
    @if ($pesananLain->isNotEmpty())
        <section class="panel-admin mb-5" aria-labelledby="judul-pesanan-menunggu">
            <h2 id="judul-pesanan-menunggu" class="judul-panel">Pesanan lain masih menunggu pembayaran</h2>
            <p class="teks-redup">{{ $pesananLain->count() }} pesanan</p>
            <ul class="mt-3 divide-y divide-zinc-100">
                @foreach ($pesananLain as $pesanan)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <span>{{ $pesanan->kode_transaksi }}</span>
                        <a href="{{ $pesanan->status_url }}" class="tombol-sekunder">Periksa status</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($transaksiTerbaru && ! ($transaksiTerbaru->metode_pembayaran === 'tunai' && $transaksiTerbaru->status === 'selesai'))
        <section class="panel-admin mb-5 border-emerald-200" aria-labelledby="judul-transaksi-pos-terbaru">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Transaksi terakhir</p>
                    <h2 id="judul-transaksi-pos-terbaru" class="mt-1 text-lg font-bold text-zinc-950">
                        {{ $transaksiTerbaru->status === 'dibatalkan' ? 'Transaksi dibatalkan' : 'Transaksi tunai berhasil' }}
                    </h2>
                    <p class="mt-1 text-sm text-zinc-600">{{ $transaksiTerbaru->kode_transaksi }} · {{ $transaksiTerbaru->tanggal_transaksi->format('d/m/Y H:i') }}</p>
                </div>
                <span class="badge-status {{ $transaksiTerbaru->status === 'selesai' ? 'badge-selesai' : 'badge-dibatalkan' }}">{{ ucfirst(str_replace('_', ' ', $transaksiTerbaru->status)) }}</span>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-emerald-100 pt-4">
                <div class="text-sm">
                    <span class="text-zinc-500">Total bayar</span>
                    <strong class="ml-2 tabular-nums text-zinc-950">Rp {{ number_format($transaksiTerbaru->total_bayar, 0, ',', '.') }}</strong>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="#pos-kasir-form" class="tombol-utama min-h-10">Transaksi baru</a>
                    <a href="{{ route('transaksi.detail', $transaksiTerbaru) }}" class="tombol-sekunder min-h-10">Lihat detail</a>
                </div>
            </div>
            @if ($transaksiTerbaru->status === 'dibatalkan')
                <p class="mt-3 rounded-lg bg-zinc-50 px-3 py-2 text-sm text-zinc-700">Alasan: {{ $transaksiTerbaru->alasan_pembatalan ?: '—' }}</p>
            @elseif ($transaksiTerbaru->metode_pembayaran === 'tunai')
                <form method="post" action="{{ route('pos.transaksi.batalkan', $transaksiTerbaru) }}" class="mt-4 rounded-xl border border-red-200 bg-red-50/70 p-4" data-confirm-title="Batalkan transaksi tunai {{ $transaksiTerbaru->kode_transaksi }}?" data-confirm-text="Stok akan dikembalikan setelah transaksi ini berhasil dibatalkan." data-confirm-button="Batalkan transaksi" data-confirm-variant="danger">
                    @csrf
                    <label for="alasan-batal-transaksi-pos" class="label-admin block text-red-950">Alasan pembatalan</label>
                    <textarea id="alasan-batal-transaksi-pos" name="alasan_pembatalan" class="input-admin mt-1 border-red-200 focus:border-red-400 focus:ring-red-100" rows="2" minlength="5" maxlength="1000" placeholder="Tuliskan alasan pembatalan" required>{{ old('alasan_pembatalan') }}</textarea>
                    @error('alasan_pembatalan')<p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                    @error('transaksi')<p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                    <button type="submit" class="tombol-bahaya mt-3 min-h-10">Batalkan transaksi tunai</button>
                </form>
            @endif
        </section>
    @endif

    <form id="pos-kasir-form" method="post" action="{{ route('pos.simpan') }}" class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_360px]" data-pos-form data-pos-cashier-id="{{ auth()->id() }}" data-pos-clear-attempt="{{ $errors->any() && ! $errors->has('idempotency_key') && ! request()->filled('pembayaran') ? 'true' : 'false' }}" data-pos-menu-url="{{ route('pos.menu') }}" data-pos-page="1" data-pos-per-page="24" data-pos-has-more="{{ $menuHasMore ? 'true' : 'false' }}">
        @csrf
        <input type="hidden" name="_form_id" value="pos-transaksi">
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
        <div class="hidden" data-pos-selection-inputs aria-hidden="true"></div>

        <section class="panel-admin order-2 min-w-0 overflow-hidden xl:order-none">
            <div class="mb-5 flex flex-col gap-3 border-b border-emerald-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Kasir</p>
                    <h2 class="judul-panel mt-1 text-lg sm:text-xl">Pilih Menu</h2>
                    <p class="teks-redup mt-1">Masukkan jumlah menu yang dipesan pelanggan.</p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800">
                    <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                    <span data-pos-menu-count>{{ $daftarMenu->count() }}</span> menu ditampilkan
                </span>
            </div>

            <div class="mb-5 space-y-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label class="sr-only" for="pos-menu-search">Cari menu</label>
                    <div class="relative min-w-0 flex-1">
                        <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-emerald-700" aria-hidden="true" />
                        <input id="pos-menu-search" type="search" name="filter_cari" value="{{ $kataCariAktif }}" maxlength="120" placeholder="Cari nama menu..." class="input-admin pl-10" data-pos-filter-cari>
                    </div>
                    <button type="button" class="tombol-sekunder shrink-0" data-pos-filter-reset>
                        <x-lucide-rotate-ccw class="mr-2 h-4 w-4" aria-hidden="true" />
                        Reset
                    </button>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-zinc-500">Kategori</span>
                        <span class="text-xs text-zinc-400">Pilih untuk menyaring menu</span>
                    </div>
                    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-2" role="group" aria-label="Filter kategori menu">
                        <button type="button" class="pos-category-chip {{ $kategoriAktif === '' ? 'pos-category-chip-aktif' : '' }} shrink-0 rounded-full border px-4 py-2 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-emerald-100" data-pos-category-chip data-pos-category-value="" aria-pressed="{{ $kategoriAktif === '' ? 'true' : 'false' }}">
                            Semua
                        </button>
                        @foreach ($daftarKategori as $kategori)
                            <button type="button" class="pos-category-chip {{ (string) $kategoriAktif === (string) $kategori->id ? 'pos-category-chip-aktif' : '' }} shrink-0 rounded-full border px-4 py-2 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-emerald-100" data-pos-category-chip data-pos-category-value="{{ $kategori->id }}" aria-pressed="{{ (string) $kategoriAktif === (string) $kategori->id ? 'true' : 'false' }}">
                                {{ $kategori->nama }}
                            </button>
                        @endforeach
                    </div>
                    <label class="sr-only" for="pos-filter-kategori">Kategori menu terpilih</label>
                    <select id="pos-filter-kategori" name="filter_kategori" class="sr-only" data-pos-filter-kategori aria-hidden="true" tabindex="-1">
                        <option value="" @selected($kategoriAktif === '')>Semua kategori</option>
                        @foreach ($daftarKategori as $kategori)
                            <option value="{{ $kategori->id }}" @selected((string) $kategoriAktif === (string) $kategori->id)>{{ $kategori->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mb-4 hidden rounded-xl border border-dashed border-emerald-200 bg-emerald-50/60 px-5 py-8 text-center text-sm text-emerald-900" data-pos-filter-empty role="status" aria-live="polite">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-white text-emerald-700 shadow-sm" aria-hidden="true"><x-lucide-search-x class="h-5 w-5" /></span>
                <p class="mt-3 font-semibold">Tidak ada menu yang cocok</p>
                <p class="mt-1 text-emerald-900/75">Coba ubah kata kunci atau kategori yang dipilih.</p>
                <button type="button" class="tombol-sekunder mt-4" data-pos-filter-clear>Hapus filter</button>
            </div>

            <div class="space-y-7" data-pos-catalog aria-busy="false">
                @forelse ($menuPerKategori as $namaKategori => $daftarMenuKategori)
                    @php($kategoriGrup = $daftarMenuKategori->first()?->kategori)
                    <section data-pos-section data-kategori-id="{{ $kategoriGrup?->id ?? '' }}">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-bold text-zinc-800">{{ $namaKategori }}</h3>
                            <span class="text-xs font-medium text-zinc-400">{{ $daftarMenuKategori->count() }} menu</span>
                        </div>
                        <div class="pos-menu-grid grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                            @foreach ($daftarMenuKategori as $menu)
                                @php($inputJumlahId = 'jumlah-pos-'.$menu->id)
                                <article class="pos-menu-card group min-w-0 {{ $menu->stok_menu <= 0 ? 'opacity-70' : '' }}" data-pos-item data-menu-id="{{ $menu->id }}" data-nama="{{ $menu->nama }}" data-kategori="{{ $namaKategori }}" data-kategori-id="{{ $menu->kategori_menu_id ?? '' }}" data-harga="{{ $menu->harga_jual }}" data-stok="{{ $menu->stok_menu }}" data-gambar="{{ $menu->gambar_url }}">
                                    <div class="mb-3 aspect-[4/3] overflow-hidden rounded-lg bg-emerald-50">
                                        @if ($menu->gambar_url)
                                            <img src="{{ $menu->gambar_url }}" alt="{{ $menu->nama }}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
                                        @else
                                            <div class="flex h-full flex-col items-center justify-center gap-2 text-emerald-800/60">
                                                <x-lucide-utensils class="h-7 w-7" aria-hidden="true" />
                                                <span class="text-xs font-medium">Foto belum tersedia</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex min-h-24 flex-col justify-between gap-3">
                                        <div class="min-w-0">
                                            <h4 class="truncate text-sm font-bold text-zinc-900" title="{{ $menu->nama }}">{{ $menu->nama }}</h4>
                                            <p class="mt-1 text-sm font-bold text-emerald-800">Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}</p>
                                            <p class="mt-1 text-xs {{ $menu->stok_menu <= 0 ? 'font-semibold text-red-700' : 'text-zinc-500' }}" @if ($menu->stok_menu <= 0) role="status" @endif>
                                                {{ $menu->stok_menu <= 0 ? 'Stok habis' : 'Stok tersedia: '.$menu->stok_menu }}
                                            </p>
                                        </div>
                                        <div class="flex items-center justify-between gap-2 border-t border-zinc-100 pt-2">
                                            <label for="{{ $inputJumlahId }}" class="text-xs font-semibold text-zinc-600">Jumlah</label>
                                            <input id="{{ $inputJumlahId }}" type="number" min="0" max="{{ $menu->stok_menu }}" value="{{ $formAktif ? old('jumlah.'.$menu->id, 0) : 0 }}" placeholder="0" aria-label="Jumlah {{ $menu->nama }}" class="input-admin-ringkas w-20 text-right" data-pos-jumlah @disabled($menu->stok_menu <= 0)>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50/50 p-8 text-center sm:col-span-2 lg:col-span-3 2xl:col-span-4">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-emerald-700 shadow-sm" aria-hidden="true"><x-lucide-utensils class="h-6 w-6" /></span>
                        <p class="mt-3 text-sm font-semibold text-zinc-800">Belum ada menu aktif</p>
                        <p class="mt-1 text-sm text-zinc-500">Menu aktif akan muncul di sini untuk ditambahkan ke pesanan.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-4 hidden rounded-xl border border-emerald-100 bg-emerald-50/50 px-4 py-3 text-sm text-emerald-900" data-pos-loading role="status" aria-live="polite">
                <span class="inline-flex items-center gap-2"><span class="h-4 w-4 animate-spin rounded-full border-2 border-emerald-700/30 border-t-emerald-700" aria-hidden="true"></span>Memuat menu…</span>
            </div>
            <div class="mt-4 hidden rounded-xl border border-red-200 bg-red-50 px-4 py-4 text-sm text-red-900" data-pos-load-error role="alert">
                <p class="font-semibold">Menu belum dapat dimuat.</p>
                <p class="mt-1">Periksa koneksi lalu coba lagi. Menu yang sudah dipilih tetap tersimpan.</p>
                <button type="button" class="tombol-sekunder mt-3 border-red-200 text-red-800 hover:bg-white" data-pos-retry>Muat ulang menu</button>
            </div>
            <div class="mt-5 hidden" data-pos-more-wrap>
                <button type="button" class="tombol-sekunder min-h-11 w-full" data-pos-load-more>Tampilkan menu lainnya</button>
            </div>
            <p class="sr-only" data-pos-fetch-status role="status" aria-live="polite"></p>
        </section>

        <section class="panel-admin order-1 min-w-0 border-emerald-100 bg-white xl:sticky xl:top-6 xl:order-none">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Pembayaran</p>
                    <h2 class="judul-panel mt-1 text-lg">Ringkasan Pesanan</h2>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-800">
                    <x-lucide-receipt-text class="h-5 w-5" aria-hidden="true" />
                </span>
            </div>

            <div class="mt-4 rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="text-sm font-semibold text-zinc-900">Keranjang</div>
                    <div class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-emerald-800"><span data-pos-total-item>0</span> item</div>
                </div>
                <button type="button" class="tombol-sekunder mt-3 w-full" data-pos-kosongkan>
                    <x-lucide-trash-2 class="mr-2 h-4 w-4" aria-hidden="true" />
                    Kosongkan Keranjang
                </button>
                <div class="mt-3 max-h-56 space-y-3 overflow-y-auto rounded-lg focus:outline-none focus:ring-4 focus:ring-emerald-100" data-pos-ringkasan role="region" tabindex="0" aria-label="Menu yang dipilih">
                    <div class="py-3 text-center">
                        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-white text-emerald-700" aria-hidden="true"><x-lucide-shopping-basket class="h-5 w-5" /></span>
                        <p class="mt-2 text-sm font-semibold text-zinc-700">Keranjang masih kosong</p>
                        <p class="mt-1 text-xs text-zinc-500">Pilih menu dan masukkan jumlah untuk mulai.</p>
                    </div>
                </div>
                <div class="mt-4 space-y-2 border-t border-emerald-100 pt-4 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-zinc-500">Subtotal</span>
                        <span class="font-semibold text-zinc-900" data-pos-subtotal>Rp 0</span>
                    </div>
                    <div class="flex justify-between gap-3 rounded-lg bg-white px-3 py-2.5">
                        <span class="font-semibold text-zinc-700">Total Bayar</span>
                        <span class="font-bold text-emerald-800" data-pos-total-bayar>Rp 0</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-zinc-500">Kembali</span>
                        <span class="font-semibold text-zinc-900" data-pos-kembali>Rp 0</span>
                    </div>
                </div>
            </div>

            @error('rincian')
                <p class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror

            <div class="mt-5 space-y-4">
                <x-field-uang id="diskon-pos" name="diskon" label="Diskon" :value="0" :use-old="$formAktif" placeholder="Masukkan diskon" class="block" />
                <div data-pos-cash-field>
                    <x-field-uang id="uang-diterima-pos" name="uang_diterima" label="Uang Diterima" :use-old="$formAktif" placeholder="Masukkan uang diterima" class="block" required />
                    @error('uang_diterima')
                        <p class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="metode-pembayaran-pos" class="label-admin block">Metode Pembayaran</label>
                    <select id="metode-pembayaran-pos" name="metode_pembayaran" class="input-admin mt-1" data-pos-payment-method>
                        <option value="tunai" @selected(($formAktif ? old('metode_pembayaran') : 'tunai') === 'tunai')>Tunai</option>
                        <option value="duitku" @selected(($formAktif ? old('metode_pembayaran') : 'tunai') === 'duitku')>Pembayaran Digital</option>
                    </select>
                    <p class="mt-1 text-xs leading-relaxed text-zinc-500" data-pos-payment-help-cash>Bayar langsung di tempat. Masukkan jumlah uang yang diterima.</p>
                    <p class="mt-1 hidden text-xs leading-relaxed text-zinc-500" data-pos-payment-help-digital>Pilih QRIS, transfer bank, e-wallet, atau metode lain yang aktif di checkout Duitku. Minimal Rp10.000.</p>
                </div>
                <div>
                    <label for="catatan-pos" class="label-admin block">Catatan</label>
                    <textarea id="catatan-pos" name="catatan" placeholder="Tambahkan catatan transaksi" class="input-admin mt-1" rows="3">{{ $formAktif ? old('catatan') : '' }}</textarea>
                </div>
            </div>

            <button class="tombol-utama mt-5 w-full py-3" data-pos-submit>
                <x-lucide-check class="mr-2 h-4 w-4" aria-hidden="true" />
                <span data-pos-submit-label>Simpan Transaksi</span>
            </button>
            <p class="sr-only" data-pos-submit-status role="status" aria-live="polite"></p>
        </section>
    </form>

    @php($menuDipilihJson = collect($menuDipilih)->map(fn ($menu) => ['id' => $menu->id, 'nama' => $menu->nama, 'kategori_menu_id' => $menu->kategori_menu_id, 'kategori' => $menu->kategori?->nama, 'harga_jual' => $menu->harga_jual, 'stok_menu' => $menu->stok_menu, 'gambar_url' => $menu->gambar_url, 'jumlah' => $jumlahDipilih[$menu->id] ?? 0])->values())
    <script type="application/json" id="pos-selected-state">@json($menuDipilihJson)</script>

    <template id="template-pos-menu-card">
        <article class="pos-menu-card group min-w-0" data-pos-item>
            <div class="mb-3 aspect-[4/3] overflow-hidden rounded-lg bg-emerald-50">
                <img alt="" loading="lazy" class="hidden h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]" data-pos-menu-image>
                <div class="flex h-full flex-col items-center justify-center gap-2 text-emerald-800/60" data-pos-menu-no-image>
                    <x-lucide-utensils class="h-7 w-7" aria-hidden="true" />
                    <span class="text-xs font-medium">Foto belum tersedia</span>
                </div>
            </div>
            <div class="flex min-h-24 flex-col justify-between gap-3">
                <div class="min-w-0">
                    <h4 class="truncate text-sm font-bold text-zinc-900" data-pos-menu-name></h4>
                    <p class="mt-1 text-sm font-bold text-emerald-800" data-pos-menu-price></p>
                    <p class="mt-1 text-xs text-zinc-500" data-pos-menu-stock></p>
                </div>
                <div class="flex items-center justify-between gap-2 border-t border-zinc-100 pt-2">
                    <label class="text-xs font-semibold text-zinc-600" data-pos-menu-quantity-label>Jumlah</label>
                    <input type="number" min="0" placeholder="0" class="input-admin-ringkas w-20 text-right" data-pos-jumlah>
                </div>
            </div>
        </article>
    </template>
    <template id="template-pos-cart-empty">
        <div class="py-3 text-center">
            <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-white text-emerald-700" aria-hidden="true"><x-lucide-shopping-basket class="h-5 w-5" /></span>
            <p class="mt-2 text-sm font-semibold text-zinc-700">Keranjang masih kosong</p>
            <p class="mt-1 text-xs text-zinc-500">Pilih menu dan masukkan jumlah untuk mulai.</p>
        </div>
    </template>
    <template id="template-pos-no-menu">
        <div class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50/50 p-8 text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-emerald-700 shadow-sm" aria-hidden="true"><x-lucide-utensils class="h-6 w-6" /></span>
            <p class="mt-3 text-sm font-semibold text-zinc-800">Belum ada menu aktif</p>
            <p class="mt-1 text-sm text-zinc-500">Menu aktif akan muncul di sini untuk ditambahkan ke pesanan.</p>
        </div>
    </template>
@endsection
