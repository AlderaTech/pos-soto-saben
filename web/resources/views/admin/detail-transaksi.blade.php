@extends('layouts.admin', ['judul' => 'Detail Transaksi'])

@section('konten')
    @php($formAktif = old('_form_id') === 'transaksi.batalkan.'.$transaksi->id)
    @php($pembayaranDigitalSukses = $transaksi->pembayaranDuitku?->status === 'paid' || ($transaksi->pesananOnline?->pembayaranDuitku?->contains('status', 'paid') ?? false))
    @php($pembayaranDigitalMenunggu = $transaksi->pembayaranDuitku?->status === 'pending')

    @if (session()->has('pos_attempt_clear_key'))
        <span hidden data-pos-attempt-clear-key="{{ session('pos_attempt_clear_key') }}" data-pos-cashier-id="{{ auth()->id() }}"></span>
    @endif

    <section class="mx-auto max-w-4xl space-y-5">
        <nav class="flex flex-wrap items-center justify-between gap-3 print:hidden" aria-label="Aksi detail transaksi">
            <a href="{{ route('transaksi') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg px-2 text-sm font-semibold text-zinc-600 transition hover:bg-white hover:text-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-100">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.56l3.22 3.22a.75.75 0 1 1-1.06 1.06l-4.5-4.5a.75.75 0 0 1 0-1.06l4.5-4.5a.75.75 0 1 1 1.06 1.06l-3.22 3.22h10.69A.75.75 0 0 1 17 10Z" clip-rule="evenodd" />
                </svg>
                Kembali ke transaksi
            </a>
            <button type="button" onclick="window.print()" class="tombol-sekunder min-h-10 gap-2 border-emerald-200 text-emerald-800 hover:border-emerald-300 hover:bg-emerald-50 focus:ring-emerald-100">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M6 2.75A1.75 1.75 0 0 1 7.75 1h4.5A1.75 1.75 0 0 1 14 2.75V5h.25A2.75 2.75 0 0 1 17 7.75v4.5A2.75 2.75 0 0 1 14.25 15H14v2.25A1.75 1.75 0 0 1 12.25 19h-4.5A1.75 1.75 0 0 1 6 17.25V15h-.25A2.75 2.75 0 0 1 3 12.25v-4.5A2.75 2.75 0 0 1 5.75 5H6V2.75Zm1.5 0v3h5v-3a.25.25 0 0 0-.25-.25h-4.5a.25.25 0 0 0-.25.25Zm5 14.75v-4h-5v4c0 .138.112.25.25.25h4.5a.25.25 0 0 0 .25-.25ZM5.75 6.5c-.69 0-1.25.56-1.25 1.25v4.5c0 .69.56 1.25 1.25 1.25H6v-1.25A1.75 1.75 0 0 1 7.75 10.5h4.5A1.75 1.75 0 0 1 14 12.25v1.25h.25c.69 0 1.25-.56 1.25-1.25v-4.5c0-.69-.56-1.25-1.25-1.25H5.75Zm8.5 2A.75.75 0 1 1 14.25 10a.75.75 0 0 1 0-1.5Z" clip-rule="evenodd" />
                </svg>
                Cetak / Simpan PDF
            </button>
        </nav>

        <article class="panel-admin overflow-hidden !p-0 print:break-inside-avoid print:border-0 print:shadow-none">
            <header class="border-b border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-white px-4 py-6 sm:px-8 sm:py-8 print:bg-white">
                <div class="flex flex-col items-center text-center">
                    <img src="{{ asset('images/logo-soto-saben.png') }}?v={{ filemtime(public_path('images/logo-soto-saben.png')) }}" alt="Logo Soto Saben" class="mb-3 h-14 w-14 rounded-2xl bg-white object-cover p-1.5 shadow-sm shadow-emerald-950/10 ring-1 ring-emerald-100 print:shadow-none">
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-emerald-700">Bukti transaksi</p>
                    <h2 class="mt-1 text-xl font-bold tracking-tight text-zinc-950 sm:text-2xl">{{ $pengaturanToko->nama_toko ?? 'Soto Saben' }}</h2>
                    @if (filled($pengaturanToko->alamat ?? null))
                        <p class="mt-1 max-w-xl text-sm leading-relaxed text-zinc-600">{{ $pengaturanToko->alamat }}</p>
                    @endif
                    @if (filled($pengaturanToko->nomor_telepon ?? null))
                        <p class="mt-1 text-sm text-zinc-600">{{ $pengaturanToko->nomor_telepon }}</p>
                    @endif
                </div>
            </header>

            <div class="p-4 sm:p-8 print:p-4">
                <section aria-labelledby="ringkasan-transaksi" class="rounded-xl border border-zinc-200 bg-zinc-50/80 p-4 sm:p-5 print:bg-white">
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-3 border-b border-zinc-200 pb-4">
                        <div class="min-w-0">
                            <h3 id="ringkasan-transaksi" class="text-xs font-semibold uppercase tracking-[0.14em] text-zinc-500">Kode transaksi</h3>
                            <p class="mt-1 break-all text-lg font-bold tracking-tight text-zinc-950">{{ $transaksi->kode_transaksi }}</p>
                        </div>
                        <span class="badge-status {{ $transaksi->status === 'selesai' ? 'badge-selesai' : ($transaksi->status === 'menunggu_pembayaran' ? 'badge-netral' : 'badge-dibatalkan') }}">
                            {{ ucfirst(str_replace('_', ' ', $transaksi->status)) }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-zinc-500">Tanggal dan waktu</dt>
                            <dd class="mt-1 font-semibold text-zinc-900">{{ $transaksi->tanggal_transaksi->format('d/m/Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500">Kasir</dt>
                            <dd class="mt-1 font-semibold text-zinc-900">{{ $transaksi->nama_kasir }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500">Metode pembayaran</dt>
                            @php($labelMetode = match ($transaksi->metode_pembayaran) { 'tunai' => 'Tunai', 'qris', 'duitku' => 'Pembayaran Digital', 'debit' => 'Pembayaran Digital', default => ucfirst($transaksi->metode_pembayaran) })
                            <dd class="mt-1 font-semibold text-zinc-900">{{ $labelMetode }}</dd>
                        </div>
                        @if ($transaksi->status === 'dibatalkan')
                            <div>
                                <dt class="text-xs font-medium text-zinc-500">Waktu pembatalan</dt>
                                <dd class="mt-1 font-semibold text-zinc-900">{{ $transaksi->dibatalkan_pada?->format('d/m/Y H:i') ?? '-' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-medium text-zinc-500">Alasan pembatalan</dt>
                                <dd class="mt-1 break-words font-medium leading-relaxed text-zinc-800">{{ $transaksi->alasan_pembatalan ?: '-' }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                <section aria-labelledby="rincian-pesanan" class="mt-7">
                    <div class="mb-3 flex items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Rincian</p>
                            <h3 id="rincian-pesanan" class="mt-1 text-base font-bold text-zinc-950">Menu yang dipesan</h3>
                        </div>
                    </div>
                    <div class="tabel-bungkus rounded-xl border-zinc-200" role="region" tabindex="0" aria-label="Rincian menu transaksi, geser horizontal untuk melihat semua kolom">
                        <table class="tabel-admin min-w-[34rem]">
                            <caption class="sr-only">Rincian menu dan subtotal transaksi {{ $transaksi->kode_transaksi }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Menu</th>
                                    <th scope="col" class="whitespace-nowrap text-right">Harga</th>
                                    <th scope="col" class="whitespace-nowrap text-right">Jumlah</th>
                                    <th scope="col" class="whitespace-nowrap text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse ($transaksi->rincian as $rincian)
                                <tr>
                                    <td class="max-w-48 whitespace-normal font-semibold text-zinc-950">{{ $rincian->nama_menu }}</td>
                                    <td class="whitespace-nowrap text-right">Rp {{ number_format($rincian->harga_jual, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap text-right">{{ $rincian->jumlah }}</td>
                                    <td class="whitespace-nowrap text-right font-semibold text-zinc-950">Rp {{ number_format($rincian->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center">
                                        <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700" aria-hidden="true"><x-lucide-receipt-text class="h-5 w-5" /></span>
                                        <p class="mt-3 font-semibold text-zinc-700">Rincian menu tidak tersedia</p>
                                        <p class="mt-1 text-sm text-zinc-500">Informasi item pada transaksi ini belum tersimpan.</p>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section aria-label="Ringkasan pembayaran" class="mt-6 ml-auto max-w-sm rounded-xl border border-zinc-200 bg-white p-4 sm:p-5">
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-start justify-between gap-4 text-zinc-600">
                            <dt>Subtotal</dt>
                            <dd class="shrink-0 font-medium text-zinc-900">Rp {{ number_format($transaksi->subtotal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 text-zinc-600">
                            <dt>Diskon</dt>
                            <dd class="shrink-0 font-medium text-zinc-900">Rp {{ number_format($transaksi->diskon, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 border-y border-dashed border-zinc-200 py-3 text-base font-bold text-zinc-950">
                            <dt>Total</dt>
                            <dd class="shrink-0 text-emerald-800">Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 text-zinc-600">
                            <dt>Uang diterima</dt>
                            <dd class="shrink-0 font-medium text-zinc-900">Rp {{ number_format($transaksi->uang_diterima, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 text-zinc-600">
                            <dt>Kembali</dt>
                            <dd class="shrink-0 font-medium text-zinc-900">Rp {{ number_format($transaksi->uang_kembali, 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                </section>

                <footer class="mt-7 border-t border-dashed border-zinc-200 pt-5 text-center">
                    <p class="text-sm font-medium leading-relaxed text-zinc-600">{{ $pengaturanToko->teks_struk ?? 'Terima kasih.' }}</p>
                </footer>
            </div>
        </article>

        @if ($pembayaranDigitalSukses && $transaksi->status !== 'dibatalkan')
            <aside class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 text-sm text-amber-950 print:hidden">
                Pembayaran digital sudah berhasil. Proses pengembalian dana melalui Duitku sebelum membatalkan transaksi ini.
            </aside>
        @elseif ($pembayaranDigitalMenunggu && $transaksi->status !== 'dibatalkan')
            <aside class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 text-sm text-amber-950 print:hidden">
                <p class="font-semibold">Pembayaran masih aktif di Duitku</p>
                <p class="mt-1 leading-relaxed">Transaksi ini belum dapat dibatalkan karena checkout masih bisa dibayar. Status transaksi dan stok akan diperbarui setelah Duitku mengonfirmasi pembayaran berhasil, gagal, atau kedaluwarsa.</p>
                <a href="{{ route('pos', ['pembayaran' => $transaksi->pembayaranDuitku->id]) }}" class="tombol-sekunder mt-3 min-h-10">Periksa status pembayaran</a>
            </aside>
        @elseif ($transaksi->status !== 'dibatalkan')
            <form method="post" action="{{ route('transaksi.batalkan', $transaksi) }}" class="rounded-2xl border border-red-200 bg-red-50/70 p-4 sm:p-5 print:hidden" data-confirm-title="Batalkan transaksi {{ $transaksi->kode_transaksi }}?" data-confirm-text="Stok akan dikembalikan setelah transaksi ini berhasil dibatalkan." data-confirm-button="Batalkan transaksi" data-confirm-variant="danger">
                @csrf
                <input type="hidden" name="_form_id" value="transaksi.batalkan.{{ $transaksi->id }}">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-red-200 bg-white text-red-700" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8.485 2.495a1.75 1.75 0 0 1 3.03 0l6.24 10.815A1.75 1.75 0 0 1 16.24 15.9H3.76a1.75 1.75 0 0 1-1.515-2.59L8.485 2.495ZM10 6.25a.75.75 0 0 1 .75.75v3a.75.75 0 0 1-1.5 0V7a.75.75 0 0 1 .75-.75Zm0 7a.875.875 0 1 0 0-1.75.875.875 0 0 0 0 1.75Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-red-950">Batalkan transaksi</h3>
                        <p class="mt-1 text-sm leading-relaxed text-red-900">Stok akan dikembalikan setelah transaksi dibatalkan. Tindakan ini meminta konfirmasi.</p>
                        <div class="mt-4">
                            <label for="alasan-pembatalan" class="label-admin block text-red-950">Alasan pembatalan <span aria-hidden="true">*</span></label>
                            <p id="alasan-pembatalan-bantuan" class="mt-1 text-xs text-red-800">Isi minimal 5 karakter. Maksimal 1.000 karakter.</p>
                            <textarea id="alasan-pembatalan" name="alasan_pembatalan" class="input-admin mt-2 border-red-200 focus:border-red-400 focus:ring-red-100" rows="3" placeholder="Tuliskan alasan pembatalan" required minlength="5" maxlength="1000" aria-describedby="alasan-pembatalan-bantuan{{ $formAktif && $errors->has('alasan_pembatalan') ? ' alasan-pembatalan-error' : '' }}" @if ($formAktif && $errors->has('alasan_pembatalan')) aria-invalid="true" @endif>{{ $formAktif ? old('alasan_pembatalan') : '' }}</textarea>
                            @if ($formAktif && $errors->has('alasan_pembatalan'))
                                <p id="alasan-pembatalan-error" class="mt-1 text-sm font-medium text-red-800" role="alert">{{ $errors->first('alasan_pembatalan') }}</p>
                            @endif
                            @if ($formAktif && $errors->has('transaksi'))
                                <p class="mt-1 text-sm font-medium text-red-800" role="alert">{{ $errors->first('transaksi') }}</p>
                            @endif
                        </div>
                        <button type="submit" class="tombol-bahaya mt-4 min-h-10 w-full sm:w-auto">Batalkan Transaksi</button>
                    </div>
                </div>
            </form>
        @endif
    </section>
@endsection
