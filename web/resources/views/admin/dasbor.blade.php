@extends('layouts.admin', ['judul' => 'Dasbor'])

@section('konten')
    <section class="relative isolate mb-5 overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-700 p-5 text-white shadow-lg shadow-emerald-950/15 sm:p-7">
        <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full border border-white/10"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -right-2 -top-12 h-40 w-40 rounded-full border border-white/10"></div>
        <div class="relative flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-100">
                    <x-lucide-calendar-days class="h-4 w-4" aria-hidden="true" />
                    {{ now()->translatedFormat('l, d F Y') }}
                </p>
                <h2 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Pantau operasional toko hari ini</h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-emerald-50/85 sm:text-base">Lihat penjualan, transaksi, dan kesiapan menu Soto Saben dalam satu ringkasan.</p>
            </div>
            <a href="{{ route('pos') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-emerald-900 shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-50 focus:outline-none focus:ring-4 focus:ring-white/30">
                <x-lucide-monitor-cog class="h-4 w-4" aria-hidden="true" />
                Buka POS
                <x-lucide-arrow-up-right class="h-4 w-4" aria-hidden="true" />
            </a>
        </div>

        <nav aria-label="Akses cepat" class="relative mt-6 grid gap-2 border-t border-white/15 pt-4 sm:grid-cols-3">
            <a href="{{ route('transaksi') }}" class="group flex min-h-11 items-center justify-between gap-3 rounded-lg bg-white/10 px-3 py-2.5 text-sm font-medium text-white transition hover:bg-white/15 focus:outline-none focus:ring-2 focus:ring-white/70">
                <span class="flex min-w-0 items-center gap-2.5">
                    <x-lucide-receipt-text class="h-4 w-4 shrink-0 text-emerald-100" aria-hidden="true" />
                    <span class="truncate">Riwayat Transaksi</span>
                </span>
                <x-lucide-arrow-right class="h-4 w-4 shrink-0 text-emerald-100 transition group-hover:translate-x-0.5" aria-hidden="true" />
            </a>
            <a href="{{ route('menu') }}" class="group flex min-h-11 items-center justify-between gap-3 rounded-lg bg-white/10 px-3 py-2.5 text-sm font-medium text-white transition hover:bg-white/15 focus:outline-none focus:ring-2 focus:ring-white/70">
                <span class="flex min-w-0 items-center gap-2.5">
                    <x-lucide-utensils class="h-4 w-4 shrink-0 text-emerald-100" aria-hidden="true" />
                    <span class="truncate">Kelola Menu</span>
                </span>
                <x-lucide-arrow-right class="h-4 w-4 shrink-0 text-emerald-100 transition group-hover:translate-x-0.5" aria-hidden="true" />
            </a>
            <a href="{{ route('laporan.harian') }}" class="group flex min-h-11 items-center justify-between gap-3 rounded-lg bg-white/10 px-3 py-2.5 text-sm font-medium text-white transition hover:bg-white/15 focus:outline-none focus:ring-2 focus:ring-white/70">
                <span class="flex min-w-0 items-center gap-2.5">
                    <x-lucide-chart-no-axes-combined class="h-4 w-4 shrink-0 text-emerald-100" aria-hidden="true" />
                    <span class="truncate">Laporan Harian</span>
                </span>
                <x-lucide-arrow-right class="h-4 w-4 shrink-0 text-emerald-100 transition group-hover:translate-x-0.5" aria-hidden="true" />
            </a>
        </nav>
    </section>

    <livewire:ringkasan-dasbor />

    @php
        $dataGrafikDashboard = [
            'penjualanMingguan' => [
                'labels' => $grafikPenjualanMingguan->pluck('label'),
                'penjualan' => $grafikPenjualanMingguan->pluck('total_penjualan'),
                'transaksi' => $grafikPenjualanMingguan->pluck('jumlah_transaksi'),
            ],
            'metodePembayaran' => [
                'labels' => $grafikMetodePembayaran->pluck('label'),
                'jumlah' => $grafikMetodePembayaran->pluck('jumlah_transaksi'),
                'total' => $grafikMetodePembayaran->pluck('total_penjualan'),
            ],
        ];
    @endphp

    <script type="application/json" id="data-grafik-dashboard">
        @json($dataGrafikDashboard)
    </script>

    <div class="mt-5 grid gap-5 xl:grid-cols-[1.35fr_0.65fr]">
        <section class="panel-admin">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="mb-1 text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Performa</p>
                    <h2 class="judul-panel">Tren Penjualan 7 Hari</h2>
                    <p id="deskripsi-grafik-penjualan" class="teks-redup mt-1">Total penjualan dan jumlah transaksi selesai.</p>
                </div>
                <span class="badge-status badge-netral self-start">7 hari</span>
            </div>
            @if ($grafikPenjualanMingguan->sum('jumlah_transaksi') > 0)
                <div class="grafik-dashboard relative h-64 sm:h-72">
                    <canvas id="grafik-penjualan-mingguan" aria-label="Grafik tren penjualan 7 hari" aria-describedby="deskripsi-grafik-penjualan data-grafik-penjualan-teks" role="img"></canvas>
                </div>
            @else
                <div class="flex min-h-64 flex-col items-center justify-center rounded-xl border border-dashed border-zinc-200 bg-zinc-50/70 px-5 py-8 text-center sm:min-h-72">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-emerald-700 shadow-sm ring-1 ring-zinc-100" aria-hidden="true">
                        <x-lucide-chart-no-axes-combined class="h-6 w-6" />
                    </span>
                    <p class="mt-4 font-semibold text-zinc-800">Belum ada transaksi selesai dalam 7 hari terakhir</p>
                    <p class="mt-1 max-w-sm text-sm leading-5 text-zinc-500">Grafik akan terisi setelah transaksi selesai tercatat dalam 7 hari terakhir.</p>
                    <a href="{{ route('pos') }}" class="tombol-sekunder mt-4 min-h-10 gap-2">
                        Mulai transaksi
                        <x-lucide-arrow-up-right class="h-4 w-4" aria-hidden="true" />
                    </a>
                </div>
            @endif
            <table id="data-grafik-penjualan-teks" class="sr-only">
                <caption>Data penjualan harian selama 7 hari</caption>
                <thead>
                    <tr><th scope="col">Tanggal</th><th scope="col">Penjualan</th><th scope="col">Transaksi selesai</th></tr>
                </thead>
                <tbody>
                    @foreach ($grafikPenjualanMingguan as $hari)
                        <tr>
                            <th scope="row">{{ $hari['label'] }}</th>
                            <td>Rp {{ number_format($hari['total_penjualan'], 0, ',', '.') }}</td>
                            <td>{{ $hari['jumlah_transaksi'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="panel-admin">
            <div class="mb-4">
                <p class="mb-1 text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Pembayaran</p>
                <h2 class="judul-panel">Metode Pembayaran</h2>
                <p id="deskripsi-grafik-metode" class="teks-redup mt-1">Komposisi transaksi selesai bulan ini.</p>
            </div>
            @if ($grafikMetodePembayaran->sum('jumlah_transaksi') > 0)
                <div class="grafik-dashboard relative mx-auto h-64 max-w-sm sm:h-72">
                    <canvas id="grafik-metode-pembayaran" aria-label="Grafik metode pembayaran bulan ini" aria-describedby="deskripsi-grafik-metode data-grafik-metode-teks" role="img"></canvas>
                </div>
            @else
                <div class="flex min-h-64 flex-col items-center justify-center rounded-xl border border-dashed border-zinc-200 bg-zinc-50/70 px-5 py-8 text-center sm:min-h-72">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-emerald-700 shadow-sm ring-1 ring-zinc-100" aria-hidden="true">
                        <x-lucide-wallet-cards class="h-6 w-6" />
                    </span>
                    <p class="mt-4 font-semibold text-zinc-800">Belum ada transaksi selesai bulan ini</p>
                    <p class="mt-1 max-w-sm text-sm leading-5 text-zinc-500">Ringkasan metode pembayaran akan muncul setelah transaksi selesai tercatat.</p>
                    <a href="{{ route('transaksi') }}" class="tombol-sekunder mt-4 min-h-10 gap-2">
                        Lihat riwayat transaksi
                        <x-lucide-arrow-up-right class="h-4 w-4" aria-hidden="true" />
                    </a>
                </div>
            @endif
            <table id="data-grafik-metode-teks" class="sr-only">
                <caption>Rincian transaksi selesai berdasarkan metode pembayaran bulan ini</caption>
                <thead>
                    <tr><th scope="col">Metode pembayaran</th><th scope="col">Transaksi</th><th scope="col">Penjualan</th></tr>
                </thead>
                <tbody>
                    @foreach ($grafikMetodePembayaran as $metode)
                        <tr>
                            <th scope="row">{{ $metode['label'] }}</th>
                            <td>{{ $metode['jumlah_transaksi'] }}</td>
                            <td>Rp {{ number_format($metode['total_penjualan'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($grafikMetodePembayaran->sum('jumlah_transaksi') > 0)
                <div class="mt-4 grid gap-2 sm:grid-cols-3">
                    @foreach ($grafikMetodePembayaran as $metode)
                        <div class="rounded-lg border border-zinc-100 bg-zinc-50/80 px-2.5 py-2 text-center">
                            <div class="text-xs font-semibold text-zinc-800">{{ $metode['label'] }}</div>
                            <div class="mt-1 text-xs text-zinc-500">{{ $metode['jumlah_transaksi'] }} transaksi</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-[1.25fr_0.75fr]">
        <section class="panel-admin">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="mb-1 text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Aktivitas terbaru</p>
                    <h2 class="judul-panel">Transaksi Terbaru</h2>
                    <p class="teks-redup mt-1">Penjualan terakhir yang tercatat di toko.</p>
                </div>
                <a href="{{ route('transaksi') }}" class="tombol-sekunder min-h-10 gap-2 self-start sm:self-auto">
                    Lihat Semua
                    <x-lucide-arrow-up-right class="h-4 w-4" aria-hidden="true" />
                </a>
            </div>
            <div class="tabel-bungkus" role="region" tabindex="0" aria-label="Tabel transaksi terbaru, geser horizontal untuk melihat semua kolom">
                <table class="tabel-admin">
                    <caption class="sr-only">Maksimal delapan transaksi terbaru beserta kasir, waktu, total, status, dan tautan detail.</caption>
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Kasir</th>
                            <th scope="col">Waktu</th>
                            <th scope="col" class="text-right">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($transaksiTerbaru as $transaksi)
                        <tr>
                            <td class="whitespace-nowrap font-semibold text-zinc-950">{{ $transaksi->kode_transaksi }}</td>
                            <td class="whitespace-nowrap">{{ $transaksi->nama_kasir }}</td>
                            <td class="whitespace-nowrap">{{ $transaksi->tanggal_transaksi->format('d/m/Y H:i') }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-zinc-950">Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge-status {{ $transaksi->status === 'selesai' ? 'badge-selesai' : ($transaksi->status === 'menunggu_pembayaran' ? 'badge-netral' : 'badge-dibatalkan') }}">{{ ucfirst(str_replace('_', ' ', $transaksi->status)) }}</span>
                            </td>
                            <td class="text-right"><a href="{{ route('transaksi.detail', $transaksi) }}" class="tautan-aksi whitespace-nowrap">Detail</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center">
                                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700" aria-hidden="true"><x-lucide-receipt-text class="h-5 w-5" /></span>
                                <p class="mt-3 font-semibold text-zinc-700">Belum ada transaksi</p>
                                <p class="mt-1 text-sm text-zinc-500">Transaksi yang tercatat akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel-admin">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="mb-1 text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Kesiapan toko</p>
                    <h2 class="judul-panel">Status Operasional</h2>
                    <p class="teks-redup mt-1">Pantau menu yang perlu disiapkan dan bahan aktif. Daftar menampilkan maksimal 5 item per bagian.</p>
                </div>
                <a href="{{ route('menu') }}" class="tautan-aksi inline-flex min-h-10 items-center gap-1.5 self-start text-sm">
                    Kelola Menu
                    <x-lucide-arrow-up-right class="h-4 w-4" aria-hidden="true" />
                </a>
            </div>
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-1">
                <div>
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2 text-sm font-semibold text-zinc-950">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                <x-lucide-package-x class="h-4 w-4" aria-hidden="true" />
                            </span>
                            Menu Habis
                        </div>
                        <span class="badge-status badge-netral">{{ $menuHabis->count() === 5 ? '5 ditampilkan' : $menuHabis->count() . ' item' }}</span>
                    </div>
                    <div class="divide-y divide-zinc-100">
                        @forelse ($menuHabis as $menu)
                            <div class="flex items-center justify-between gap-3 py-3 text-sm">
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-zinc-900">{{ $menu->nama }}</div>
                                    <div class="text-xs text-zinc-500">Stok habis</div>
                                </div>
                                <span class="badge-status badge-dibatalkan" aria-label="Stok: {{ $menu->stok_menu }}">{{ $menu->stok_menu }}</span>
                            </div>
                        @empty
                            <div class="flex items-center gap-2 py-4 text-sm text-zinc-500">
                                <x-lucide-circle-check class="h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" />
                                <span>Tidak ada menu yang kehabisan stok.</span>
                            </div>
                        @endforelse
                    </div>
                </div>
                <div>
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2 text-sm font-semibold text-zinc-950">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                <x-lucide-warehouse class="h-4 w-4" aria-hidden="true" />
                            </span>
                            Bahan Aktif
                        </div>
                        <span class="badge-status badge-netral">{{ $bahanAktif->count() === 5 ? '5 ditampilkan' : $bahanAktif->count() . ' item' }}</span>
                    </div>
                    <div class="divide-y divide-zinc-100">
                        @forelse ($bahanAktif as $bahan)
                            <div class="flex items-center justify-between gap-3 py-3 text-sm">
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-zinc-900">{{ $bahan->nama }}</div>
                                    <div class="text-xs text-zinc-500">Satuan: {{ $bahan->satuan }}</div>
                                </div>
                                <span class="badge-status badge-selesai">Aktif</span>
                            </div>
                        @empty
                            <div class="flex items-center gap-2 py-4 text-sm text-zinc-500">
                                <x-lucide-package-search class="h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true" />
                                <span>Belum ada bahan aktif untuk dipantau.</span>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
