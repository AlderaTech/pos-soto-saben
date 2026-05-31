@extends('layouts.admin', ['judul' => $judul])

@section('konten')
    <section class="panel-admin">
        <div class="mb-4">
            <h2 class="judul-panel">Filter Laporan</h2>
            <p class="teks-redup mt-1">Pilih periode untuk melihat dan mengekspor transaksi.</p>
        </div>
        <form method="get" class="grid items-end gap-3 md:grid-cols-2 xl:grid-cols-[160px_132px_132px_minmax(150px,1fr)_96px_104px]">
            @if ($mode === 'harian')
                <label class="label-admin">Tanggal
                    <input name="tanggal" type="date" value="{{ $tanggal }}" placeholder="Pilih tanggal" class="input-admin mt-1 block">
                </label>
            @else
                <label class="label-admin">Bulan
                    <input name="bulan" type="month" value="{{ $bulan }}" placeholder="Pilih bulan" class="input-admin mt-1 block">
                </label>
            @endif
            <label class="label-admin">Status
                <select name="status" class="input-admin mt-1">
                    <option value="semua" @selected($filter['status'] === 'semua')>Semua</option>
                    <option value="selesai" @selected($filter['status'] === 'selesai')>Selesai</option>
                    <option value="dibatalkan" @selected($filter['status'] === 'dibatalkan')>Dibatalkan</option>
                </select>
            </label>
            <label class="label-admin">Metode
                <select name="metode_pembayaran" class="input-admin mt-1">
                    <option value="semua" @selected($filter['metode_pembayaran'] === 'semua')>Semua</option>
                    <option value="tunai" @selected($filter['metode_pembayaran'] === 'tunai')>Tunai</option>
                    <option value="qris" @selected($filter['metode_pembayaran'] === 'qris')>QRIS</option>
                    <option value="debit" @selected($filter['metode_pembayaran'] === 'debit')>Debit</option>
                </select>
            </label>
            <label class="label-admin">Kasir
                <select name="kasir" class="input-admin mt-1">
                    <option value="">Semua kasir</option>
                    @foreach ($daftarKasir as $kasir)
                        <option value="{{ $kasir->id }}" @selected((string) $filter['kasir'] === (string) $kasir->id)>{{ $kasir->nama }}</option>
                    @endforeach
                </select>
            </label>
            <button class="tombol-utama h-10 px-3 whitespace-nowrap">Tampilkan</button>
            <a href="{{ route('laporan.export', request()->query()) }}" class="tombol-sekunder h-10 px-3 whitespace-nowrap">Export CSV</a>
        </form>
    </section>

    <section class="panel-admin mt-4">
        <div class="mb-5 grid gap-4 md:grid-cols-3 xl:grid-cols-6">
            <div class="border-l-4 border-sky-500 pl-4"><div class="text-sm font-medium text-zinc-500">Total Transaksi</div><div class="mt-1 text-2xl font-bold text-zinc-950">{{ $ringkasan['jumlah_transaksi'] }}</div></div>
            <div class="border-l-4 border-emerald-600 pl-4"><div class="text-sm font-medium text-zinc-500">Selesai</div><div class="mt-1 text-2xl font-bold text-zinc-950">{{ $ringkasan['jumlah_selesai'] }}</div></div>
            <div class="border-l-4 border-red-600 pl-4"><div class="text-sm font-medium text-zinc-500">Dibatalkan</div><div class="mt-1 text-2xl font-bold text-zinc-950">{{ $ringkasan['jumlah_dibatalkan'] }}</div></div>
            <div class="border-l-4 border-zinc-400 pl-4"><div class="text-sm font-medium text-zinc-500">Bruto</div><div class="mt-1 text-xl font-bold text-zinc-950">Rp {{ number_format($ringkasan['total_bruto'], 0, ',', '.') }}</div></div>
            <div class="border-l-4 border-amber-500 pl-4"><div class="text-sm font-medium text-zinc-500">Diskon</div><div class="mt-1 text-xl font-bold text-zinc-950">Rp {{ number_format($ringkasan['total_diskon'], 0, ',', '.') }}</div></div>
            <div class="border-l-4 border-emerald-700 pl-4"><div class="text-sm font-medium text-zinc-500">Bersih</div><div class="mt-1 text-xl font-bold text-zinc-950">Rp {{ number_format($ringkasan['total_bersih'], 0, ',', '.') }}</div></div>
        </div>
        <div class="tabel-bungkus">
            <table class="tabel-admin">
                <thead><tr><th>Kode</th><th>Tanggal</th><th>Kasir</th><th>Metode</th><th class="text-right">Total</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($daftarTransaksi as $transaksi)
                    <tr>
                        <td class="font-semibold text-zinc-950">{{ $transaksi->kode_transaksi }}</td>
                        <td>{{ $transaksi->tanggal_transaksi->format('d/m/Y H:i') }}</td>
                        <td>{{ $transaksi->nama_kasir }}</td>
                        <td class="uppercase">{{ $transaksi->metode_pembayaran }}</td>
                        <td class="text-right font-semibold text-zinc-950">Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</td>
                        <td><span class="badge-status {{ $transaksi->status === 'selesai' ? 'badge-selesai' : 'badge-dibatalkan' }}">{{ ucfirst($transaksi->status) }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-zinc-500">Tidak ada transaksi pada periode ini.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel-admin mt-4">
        <div class="mb-4">
            <h2 class="judul-panel">Penjualan Per Menu</h2>
            <p class="teks-redup mt-1">Top 10 menu dari transaksi selesai pada filter aktif.</p>
        </div>
        <div class="tabel-bungkus">
            <table class="tabel-admin">
                <thead><tr><th>Menu</th><th class="text-right">Jumlah Terjual</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                @forelse ($penjualanPerMenu as $penjualan)
                    <tr>
                        <td class="font-semibold text-zinc-950">{{ $penjualan->nama_menu }}</td>
                        <td class="text-right">{{ $penjualan->jumlah_terjual }}</td>
                        <td class="text-right font-semibold text-zinc-950">Rp {{ number_format($penjualan->total_penjualan, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center text-zinc-500">Belum ada penjualan menu pada filter ini.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
