@extends('layouts.admin', ['judul' => 'Transaksi'])

@section('konten')
    <section class="panel-admin">
        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700">Penjualan</p>
                <h2 class="judul-panel text-lg">Daftar Transaksi</h2>
                <p class="teks-redup mt-1">Telusuri transaksi dan buka detail pembayaran.</p>
            </div>
            <div class="inline-flex w-fit items-center gap-2 rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-800" aria-live="polite">
                <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                {{ number_format($daftarTransaksi->total(), 0, ',', '.') }} transaksi
            </div>
        </div>

        <form method="get" class="mb-5 rounded-xl border border-emerald-100/80 bg-emerald-50/30 p-4 sm:p-5">
            <div class="mb-3 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-900">Cari dan saring</h3>
                    <p class="mt-0.5 text-xs text-zinc-500">Gabungkan kata kunci, status, metode, kasir, dan tanggal.</p>
                </div>
            </div>
            <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-7">
                <div class="min-w-0 sm:col-span-2 xl:col-span-2">
                    <label for="transaksi-cari" class="label-admin mb-1 block">Kata kunci</label>
                    <input id="transaksi-cari" name="cari" value="{{ $filter['cari'] }}" placeholder="Kode transaksi, kasir, atau catatan" class="input-admin" autocomplete="off">
                </div>
                <div class="min-w-0">
                    <label for="transaksi-status" class="label-admin mb-1 block">Status</label>
                    <select id="transaksi-status" name="status" class="input-admin">
                        <option value="semua" @selected($filter['status'] === 'semua')>Semua status</option>
                        <option value="selesai" @selected($filter['status'] === 'selesai')>Selesai</option>
                        <option value="dibatalkan" @selected($filter['status'] === 'dibatalkan')>Dibatalkan</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="transaksi-metode" class="label-admin mb-1 block">Metode bayar</label>
                    <select id="transaksi-metode" name="metode_pembayaran" class="input-admin">
                        <option value="semua" @selected($filter['metode_pembayaran'] === 'semua')>Semua metode</option>
                        <option value="tunai" @selected($filter['metode_pembayaran'] === 'tunai')>Tunai</option>
                        <option value="qris" @selected($filter['metode_pembayaran'] === 'qris')>QRIS</option>
                        <option value="debit" @selected($filter['metode_pembayaran'] === 'debit')>Debit</option>
                        <option value="duitku" @selected($filter['metode_pembayaran'] === 'duitku')>Duitku</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="transaksi-kasir" class="label-admin mb-1 block">Kasir</label>
                    <select id="transaksi-kasir" name="kasir" class="input-admin">
                        <option value="">Semua kasir</option>
                        @foreach ($daftarKasir as $kasir)
                            <option value="{{ $kasir->id }}" @selected((string) $filter['kasir'] === (string) $kasir->id)>{{ $kasir->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid min-w-0 grid-cols-2 gap-2 sm:col-span-2 xl:col-span-2">
                    <div class="min-w-0">
                        <label for="transaksi-tanggal-dari" class="label-admin mb-1 block">Dari tanggal</label>
                        <input id="transaksi-tanggal-dari" name="tanggal_dari" type="date" value="{{ $filter['tanggal_dari'] }}" class="input-admin min-w-0">
                    </div>
                    <div class="min-w-0">
                        <label for="transaksi-tanggal-sampai" class="label-admin mb-1 block">Sampai tanggal</label>
                        <input id="transaksi-tanggal-sampai" name="tanggal_sampai" type="date" value="{{ $filter['tanggal_sampai'] }}" class="input-admin min-w-0">
                    </div>
                </div>
                <div class="flex items-end sm:col-span-2 xl:col-span-7">
                    <button type="submit" class="tombol-utama min-h-10 w-full sm:w-auto">
                        <svg class="mr-2 h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M3 4.75A1.75 1.75 0 0 1 4.75 3h10.5A1.75 1.75 0 0 1 17 4.75v.19c0 .46-.183.9-.508 1.227L12 10.66v4.59a.75.75 0 0 1-1.08.67l-2-1A.75.75 0 0 1 8.5 14.25v-3.59L4.008 6.167A1.74 1.74 0 0 1 3.5 4.94v-.19Zm1.75-.25a.25.25 0 0 0-.25.25v.19c0 .066.026.13.073.177l4.707 4.708a.75.75 0 0 1 .22.53v3.437l1 .5V10.35a.75.75 0 0 1 .22-.53l4.707-4.708a.25.25 0 0 0 .073-.177v-.19a.25.25 0 0 0-.25-.25H4.75Z" clip-rule="evenodd" />
                        </svg>
                        Terapkan filter
                    </button>
                </div>
            </div>
        </form>

        <div class="mb-3 flex items-center justify-between gap-3">
            <h3 class="text-sm font-semibold text-zinc-900">Riwayat transaksi</h3>
            <p class="text-xs text-zinc-500">Terbaru lebih dulu</p>
        </div>

        <div class="tabel-bungkus" role="region" tabindex="0" aria-label="Tabel riwayat transaksi, geser horizontal untuk melihat kolom lainnya">
            <table class="tabel-admin min-w-[720px]">
                <caption class="sr-only">Riwayat transaksi, diurutkan dari tanggal terbaru</caption>
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Tanggal dan waktu</th>
                        <th scope="col">Kasir</th>
                        <th scope="col">Metode bayar</th>
                        <th scope="col" class="text-right">Total</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($daftarTransaksi as $transaksi)
                    @php($labelMetode = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit', 'duitku' => 'Duitku'][$transaksi->metode_pembayaran] ?? ucfirst($transaksi->metode_pembayaran))
                    <tr>
                        <td class="whitespace-nowrap font-semibold text-zinc-950">{{ $transaksi->kode_transaksi }}</td>
                        <td class="whitespace-nowrap">{{ $transaksi->tanggal_transaksi->format('d/m/Y H:i') }}</td>
                        <td>{{ $transaksi->nama_kasir }}</td>
                        <td>{{ $labelMetode }}</td>
                        <td class="whitespace-nowrap text-right font-semibold text-zinc-950">Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge-status {{ $transaksi->status === 'selesai' ? 'badge-selesai' : 'badge-dibatalkan' }}">{{ ucfirst($transaksi->status) }}</span>
                        </td>
                        <td class="text-right"><a href="{{ route('transaksi.detail', $transaksi) }}" class="tautan-aksi whitespace-nowrap">Lihat detail<span class="sr-only"> transaksi {{ $transaksi->kode_transaksi }}</span></a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center">
                            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700" aria-hidden="true"><x-lucide-receipt-text class="h-5 w-5" /></span>
                            <p class="mt-3 font-semibold text-zinc-700">Belum ada transaksi</p>
                            <p class="mt-1 text-sm text-zinc-500">Transaksi yang cocok dengan filter akan muncul di sini.</p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($daftarTransaksi->hasPages())
            <nav class="mt-5 border-t border-zinc-100 pt-4" aria-label="Navigasi halaman transaksi">
                {{ $daftarTransaksi->links() }}
            </nav>
        @endif
    </section>
@endsection
