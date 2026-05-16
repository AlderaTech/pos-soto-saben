@extends('layouts.admin', ['judul' => 'Aktivitas Admin'])

@section('konten')
    <section class="panel-admin">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="judul-panel">Riwayat Aktivitas</h2>
                <p class="teks-redup mt-1">Jejak perubahan penting pada menu, resep, pengguna, pengaturan, dan transaksi.</p>
            </div>
            <span class="badge-status badge-netral">{{ $daftarAktivitas->total() }} aktivitas</span>
        </div>
        <div class="divide-y divide-zinc-100 rounded-lg border border-zinc-200 bg-white">
            @forelse ($daftarAktivitas as $aktivitas)
                <div class="grid gap-3 p-4 md:grid-cols-[180px_minmax(0,1fr)_180px] md:items-start">
                    <div class="text-sm font-semibold text-zinc-950">{{ $aktivitas->dibuat_pada?->format('d/m/Y H:i') }}</div>
                    <div class="min-w-0">
                        <div class="font-semibold text-zinc-950">{{ $aktivitas->deskripsi }}</div>
                        <div class="mt-1 text-xs text-zinc-500">{{ $aktivitas->aksi }}@if ($aktivitas->subjek_tipe) · {{ $aktivitas->subjek_tipe }} #{{ $aktivitas->subjek_id }}@endif</div>
                    </div>
                    <div class="text-sm text-zinc-600 md:text-right">{{ $aktivitas->nama_pengguna ?? 'Sistem' }}</div>
                </div>
            @empty
                <div class="p-6 text-sm text-zinc-500">Belum ada aktivitas tercatat.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $daftarAktivitas->links() }}</div>
    </section>
@endsection
