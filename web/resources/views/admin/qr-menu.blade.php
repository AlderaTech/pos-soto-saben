@extends('layouts.admin', ['judul' => 'QR Menu Publik'])

@section('konten')
    <section class="qr-menu-page mx-auto grid max-w-7xl gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <article class="panel-admin overflow-hidden p-0">
            <div class="bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 px-5 py-6 text-white sm:px-8 sm:py-8">
                <p class="text-xs font-bold uppercase tracking-[0.17em] text-emerald-200">Katalog untuk pelanggan</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">QR Menu Soto Saben</h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-emerald-50/85">Pelanggan dapat memindai kode ini untuk melihat menu dan mengirim permintaan pesanan. Tim kasir tetap memverifikasi dan memproses pembayaran.</p>
            </div>
            <div class="grid gap-6 p-5 sm:p-8 md:grid-cols-[minmax(0,1fr)_minmax(15rem,0.8fr)] md:items-center">
                <div class="qr-print-card mx-auto flex min-w-0 w-full max-w-sm flex-col items-center rounded-2xl border border-zinc-200 bg-white p-5 text-center shadow-sm sm:p-6">
                    <img src="{{ asset('images/logo-soto-saben.png') }}" alt="Logo Soto Saben" class="h-12 w-12 rounded-xl object-cover ring-1 ring-emerald-100" data-menu-qr-logo>
                    <p class="mt-2 text-sm font-bold text-zinc-900">Lihat menu dan pesan</p>
                    <div class="relative mt-4 flex aspect-square w-full max-w-[17rem] min-w-0 items-center justify-center overflow-hidden rounded-xl border border-zinc-100 bg-white p-2">
                        <canvas data-menu-qr-canvas data-url="{{ $urlPesan }}" class="block h-full w-full min-h-0 min-w-0 max-h-full max-w-full object-contain" aria-label="Kode QR menuju menu publik Soto Saben"></canvas>
                        <span class="sr-only" data-menu-qr-status role="status" aria-live="polite">Menyiapkan QR menu.</span>
                    </div>
                    <p class="mt-3 break-all text-xs text-zinc-500">{{ $urlPesan }}</p>
                </div>

                <div class="min-w-0">
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 sm:p-5">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-emerald-700">Panduan pelanggan</p>
                                <h3 class="mt-1 font-semibold text-zinc-950">Cara menggunakan</h3>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-2 rounded-full border border-emerald-200 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-800">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                4 langkah
                            </span>
                        </div>
                        <ol class="mt-3 list-decimal space-y-2 pl-4 text-sm leading-5 text-zinc-600">
                            <li>Cetak QR dan letakkan di meja atau area kasir.</li>
                            <li>Pelanggan memindai QR dengan kamera ponsel.</li>
                            <li>Pelanggan memilih menu dan mengirim pesanan.</li>
                            <li>Kasir menghubungi pelanggan untuk verifikasi.</li>
                        </ol>
                    </div>
                    <div class="mt-4">
                        <label for="url-menu-publik" class="label-admin mb-1.5 block">Tautan menu publik</label>
                        <div class="flex min-w-0 flex-col gap-2 sm:flex-row"><input id="url-menu-publik" readonly value="{{ $urlPesan }}" class="input-admin min-w-0 flex-1 bg-zinc-50 text-xs" data-menu-qr-url><button type="button" class="tombol-sekunder shrink-0" data-menu-qr-copy><x-lucide-copy class="mr-2 h-4 w-4" aria-hidden="true" />Salin tautan</button></div>
                        <p class="mt-1.5 min-h-5 text-xs text-zinc-500" data-menu-qr-message role="status" aria-live="polite">Tautan ini dapat dibuka tanpa akun.</p>
                    </div>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        <button type="button" class="tombol-utama min-h-11" data-menu-qr-download disabled><x-lucide-download class="mr-2 h-4 w-4" aria-hidden="true" />Unduh QR PNG</button>
                        <button type="button" class="tombol-sekunder min-h-11" data-menu-qr-print disabled><x-lucide-printer class="mr-2 h-4 w-4" aria-hidden="true" />Cetak QR</button>
                    </div>
                </div>
            </div>
        </article>
        <aside class="panel-admin h-fit border-amber-200 bg-amber-50/70">
            <div class="flex items-start gap-3"><x-lucide-shield-check class="mt-0.5 h-5 w-5 shrink-0 text-amber-800" aria-hidden="true" /><div><h2 class="text-sm font-bold text-amber-950">Sebelum mencetak</h2><p class="mt-1 text-sm leading-5 text-amber-900/80">Pastikan situs telah menggunakan domain produksi dan dapat dibuka melalui HTTPS. Coba pindai QR dengan ponsel sebelum dibagikan ke pelanggan.</p></div></div>
        </aside>
    </section>
@endsection
