<div wire:poll.30s class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="permukaan p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="text-sm font-medium text-zinc-500">Penjualan Hari Ini</div>
                <div class="mt-2 text-2xl font-bold tracking-tight text-zinc-950">Rp {{ number_format($penjualanHariIni, 0, ',', '.') }}</div>
            </div>
            <div class="h-10 w-1 rounded-full bg-emerald-600"></div>
        </div>
        <div class="mt-4 text-xs font-medium text-emerald-700">Terhitung dari transaksi selesai</div>
    </div>
    <div class="permukaan p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="text-sm font-medium text-zinc-500">Transaksi Hari Ini</div>
                <div class="mt-2 text-2xl font-bold tracking-tight text-zinc-950">{{ $jumlahTransaksiHariIni }}</div>
            </div>
            <div class="h-10 w-1 rounded-full bg-sky-600"></div>
        </div>
        <div class="mt-4 text-xs font-medium text-sky-700">Semua status transaksi</div>
    </div>
    <div class="permukaan p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="text-sm font-medium text-zinc-500">Menu Habis</div>
                <div class="mt-2 text-2xl font-bold tracking-tight text-zinc-950">{{ $jumlahMenuHabis }}</div>
            </div>
            <div class="h-10 w-1 rounded-full bg-amber-500"></div>
        </div>
        <div class="mt-4 text-xs font-medium text-amber-700">Perlu disiapkan ulang</div>
    </div>
    <div class="permukaan p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="text-sm font-medium text-zinc-500">Bahan Aktif</div>
                <div class="mt-2 text-2xl font-bold tracking-tight text-zinc-950">{{ $jumlahBahanAktif }}</div>
            </div>
            <div class="h-10 w-1 rounded-full bg-emerald-600"></div>
        </div>
        <div class="mt-4 text-xs font-medium text-emerald-700">Tersedia untuk resep menu</div>
    </div>
</div>
