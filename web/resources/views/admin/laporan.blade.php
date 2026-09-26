@extends('layouts.admin', ['judul' => $judul])

@section('konten')
    <section class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 p-5 text-white shadow-lg shadow-emerald-950/10 sm:p-7">
        <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full border border-white/10"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -right-2 -top-12 h-40 w-40 rounded-full border border-white/10"></div>
        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="mb-1 text-xs font-bold uppercase tracking-[0.16em] text-emerald-200">Ringkasan penjualan</p>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $judul }}</h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-emerald-50/85">Tinjau transaksi dan penjualan menu sesuai periode dan filter yang dipilih.</p>
            </div>
            <span class="inline-flex min-h-9 w-fit items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-sm font-semibold text-white">
                <span class="h-2 w-2 rounded-full bg-emerald-300" aria-hidden="true"></span>
                {{ $mode === 'harian' ? 'Laporan harian' : 'Laporan bulanan' }}
            </span>
        </div>
    </section>

    <section class="panel-admin mt-5 border-emerald-100/80 bg-white">
        <div class="mb-4">
            <p class="mb-1 text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Periode dan penyaringan</p>
            <h2 class="judul-panel text-lg">Filter laporan</h2>
            <p class="teks-redup mt-1">Pilih periode, status transaksi, metode pembayaran, atau kasir.</p>
        </div>

        <form method="get" class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-4 sm:p-5">
            <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(150px,1.15fr)_minmax(130px,1fr)_minmax(140px,1fr)_minmax(150px,1fr)]">
                <div class="min-w-0">
                    @if ($mode === 'harian')
                        <label for="laporan-tanggal" class="label-admin mb-1 block">Tanggal laporan</label>
                        <input id="laporan-tanggal" name="tanggal" type="date" value="{{ $tanggal }}" class="input-admin min-w-0">
                    @else
                        <label for="laporan-bulan" class="label-admin mb-1 block">Bulan laporan</label>
                        <input id="laporan-bulan" name="bulan" type="month" value="{{ $bulan }}" class="input-admin min-w-0">
                    @endif
                </div>
                <div class="min-w-0">
                    <label for="laporan-status" class="label-admin mb-1 block">Status transaksi</label>
                    <select id="laporan-status" name="status" class="input-admin">
                        <option value="semua" @selected($filter['status'] === 'semua')>Semua status</option>
                        <option value="selesai" @selected($filter['status'] === 'selesai')>Selesai</option>
                        <option value="dibatalkan" @selected($filter['status'] === 'dibatalkan')>Dibatalkan</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="laporan-metode" class="label-admin mb-1 block">Metode pembayaran</label>
                    <select id="laporan-metode" name="metode_pembayaran" class="input-admin">
                        <option value="semua" @selected($filter['metode_pembayaran'] === 'semua')>Semua metode</option>
                        <option value="tunai" @selected($filter['metode_pembayaran'] === 'tunai')>Tunai</option>
                        <option value="qris" @selected($filter['metode_pembayaran'] === 'qris')>QRIS</option>
                        <option value="debit" @selected($filter['metode_pembayaran'] === 'debit')>Debit</option>
                        <option value="duitku" @selected($filter['metode_pembayaran'] === 'duitku')>Duitku</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="laporan-kasir" class="label-admin mb-1 block">Kasir</label>
                    <select id="laporan-kasir" name="kasir" class="input-admin">
                        <option value="">Semua kasir</option>
                        @foreach ($daftarKasir as $kasir)
                            <option value="{{ $kasir->id }}" @selected((string) $filter['kasir'] === (string) $kasir->id)>{{ $kasir->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-4 flex flex-col gap-2 border-t border-emerald-100 pt-4 sm:flex-row sm:justify-end">
                <button type="submit" class="tombol-utama min-h-10 w-full sm:w-auto">
                    <x-lucide-list-filter class="mr-2 h-4 w-4" aria-hidden="true" />
                    Tampilkan laporan
                </button>
                <a href="{{ route('laporan.export', request()->query()) }}" class="tombol-sekunder min-h-10 w-full border-emerald-200 bg-white text-emerald-800 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-950 focus:ring-emerald-200 sm:w-auto">
                    <x-lucide-file-down class="mr-2 h-4 w-4" aria-hidden="true" />
                    Export CSV
                </a>
            </div>
        </form>
    </section>

    <section class="panel-admin mt-5" aria-labelledby="ringkasan-laporan">
        <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="mb-1 text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Ikhtisar</p>
                <h2 id="ringkasan-laporan" class="judul-panel text-lg">Ringkasan transaksi</h2>
            </div>
            <p class="text-xs text-zinc-500">Mengikuti filter yang sedang dipilih</p>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
            <article class="min-w-0 rounded-xl border border-sky-100 bg-sky-50/50 p-3.5 sm:p-4">
                <p class="text-xs font-semibold text-sky-800 sm:text-sm">Total transaksi</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-zinc-950">{{ number_format($ringkasan['jumlah_transaksi'], 0, ',', '.') }}</p>
            </article>
            <article class="min-w-0 rounded-xl border border-emerald-100 bg-emerald-50/60 p-3.5 sm:p-4">
                <p class="text-xs font-semibold text-emerald-800 sm:text-sm">Selesai</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-zinc-950">{{ number_format($ringkasan['jumlah_selesai'], 0, ',', '.') }}</p>
            </article>
            <article class="min-w-0 rounded-xl border border-red-100 bg-red-50/50 p-3.5 sm:p-4">
                <p class="text-xs font-semibold text-red-800 sm:text-sm">Dibatalkan</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-zinc-950">{{ number_format($ringkasan['jumlah_dibatalkan'], 0, ',', '.') }}</p>
            </article>
            <article class="min-w-0 rounded-xl border border-zinc-200 bg-zinc-50 p-3.5 sm:p-4">
                <p class="text-xs font-semibold text-zinc-600 sm:text-sm">Bruto</p>
                <p class="mt-2 break-words text-lg font-bold tabular-nums text-zinc-950 sm:text-xl">Rp {{ number_format($ringkasan['total_bruto'], 0, ',', '.') }}</p>
            </article>
            <article class="min-w-0 rounded-xl border border-amber-100 bg-amber-50/60 p-3.5 sm:p-4">
                <p class="text-xs font-semibold text-amber-800 sm:text-sm">Diskon</p>
                <p class="mt-2 break-words text-lg font-bold tabular-nums text-zinc-950 sm:text-xl">Rp {{ number_format($ringkasan['total_diskon'], 0, ',', '.') }}</p>
            </article>
            <article class="min-w-0 rounded-xl border border-emerald-200 bg-emerald-100/60 p-3.5 sm:p-4">
                <p class="text-xs font-semibold text-emerald-900 sm:text-sm">Bersih</p>
                <p class="mt-2 break-words text-lg font-bold tabular-nums text-emerald-950 sm:text-xl">Rp {{ number_format($ringkasan['total_bersih'], 0, ',', '.') }}</p>
            </article>
        </div>
    </section>

    <section class="panel-admin mt-5 min-w-0" aria-labelledby="transaksi-laporan">
        <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="mb-1 text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Riwayat</p>
                <h2 id="transaksi-laporan" class="judul-panel text-lg">Transaksi pada periode ini</h2>
            </div>
            <p class="text-xs text-zinc-500">{{ number_format($ringkasan['jumlah_transaksi'], 0, ',', '.') }} transaksi</p>
        </div>

        <div class="tabel-bungkus" role="region" tabindex="0" aria-label="Tabel transaksi laporan, geser horizontal untuk melihat semua kolom">
            <table class="tabel-admin min-w-[760px]">
                <caption class="sr-only">Daftar transaksi sesuai periode dan filter laporan yang dipilih</caption>
                <thead><tr><th scope="col">Kode transaksi</th><th scope="col">Tanggal dan waktu</th><th scope="col">Kasir</th><th scope="col">Metode pembayaran</th><th scope="col" class="text-right">Total dibayar</th><th scope="col">Status</th></tr></thead>
                <tbody>
                @forelse ($daftarTransaksi as $transaksi)
                    @php($labelMetode = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit', 'duitku' => 'Duitku'][$transaksi->metode_pembayaran] ?? ucfirst($transaksi->metode_pembayaran))
                    <tr>
                        <td class="whitespace-nowrap font-semibold text-zinc-950">{{ $transaksi->kode_transaksi }}</td>
                        <td class="whitespace-nowrap">{{ $transaksi->tanggal_transaksi->format('d/m/Y H:i') }}</td>
                        <td>{{ $transaksi->nama_kasir }}</td>
                        <td>{{ $labelMetode }}</td>
                        <td class="whitespace-nowrap text-right font-semibold text-zinc-950">Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</td>
                        <td><span class="badge-status {{ $transaksi->status === 'selesai' ? 'badge-selesai' : 'badge-dibatalkan' }}">{{ ucfirst($transaksi->status) }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center">
                            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700" aria-hidden="true"><x-lucide-receipt-text class="h-5 w-5" /></span>
                            <p class="mt-3 font-semibold text-zinc-700">Belum ada transaksi</p>
                            <p class="mt-1 text-sm text-zinc-500">Coba ubah periode atau filter untuk melihat transaksi.</p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($daftarTransaksi->hasPages())
            <nav class="mt-4 border-t border-zinc-100 pt-4" aria-label="Navigasi halaman transaksi laporan">
                <p class="mb-3 text-xs text-zinc-500">Menampilkan {{ $daftarTransaksi->firstItem() ?? 0 }}–{{ $daftarTransaksi->lastItem() ?? 0 }} dari {{ number_format($ringkasan['jumlah_transaksi'], 0, ',', '.') }} transaksi.</p>
                {{ $daftarTransaksi->links() }}
            </nav>
        @endif
    </section>

    <section class="panel-admin mt-5 min-w-0" aria-labelledby="menu-terlaris">
        <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="mb-1 text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Menu</p>
                <h2 id="menu-terlaris" class="judul-panel text-lg">Penjualan per menu</h2>
                <p class="teks-redup mt-1">10 menu teratas dari transaksi selesai pada filter aktif.</p>
            </div>
        </div>

        <div class="tabel-bungkus" role="region" tabindex="0" aria-label="Tabel penjualan menu, geser horizontal untuk melihat semua kolom">
            <table class="tabel-admin min-w-[500px]">
                <caption class="sr-only">10 menu teratas berdasarkan jumlah terjual dan total penjualan</caption>
                <thead><tr><th scope="col">Menu</th><th scope="col" class="text-right">Jumlah terjual</th><th scope="col" class="text-right">Total penjualan</th></tr></thead>
                <tbody>
                @forelse ($penjualanPerMenu as $penjualan)
                    <tr>
                        <td class="font-semibold text-zinc-950">{{ $penjualan->nama_menu }}</td>
                        <td class="whitespace-nowrap text-right tabular-nums">{{ number_format($penjualan->jumlah_terjual, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap text-right font-semibold text-zinc-950">Rp {{ number_format($penjualan->total_penjualan, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-12 text-center">
                            <p class="font-semibold text-zinc-700">Belum ada penjualan menu</p>
                            <p class="mt-1 text-sm text-zinc-500">Penjualan menu akan muncul setelah ada transaksi selesai pada filter ini.</p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
