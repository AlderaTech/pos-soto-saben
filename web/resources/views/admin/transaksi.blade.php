@extends('layouts.admin', ['judul' => 'Transaksi'])

@section('konten')
    <section class="panel-admin">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="judul-panel">Daftar Transaksi</h2>
                <p class="teks-redup mt-1">Riwayat transaksi terbaru diurutkan dari yang paling baru.</p>
            </div>
            <span class="badge-status badge-netral">{{ $daftarTransaksi->total() }} transaksi</span>
        </div>
        <form method="get" class="mb-4 grid gap-3 lg:grid-cols-[1fr_150px_150px_180px_160px_160px_auto]">
            <input name="cari" value="{{ $filter['cari'] }}" placeholder="Cari kode, kasir, catatan" class="input-admin">
            <select name="status" class="input-admin">
                <option value="semua" @selected($filter['status'] === 'semua')>Semua status</option>
                <option value="selesai" @selected($filter['status'] === 'selesai')>Selesai</option>
                <option value="dibatalkan" @selected($filter['status'] === 'dibatalkan')>Dibatalkan</option>
            </select>
            <select name="metode_pembayaran" class="input-admin">
                <option value="semua" @selected($filter['metode_pembayaran'] === 'semua')>Semua metode</option>
                <option value="tunai" @selected($filter['metode_pembayaran'] === 'tunai')>Tunai</option>
                <option value="qris" @selected($filter['metode_pembayaran'] === 'qris')>QRIS</option>
                <option value="debit" @selected($filter['metode_pembayaran'] === 'debit')>Debit</option>
            </select>
            <select name="kasir" class="input-admin">
                <option value="">Semua kasir</option>
                @foreach ($daftarKasir as $kasir)
                    <option value="{{ $kasir->id }}" @selected((string) $filter['kasir'] === (string) $kasir->id)>{{ $kasir->nama }}</option>
                @endforeach
            </select>
            <input name="tanggal_dari" type="date" value="{{ $filter['tanggal_dari'] }}" class="input-admin">
            <input name="tanggal_sampai" type="date" value="{{ $filter['tanggal_sampai'] }}" class="input-admin">
            <button class="tombol-sekunder">Terapkan</button>
        </form>
        <div class="tabel-bungkus">
            <table class="tabel-admin">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th>Metode</th>
                        <th class="text-right">Total</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($daftarTransaksi as $transaksi)
                    <tr>
                        <td class="font-semibold text-zinc-950">{{ $transaksi->kode_transaksi }}</td>
                        <td>{{ $transaksi->tanggal_transaksi->format('d/m/Y H:i') }}</td>
                        <td>{{ $transaksi->nama_kasir }}</td>
                        <td class="uppercase">{{ $transaksi->metode_pembayaran }}</td>
                        <td class="text-right font-semibold text-zinc-950">Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge-status {{ $transaksi->status === 'selesai' ? 'badge-selesai' : 'badge-dibatalkan' }}">{{ ucfirst($transaksi->status) }}</span>
                        </td>
                        <td class="text-right"><a href="{{ route('transaksi.detail', $transaksi) }}" class="tautan-aksi">Detail</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-zinc-500">Belum ada transaksi.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $daftarTransaksi->links() }}</div>
    </section>
@endsection
