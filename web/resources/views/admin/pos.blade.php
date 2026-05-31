@extends('layouts.admin', ['judul' => 'Transaksi POS'])

@section('konten')
    @php($formAktif = old('_form_id') === 'pos-transaksi')

    <form method="post" action="{{ route('pos.simpan') }}" class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_360px]" data-pos-form>
        @csrf
        <input type="hidden" name="_form_id" value="pos-transaksi">
        <section class="panel-admin h-max">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="judul-panel">Pilih Menu</h2>
                    <p class="teks-redup mt-1">Masukkan jumlah pada menu yang dipesan pelanggan.</p>
                </div>
                <span class="badge-status badge-netral">{{ $daftarMenu->count() }} menu aktif</span>
            </div>
            <div class="mb-5 grid gap-3 md:grid-cols-[1fr_220px_auto]">
                <input type="search" name="filter_cari" value="{{ $formAktif ? old('filter_cari') : '' }}" placeholder="Cari menu" class="input-admin" data-pos-filter-cari>
                <select name="filter_kategori" class="input-admin" data-pos-filter-kategori>
                    <option value="" @selected(($formAktif ? old('filter_kategori') : '') === '')>Semua kategori</option>
                    @foreach ($menuPerKategori->keys() as $namaKategori)
                        <option value="{{ $namaKategori }}" @selected(($formAktif ? old('filter_kategori') : '') === $namaKategori)>{{ $namaKategori }}</option>
                    @endforeach
                </select>
                <button type="button" class="tombol-sekunder" data-pos-filter-reset>Reset</button>
            </div>
            <div class="mb-4 hidden rounded-lg border border-dashed border-zinc-300 bg-zinc-50 p-4 text-sm text-zinc-500" data-pos-filter-empty>
                Tidak ada menu yang cocok dengan filter.
            </div>
            <div class="space-y-6">
                @forelse ($menuPerKategori as $namaKategori => $daftarMenuKategori)
                    <section data-pos-section data-kategori="{{ $namaKategori }}">
                        <div class="mb-3 flex items-center justify-between gap-3 border-b border-zinc-100 pb-2">
                            <h3 class="text-sm font-bold uppercase tracking-wide text-zinc-700">{{ $namaKategori }}</h3>
                            <span class="badge-status badge-netral">{{ $daftarMenuKategori->count() }} menu</span>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                            @foreach ($daftarMenuKategori as $menu)
                                <label class="pos-menu-card {{ $menu->stok_menu <= 0 ? 'opacity-60' : '' }}" data-pos-item data-nama="{{ $menu->nama }}" data-kategori="{{ $namaKategori }}" data-harga="{{ $menu->harga_jual }}" data-stok="{{ $menu->stok_menu }}">
                                    <div class="mb-3 aspect-[4/3] overflow-hidden rounded-md bg-zinc-100">
                                        @if ($menu->gambar_url)
                                            <img src="{{ $menu->gambar_url }}" alt="{{ $menu->nama }}" class="h-full w-full object-cover">
                                        @else
                                            <div class="flex h-full w-full items-center justify-center text-xs font-semibold text-zinc-400">Tanpa gambar</div>
                                        @endif
                                    </div>
                                    <div class="flex min-h-24 flex-col justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="truncate text-sm font-semibold text-zinc-950">{{ $menu->nama }}</div>
                                            <div class="mt-1 text-sm font-medium text-emerald-700">Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}</div>
                                            <div class="mt-1 text-xs {{ $menu->stok_menu <= 0 ? 'font-semibold text-red-600' : 'text-zinc-500' }}">{{ $menu->stok_menu <= 0 ? 'Stok habis' : 'Stok '.$menu->stok_menu }}</div>
                                        </div>
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-xs font-medium text-zinc-500">Jumlah</span>
                                            <input name="jumlah[{{ $menu->id }}]" type="number" min="0" max="{{ $menu->stok_menu }}" value="{{ $formAktif ? old('jumlah.'.$menu->id, 0) : 0 }}" placeholder="0" class="input-admin-ringkas w-20 text-right" data-pos-jumlah @disabled($menu->stok_menu <= 0)>
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="rounded-lg border border-dashed border-zinc-300 bg-zinc-50 p-6 text-sm text-zinc-500 sm:col-span-2 lg:col-span-3 2xl:col-span-4">
                        Belum ada menu aktif untuk transaksi.
                    </div>
                @endforelse
            </div>
        </section>

        <section class="panel-admin h-max lg:sticky lg:top-6">
            <h2 class="judul-panel">Pembayaran</h2>
            <div class="mt-4 rounded-lg border border-zinc-200 bg-zinc-50 p-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="text-sm font-semibold text-zinc-950">Ringkasan Pesanan</div>
                    <div class="text-xs font-medium text-zinc-500"><span data-pos-total-item>0</span> item</div>
                </div>
                <button type="button" class="tombol-sekunder mt-3 w-full" data-pos-kosongkan>Kosongkan Keranjang</button>
                <div class="mt-3 space-y-2" data-pos-ringkasan>
                    <p class="text-sm text-zinc-500">Belum ada menu dipilih.</p>
                </div>
                <div class="mt-3 space-y-2 border-t border-zinc-200 pt-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-zinc-500">Subtotal</span>
                        <span class="font-semibold text-zinc-950" data-pos-subtotal>Rp 0</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-zinc-500">Total Bayar</span>
                        <span class="font-bold text-emerald-700" data-pos-total-bayar>Rp 0</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-zinc-500">Kembali</span>
                        <span class="font-semibold text-zinc-950" data-pos-kembali>Rp 0</span>
                    </div>
                </div>
            </div>
            @error('rincian')
                <p class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror

            <x-field-uang id="diskon-pos" name="diskon" label="Diskon" :value="0" :use-old="$formAktif" placeholder="Masukkan diskon" class="mt-4 block" />
            <x-field-uang id="uang-diterima-pos" name="uang_diterima" label="Uang Diterima" :use-old="$formAktif" placeholder="Masukkan uang diterima" class="mt-4 block" required />
            @error('uang_diterima')
                <p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
            <label class="label-admin mt-4 block">Metode Pembayaran</label>
            <select name="metode_pembayaran" class="input-admin mt-1">
                <option value="tunai" @selected(($formAktif ? old('metode_pembayaran') : 'tunai') === 'tunai')>Tunai</option>
                <option value="qris" @selected(($formAktif ? old('metode_pembayaran') : 'tunai') === 'qris')>QRIS</option>
                <option value="debit" @selected(($formAktif ? old('metode_pembayaran') : 'tunai') === 'debit')>Debit</option>
            </select>
            <label class="label-admin mt-4 block">Catatan</label>
            <textarea name="catatan" placeholder="Tambahkan catatan transaksi" class="input-admin mt-1" rows="3">{{ $formAktif ? old('catatan') : '' }}</textarea>
            <button class="tombol-utama mt-5 w-full" data-pos-submit>Simpan Transaksi</button>
        </section>
    </form>
@endsection
