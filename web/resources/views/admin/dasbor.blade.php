@extends('layouts.admin', ['judul' => 'Dasbor'])

@section('konten')
    <section class="mb-6 grid gap-4 lg:grid-cols-[1fr_340px]">
        <div class="permukaan overflow-hidden">
            <div class="border-b border-zinc-100 bg-white p-4 sm:p-6">
                <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
                    <div class="max-w-2xl">
                        <p class="text-sm font-semibold text-emerald-700">{{ now()->translatedFormat('l, d F Y') }}</p>
                        <h2 class="mt-2 text-xl font-bold tracking-tight text-zinc-950 sm:text-2xl">Pantau operasional toko hari ini</h2>
                        <p class="mt-2 text-sm leading-6 text-zinc-500">Ringkasan penjualan, transaksi terakhir, dan status operasional ditampilkan dalam satu tampilan agar keputusan admin lebih cepat.</p>
                    </div>
                    <a href="{{ route('pos') }}" class="tombol-utama">Buka POS</a>
                </div>
            </div>
            <div class="grid divide-y divide-zinc-100 md:grid-cols-3 md:divide-y-0 md:divide-x">
                <a href="{{ route('transaksi') }}" class="group p-5 hover:bg-zinc-50">
                    <div class="text-sm font-semibold text-zinc-950">Riwayat Transaksi</div>
                    <div class="mt-1 text-sm text-zinc-500">Lihat dan periksa transaksi terbaru</div>
                    <div class="mt-4 text-xs font-bold uppercase tracking-wide text-emerald-700 group-hover:translate-x-1">Buka</div>
                </a>
                <a href="{{ route('menu') }}" class="group p-5 hover:bg-zinc-50">
                    <div class="text-sm font-semibold text-zinc-950">Kelola Menu</div>
                    <div class="mt-1 text-sm text-zinc-500">Perbarui harga, stok, dan status menu</div>
                    <div class="mt-4 text-xs font-bold uppercase tracking-wide text-emerald-700 group-hover:translate-x-1">Buka</div>
                </a>
                <a href="{{ route('laporan.harian') }}" class="group p-5 hover:bg-zinc-50">
                    <div class="text-sm font-semibold text-zinc-950">Laporan Harian</div>
                    <div class="mt-1 text-sm text-zinc-500">Cek performa penjualan harian</div>
                    <div class="mt-4 text-xs font-bold uppercase tracking-wide text-emerald-700 group-hover:translate-x-1">Buka</div>
                </a>
            </div>
        </div>

        <div class="panel-admin">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="judul-panel">Prioritas Admin</h2>
                    <p class="teks-redup mt-1">Item yang perlu dipantau</p>
                </div>
                <span class="badge-status badge-netral">{{ $menuHabis->count() }} item</span>
            </div>
            <div class="mt-5 space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="text-sm font-semibold text-zinc-900">Menu habis</div>
                        <div class="text-sm text-zinc-500">Perlu disiapkan ulang</div>
                    </div>
                    <div class="text-2xl font-bold text-amber-600">{{ $menuHabis->count() }}</div>
                </div>
                <div class="h-px bg-zinc-100"></div>
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="text-sm font-semibold text-zinc-900">Bahan aktif</div>
                        <div class="text-sm text-zinc-500">Referensi bahan untuk resep</div>
                    </div>
                    <div class="text-2xl font-bold text-emerald-700">{{ $bahanAktif->count() }}</div>
                </div>
            </div>
        </div>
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

    <div class="mt-6 grid gap-4 xl:grid-cols-[1.35fr_0.65fr]">
        <section class="panel-admin">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="judul-panel">Tren Penjualan 7 Hari</h2>
                    <p class="teks-redup mt-1">Total penjualan dan jumlah transaksi selesai.</p>
                </div>
                <span class="badge-status badge-netral">7 hari</span>
            </div>
            <div class="grafik-dashboard relative h-64 sm:h-72">
                <canvas id="grafik-penjualan-mingguan" aria-label="Grafik tren penjualan 7 hari" role="img"></canvas>
            </div>
            @if ($grafikPenjualanMingguan->sum('total_penjualan') <= 0)
                <p class="mt-3 rounded-md bg-zinc-50 px-3 py-2 text-sm text-zinc-500">Belum ada transaksi selesai dalam 7 hari terakhir.</p>
            @endif
        </section>

        <section class="panel-admin">
            <div class="mb-4">
                <h2 class="judul-panel">Metode Pembayaran</h2>
                <p class="teks-redup mt-1">Komposisi transaksi selesai bulan ini.</p>
            </div>
            <div class="grafik-dashboard relative mx-auto h-64 max-w-sm sm:h-72">
                <canvas id="grafik-metode-pembayaran" aria-label="Grafik metode pembayaran bulan ini" role="img"></canvas>
            </div>
            <div class="mt-4 grid gap-2 text-center text-xs sm:grid-cols-3">
                @foreach ($grafikMetodePembayaran as $metode)
                    <div class="rounded-md bg-zinc-50 px-2 py-2">
                        <div class="font-semibold text-zinc-950">{{ $metode['label'] }}</div>
                        <div class="mt-1 text-zinc-500">{{ $metode['jumlah_transaksi'] }} transaksi</div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-4 xl:grid-cols-[1.25fr_0.75fr]">
        <section class="panel-admin">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="judul-panel">Transaksi Terbaru</h2>
                    <p class="teks-redup mt-1">Aktivitas penjualan terakhir di toko</p>
                </div>
                <a href="{{ route('transaksi') }}" class="tombol-sekunder">Lihat Semua</a>
            </div>
            <div class="tabel-bungkus">
                <table class="tabel-admin">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Kasir</th>
                            <th>Waktu</th>
                            <th class="text-right">Total</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($transaksiTerbaru as $transaksi)
                        <tr>
                            <td class="font-semibold text-zinc-950">{{ $transaksi->kode_transaksi }}</td>
                            <td>{{ $transaksi->nama_kasir }}</td>
                            <td>{{ $transaksi->tanggal_transaksi->format('d/m/Y H:i') }}</td>
                            <td class="text-right font-semibold text-zinc-950">Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge-status {{ $transaksi->status === 'selesai' ? 'badge-selesai' : 'badge-dibatalkan' }}">{{ ucfirst($transaksi->status) }}</span>
                            </td>
                            <td class="text-right"><a href="{{ route('transaksi.detail', $transaksi) }}" class="tautan-aksi">Detail</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-zinc-500">Belum ada transaksi.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel-admin">
            <div class="mb-4">
                <h2 class="judul-panel">Status Operasional</h2>
                <p class="teks-redup mt-1">Menu yang habis dan bahan aktif</p>
            </div>
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-1">
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <div class="text-sm font-semibold text-zinc-950">Menu</div>
                        <span class="badge-status badge-netral">{{ $menuHabis->count() }}</span>
                    </div>
                    <div class="divide-y divide-zinc-100">
                        @forelse ($menuHabis as $menu)
                            <div class="flex items-center justify-between gap-3 py-3 text-sm">
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-zinc-900">{{ $menu->nama }}</div>
                                    <div class="text-xs text-zinc-500">Stok habis</div>
                                </div>
                                <span class="badge-status badge-dibatalkan">{{ $menu->stok_menu }}</span>
                            </div>
                        @empty
                            <div class="py-3 text-sm text-zinc-500">Tidak ada menu habis.</div>
                        @endforelse
                    </div>
                </div>
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <div class="text-sm font-semibold text-zinc-950">Bahan Aktif</div>
                        <span class="badge-status badge-netral">{{ $bahanAktif->count() }}</span>
                    </div>
                    <div class="divide-y divide-zinc-100">
                        @forelse ($bahanAktif as $bahan)
                            <div class="flex items-center justify-between gap-3 py-3 text-sm">
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-zinc-900">{{ $bahan->nama }}</div>
                                    <div class="text-xs text-zinc-500">{{ $bahan->satuan }}</div>
                                </div>
                                <span class="badge-status badge-selesai">Aktif</span>
                            </div>
                        @empty
                            <div class="py-3 text-sm text-zinc-500">Belum ada bahan aktif.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
