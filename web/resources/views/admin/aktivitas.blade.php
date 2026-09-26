@extends('layouts.admin', ['judul' => 'Aktivitas Admin'])

@section('konten')
    <section aria-labelledby="judul-aktivitas" class="space-y-5">
        <header class="panel-admin relative overflow-hidden border-emerald-100 bg-gradient-to-br from-white via-white to-emerald-50/70">
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                        Catatan operasional
                    </p>
                    <h2 id="judul-aktivitas" class="text-xl font-bold tracking-tight text-zinc-950 sm:text-2xl">Jejak aktivitas</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-zinc-600">Perubahan pada menu, resep, pengguna, pengaturan, dan transaksi tercatat di sini.</p>
                </div>

                <div class="flex w-fit shrink-0 items-center gap-3 rounded-xl border border-emerald-100 bg-white/90 px-4 py-3 shadow-sm shadow-emerald-950/5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-800" aria-hidden="true">
                        <x-lucide-history class="h-5 w-5" />
                    </span>
                    <span>
                        <span class="block text-lg font-bold leading-tight tabular-nums text-zinc-950">{{ number_format($daftarAktivitas->total(), 0, ',', '.') }}</span>
                        <span class="mt-0.5 block text-xs font-medium text-zinc-500">total aktivitas</span>
                    </span>
                </div>
            </div>
        </header>

        <section aria-label="Daftar aktivitas admin" class="overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-sm shadow-zinc-950/5">
            <div class="flex flex-col gap-1 border-b border-zinc-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-950">Aktivitas terbaru</h3>
                    <p class="mt-1 text-xs text-zinc-500">Ditampilkan dari yang paling baru.</p>
                </div>
                <p class="text-xs font-medium tabular-nums text-zinc-500" aria-live="polite">
                    {{ $daftarAktivitas->firstItem() ?? 0 }}–{{ $daftarAktivitas->lastItem() ?? 0 }} dari {{ number_format($daftarAktivitas->total(), 0, ',', '.') }} catatan
                </p>
            </div>

            @if ($daftarAktivitas->count())
                <ol class="divide-y divide-zinc-100" aria-label="Riwayat aktivitas">
                    @foreach ($daftarAktivitas as $aktivitas)
                        <li class="grid min-w-0 gap-3 px-4 py-4 transition-colors hover:bg-emerald-50/30 sm:grid-cols-[8.5rem_minmax(0,1fr)_10rem] sm:items-start sm:gap-5 sm:px-5">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 sm:block sm:pt-0.5">
                                <time class="text-sm font-semibold tabular-nums text-zinc-800" @if ($aktivitas->dibuat_pada) datetime="{{ $aktivitas->dibuat_pada->toIso8601String() }}" @endif>
                                    {{ $aktivitas->dibuat_pada?->format('d/m/Y') ?? 'Tanggal tidak tersedia' }}
                                </time>
                                @if ($aktivitas->dibuat_pada)
                                    <span class="text-xs tabular-nums text-zinc-500 sm:mt-1 sm:block">{{ $aktivitas->dibuat_pada->format('H:i') }}</span>
                                @endif
                            </div>

                            <div class="min-w-0">
                                <p class="break-words text-sm font-semibold leading-6 text-zinc-950">{{ $aktivitas->deskripsi }}</p>
                                <div class="mt-2 flex min-w-0 flex-wrap items-center gap-2">
                                    <span class="inline-flex max-w-full items-center rounded-md border border-emerald-100 bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-800">
                                        <span class="break-all">{{ $aktivitas->aksi }}</span>
                                    </span>
                                    @if ($aktivitas->subjek_tipe)
                                        <span class="inline-flex max-w-full items-center gap-1.5 break-all text-xs text-zinc-500">
                                            <x-lucide-box class="h-3.5 w-3.5 shrink-0 text-zinc-400" aria-hidden="true" />
                                            <span>{{ $aktivitas->subjek_tipe }}@if (! is_null($aktivitas->subjek_id)) #{{ $aktivitas->subjek_id }}@endif</span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex min-w-0 items-center gap-2 border-t border-zinc-100 pt-3 sm:justify-end sm:border-0 sm:pt-0">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700" aria-hidden="true">
                                    <x-lucide-user-round class="h-4 w-4" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Pelaku</span>
                                    <span class="block truncate text-sm font-medium text-zinc-700">{{ $aktivitas->nama_pengguna ?? 'Sistem' }}</span>
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <div class="px-5 py-12 text-center sm:py-16">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                        <x-lucide-history class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 text-sm font-semibold text-zinc-900">Belum ada aktivitas tercatat</h3>
                    <p class="mx-auto mt-1 max-w-sm text-sm leading-6 text-zinc-500">Riwayat perubahan akan muncul di sini setelah aktivitas admin tercatat.</p>
                </div>
            @endif

            <nav aria-label="Navigasi halaman aktivitas" class="border-t border-zinc-100 px-4 py-3 sm:px-5">
                {{ $daftarAktivitas->links() }}
            </nav>
        </section>
    </section>
@endsection
