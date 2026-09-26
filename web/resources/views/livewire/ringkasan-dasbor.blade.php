<section wire:poll.30s aria-label="Ringkasan operasional, diperbarui otomatis setiap 30 detik" class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <article class="permukaan p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-sm font-medium text-zinc-500">Penjualan Hari Ini</h2>
                <p class="mt-2 break-words text-2xl font-bold tracking-tight text-zinc-950 sm:text-[1.7rem]">Rp {{ number_format($penjualanHariIni, 0, ',', '.') }}</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                <x-lucide-banknote class="h-5 w-5" aria-hidden="true" />
            </span>
        </div>
        <p class="mt-4 flex items-center gap-1.5 border-t border-zinc-100 pt-3 text-xs font-medium {{ $jumlahTransaksiSelesaiHariIni == 0 ? 'text-zinc-500' : 'text-emerald-700' }}">
            @if ($jumlahTransaksiSelesaiHariIni == 0)
                <x-lucide-circle-minus class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            @else
                <x-lucide-circle-check class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            @endif
            @if ($jumlahTransaksiSelesaiHariIni == 0)
                Belum ada penjualan dari transaksi selesai hari ini
            @else
                Terhitung dari transaksi selesai
            @endif
        </p>
    </article>

    <article class="permukaan p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-sm font-medium text-zinc-500">Transaksi Hari Ini</h2>
                <p class="mt-2 text-2xl font-bold tracking-tight text-zinc-950 sm:text-[1.7rem]">{{ $jumlahTransaksiHariIni }}</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700 ring-1 ring-sky-100">
                <x-lucide-receipt-text class="h-5 w-5" aria-hidden="true" />
            </span>
        </div>
        <p class="mt-4 flex items-center gap-1.5 border-t border-zinc-100 pt-3 text-xs font-medium text-sky-700">
            <x-lucide-list-checks class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            @if ($jumlahTransaksiHariIni == 0)
                Belum ada transaksi hari ini
            @else
                Semua status transaksi
            @endif
        </p>
    </article>

    <article class="permukaan p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-sm font-medium text-zinc-500">Menu Habis</h2>
                <p class="mt-2 text-2xl font-bold tracking-tight text-zinc-950 sm:text-[1.7rem]">{{ $jumlahMenuHabis }}</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-100">
                <x-lucide-package-x class="h-5 w-5" aria-hidden="true" />
            </span>
        </div>
        <p class="mt-4 flex items-center gap-1.5 border-t border-zinc-100 pt-3 text-xs font-medium {{ $jumlahMenuHabis == 0 ? 'text-emerald-700' : 'text-amber-700' }}">
            @if ($jumlahMenuHabis == 0)
                <x-lucide-circle-check class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            @else
                <x-lucide-circle-alert class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            @endif
            @if ($jumlahMenuHabis == 0)
                Tidak ada menu yang habis
            @else
                Perlu disiapkan ulang
            @endif
        </p>
    </article>

    <article class="permukaan p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-sm font-medium text-zinc-500">Bahan Aktif</h2>
                <p class="mt-2 text-2xl font-bold tracking-tight text-zinc-950 sm:text-[1.7rem]">{{ $jumlahBahanAktif }}</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700 ring-1 ring-teal-100">
                <x-lucide-warehouse class="h-5 w-5" aria-hidden="true" />
            </span>
        </div>
        <p class="mt-4 flex items-center gap-1.5 border-t border-zinc-100 pt-3 text-xs font-medium {{ $jumlahBahanAktif == 0 ? 'text-zinc-500' : 'text-teal-700' }}">
            @if ($jumlahBahanAktif == 0)
                <x-lucide-circle-minus class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            @else
                <x-lucide-circle-check class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            @endif
            @if ($jumlahBahanAktif == 0)
                Belum ada bahan aktif tercatat
            @else
                Tersedia untuk resep menu
            @endif
        </p>
    </article>
</section>
