@extends('layouts.admin', ['judul' => 'Detail Transaksi'])

@section('konten')
    @php($formAktif = old('_form_id') === 'transaksi.batalkan.'.$transaksi->id)

    <section class="panel-admin print:border-0 print:shadow-none">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold">{{ $pengaturanToko->nama_toko ?? 'Soto Saben' }}</h2>
                <p class="text-sm text-zinc-500">{{ $pengaturanToko->alamat ?? '' }}</p>
                <p class="text-sm text-zinc-500">{{ $pengaturanToko->nomor_telepon ?? '' }}</p>
            </div>
            <button onclick="window.print()" class="tombol-sekunder print:hidden">Cetak / PDF</button>
        </div>
        <div class="mt-6 grid gap-3 rounded-lg border border-zinc-200 bg-zinc-50 p-4 text-sm md:grid-cols-2">
            <div><span class="text-zinc-500">Kode:</span> <strong>{{ $transaksi->kode_transaksi }}</strong></div>
            <div><span class="text-zinc-500">Tanggal:</span> {{ $transaksi->tanggal_transaksi->format('d/m/Y H:i') }}</div>
            <div><span class="text-zinc-500">Kasir:</span> {{ $transaksi->nama_kasir }}</div>
            <div><span class="text-zinc-500">Status:</span> <span class="badge-status {{ $transaksi->status === 'selesai' ? 'badge-selesai' : 'badge-dibatalkan' }}">{{ ucfirst($transaksi->status) }}</span></div>
            <div><span class="text-zinc-500">Metode:</span> {{ strtoupper($transaksi->metode_pembayaran) }}</div>
            @if ($transaksi->status === 'dibatalkan')
                <div><span class="text-zinc-500">Dibatalkan:</span> {{ $transaksi->dibatalkan_pada?->format('d/m/Y H:i') ?? '-' }}</div>
                <div class="md:col-span-2"><span class="text-zinc-500">Alasan:</span> {{ $transaksi->alasan_pembatalan ?: '-' }}</div>
            @endif
        </div>
        <div class="tabel-bungkus mt-6">
            <table class="tabel-admin">
                <thead><tr><th>Menu</th><th class="text-right">Harga</th><th class="text-right">Jumlah</th><th class="text-right">Subtotal</th></tr></thead>
                <tbody>
                @foreach ($transaksi->rincian as $rincian)
                    <tr>
                        <td class="font-medium text-zinc-950">{{ $rincian->nama_menu }}</td>
                        <td class="text-right">Rp {{ number_format($rincian->harga_jual, 0, ',', '.') }}</td>
                        <td class="text-right">{{ $rincian->jumlah }}</td>
                        <td class="text-right font-semibold text-zinc-950">Rp {{ number_format($rincian->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6 ml-auto max-w-sm space-y-2 text-sm">
            <div class="flex justify-between"><span>Subtotal</span><span>Rp {{ number_format($transaksi->subtotal, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Diskon</span><span>Rp {{ number_format($transaksi->diskon, 0, ',', '.') }}</span></div>
            <div class="flex justify-between font-semibold"><span>Total</span><span>Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Uang Diterima</span><span>Rp {{ number_format($transaksi->uang_diterima, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Kembali</span><span>Rp {{ number_format($transaksi->uang_kembali, 0, ',', '.') }}</span></div>
        </div>
        <p class="mt-6 text-center text-sm text-zinc-500">{{ $pengaturanToko->teks_struk ?? 'Terima kasih.' }}</p>
        @if ($transaksi->status !== 'dibatalkan')
            <form method="post" action="{{ route('transaksi.batalkan', $transaksi) }}" class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 print:hidden" onsubmit="return confirm('Batalkan transaksi ini dan kembalikan stok?')">
                @csrf
                <input type="hidden" name="_form_id" value="transaksi.batalkan.{{ $transaksi->id }}">
                <label class="label-admin block text-red-900">Alasan Pembatalan
                    <textarea name="alasan_pembatalan" class="input-admin mt-1" rows="3" placeholder="Contoh: pelanggan membatalkan pesanan" required minlength="5">{{ $formAktif ? old('alasan_pembatalan') : '' }}</textarea>
                </label>
                <button class="tombol-bahaya mt-3">Batalkan Transaksi</button>
            </form>
        @endif
    </section>
@endsection
