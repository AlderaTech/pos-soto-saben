@extends('layouts.admin', ['judul' => 'Menu'])

@section('konten')
    @php($modalTerbuka = old('modal_terbuka'))
    @php($formAktif = old('_form_id'))

    <section class="panel-admin overflow-hidden">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Pengelolaan dapur</p>
                <h2 class="judul-panel mt-1">Menu &amp; Bahan</h2>
                <p class="teks-redup mt-1 max-w-2xl">Atur menu yang tampil di kasir, stok siap jual, dan bahan untuk setiap resep.</p>
            </div>
            <div class="grid grid-cols-2 gap-2 sm:flex">
                <button type="button" class="tombol-sekunder" data-modal-target="#modal-tambah-bahan">Tambah Bahan</button>
                <button type="button" class="tombol-utama" data-modal-target="#modal-tambah-menu">Tambah Menu</button>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
            <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-4">
                <div class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Menu ditemukan</div>
                <div class="mt-1 text-2xl font-bold text-zinc-950">{{ $daftarMenu->total() }}</div>
                <div class="mt-1 text-xs text-zinc-600">Sesuai filter yang dipilih</div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-4">
                <div class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Menu aktif</div>
                <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $jumlahMenuAktif }}</div>
                <div class="mt-1 text-xs text-zinc-600">Siap dipilih di kasir</div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-4">
                <div class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Total bahan</div>
                <div class="mt-1 text-2xl font-bold text-zinc-950">{{ $daftarBahan->total() }}</div>
                <div class="mt-1 text-xs text-zinc-600">Bahan terdaftar</div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-4">
                <div class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Bahan aktif</div>
                <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $jumlahBahanAktif }}</div>
                <div class="mt-1 text-xs text-zinc-600">Bisa dipakai untuk resep</div>
            </div>
        </div>
    </section>

    <div class="mt-4 grid min-w-0 gap-4 2xl:grid-cols-[minmax(0,1.4fr)_minmax(320px,0.6fr)]">
        <section class="panel-admin min-w-0">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="judul-panel">Daftar Menu</h2>
                    <p class="teks-redup mt-1">{{ $daftarMenu->total() }} menu ditemukan · {{ $jumlahMenuAktif }} aktif pada hasil ini</p>
                </div>
            </div>

            <form method="get" class="mt-5 grid gap-3 sm:grid-cols-2 2xl:grid-cols-[minmax(180px,1fr)_minmax(130px,0.7fr)_minmax(120px,0.6fr)_auto_auto]">
                <label class="sr-only" for="filter-cari-menu">Cari menu</label>
                <input id="filter-cari-menu" name="cari_menu" value="{{ $filter['cari_menu'] }}" placeholder="Cari nama atau deskripsi menu" aria-label="Cari nama atau deskripsi menu" class="input-admin sm:col-span-2 2xl:col-span-1">
                <input type="hidden" name="cari_bahan" value="{{ $filter['cari_bahan'] }}">
                <input type="hidden" name="status_bahan" value="{{ $filter['status_bahan'] }}">
                <label class="sr-only" for="filter-kategori-menu">Filter kategori menu</label>
                <select id="filter-kategori-menu" name="kategori" aria-label="Filter kategori menu" class="input-admin">
                    <option value="">Semua kategori</option>
                    @foreach ($daftarKategori as $kategori)
                        <option value="{{ $kategori->id }}" @selected((string) $filter['kategori'] === (string) $kategori->id)>{{ $kategori->nama }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="filter-status-menu">Filter status menu</label>
                <select id="filter-status-menu" name="status_menu" aria-label="Filter status menu" class="input-admin">
                    <option value="semua" @selected($filter['status_menu'] === 'semua')>Semua status</option>
                    <option value="aktif" @selected($filter['status_menu'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filter['status_menu'] === 'nonaktif')>Nonaktif</option>
                </select>
                <button type="submit" class="tombol-sekunder">Terapkan</button>
                <a href="{{ route('menu', ['cari_bahan' => $filter['cari_bahan'], 'status_bahan' => $filter['status_bahan']]) }}" class="tombol-sekunder">Reset</a>
            </form>

            <div class="mt-5 grid min-w-0 gap-3 sm:grid-cols-2 2xl:grid-cols-3">
                @forelse ($daftarMenu as $menu)
                    <article class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md hover:shadow-emerald-950/5">
                        <div class="relative aspect-[4/3] overflow-hidden bg-emerald-50">
                            @if ($menu->gambar_url)
                                <img src="{{ $menu->gambar_url }}" alt="Foto {{ $menu->nama }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]" loading="lazy">
                            @else
                                <div class="flex h-full items-center justify-center bg-gradient-to-br from-emerald-50 to-stone-100 text-sm font-medium text-emerald-800">Foto belum tersedia</div>
                            @endif
                            <span class="absolute left-3 top-3 badge-status {{ $menu->status_aktif ? 'badge-selesai' : 'badge-netral' }}">{{ $menu->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                            @if (! $menu->gambar_url)
                                <span class="absolute bottom-3 left-3 badge-status badge-dibatalkan">Tanpa gambar</span>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="truncate text-base font-bold text-zinc-950">{{ $menu->nama }}</h3>
                                    <p class="mt-1 text-xs font-medium text-emerald-800">{{ $menu->kategori->nama ?? 'Tanpa kategori' }}</p>
                                </div>
                                <p class="shrink-0 text-right text-sm font-bold text-emerald-800">Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}</p>
                            </div>
                            <p class="mt-3 line-clamp-2 min-h-10 text-sm leading-5 text-zinc-600">{{ $menu->deskripsi ?: 'Tanpa deskripsi' }}</p>
                            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-zinc-100 pt-3 text-xs text-zinc-600">
                                <span><span class="font-semibold text-zinc-900">Stok:</span> {{ $menu->stok_menu }}</span>
                                <span><span class="font-semibold text-zinc-900">Resep:</span> {{ $menu->resep_count }} bahan</span>
                                @if ($menu->resep_count < 1)
                                    <span class="badge-status badge-netral">Belum ada resep</span>
                                @endif
                            </div>
                            <div class="mt-4 grid grid-cols-[1fr_auto] gap-2">
                                <button type="button" class="tombol-sekunder" aria-label="Kelola menu {{ $menu->nama }}" data-modal-target="#modal-kelola-menu-{{ $menu->id }}">Kelola Menu</button>
                                <form method="post" action="{{ route('menu.hapus', $menu) }}" data-confirm-title="Hapus menu {{ $menu->nama }}?" data-confirm-text="Resep menu akan ikut terhapus dan riwayat transaksi tetap menyimpan nama menu." data-confirm-button="Hapus menu" data-confirm-variant="danger">
                                    @csrf @method('delete')
                                    <button type="submit" class="tombol-bahaya" aria-label="Hapus menu {{ $menu->nama }}">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50/40 px-5 py-10 text-center sm:col-span-2 2xl:col-span-3">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-emerald-700 shadow-sm" aria-hidden="true"><x-lucide-utensils class="h-6 w-6" /></span>
                        @if (filled($filter['cari_menu']) || filled($filter['kategori']) || $filter['status_menu'] !== 'semua')
                            <p class="mt-3 font-semibold text-zinc-900">Tidak ada menu yang cocok dengan filter.</p>
                            <p class="mt-1 text-sm text-zinc-600">Ubah pencarian atau kembalikan filter menu.</p>
                            <a href="{{ route('menu', ['cari_bahan' => $filter['cari_bahan'], 'status_bahan' => $filter['status_bahan']]) }}" class="tombol-sekunder mt-4">Hapus filter menu</a>
                        @else
                            <p class="mt-3 font-semibold text-zinc-900">Belum ada menu terdaftar</p>
                            <p class="mt-1 text-sm text-zinc-600">Tambahkan menu agar dapat dikelola dan dijual melalui POS.</p>
                            <button type="button" class="tombol-utama mt-4" data-modal-target="#modal-tambah-menu">Tambah menu</button>
                        @endif
                    </div>
                @endforelse
            </div>
            <div class="mt-5">{{ $daftarMenu->links() }}</div>
        </section>

        <section class="panel-admin min-w-0">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="judul-panel">Bahan</h2>
                    <p class="teks-redup mt-1">Satuan bahan untuk semua resep.</p>
                </div>
                <button type="button" class="tombol-sekunder" data-modal-target="#modal-tambah-bahan">Tambah</button>
            </div>

            <form method="get" class="mt-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_140px]">
                <input type="hidden" name="cari_menu" value="{{ $filter['cari_menu'] }}">
                <input type="hidden" name="kategori" value="{{ $filter['kategori'] }}">
                <input type="hidden" name="status_menu" value="{{ $filter['status_menu'] }}">
                <label class="sr-only" for="filter-cari-bahan">Cari bahan</label>
                <input id="filter-cari-bahan" name="cari_bahan" value="{{ $filter['cari_bahan'] }}" placeholder="Cari bahan atau satuan" aria-label="Cari bahan atau satuan" class="input-admin sm:col-span-2">
                <label class="sr-only" for="filter-status-bahan">Filter status bahan</label>
                <select id="filter-status-bahan" name="status_bahan" aria-label="Filter status bahan" class="input-admin">
                    <option value="semua" @selected($filter['status_bahan'] === 'semua')>Semua status</option>
                    <option value="aktif" @selected($filter['status_bahan'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filter['status_bahan'] === 'nonaktif')>Nonaktif</option>
                </select>
                <div class="grid grid-cols-2 gap-2 sm:col-span-2">
                    <button type="submit" class="tombol-sekunder">Terapkan</button>
                    <a href="{{ route('menu', ['cari_menu' => $filter['cari_menu'], 'kategori' => $filter['kategori'], 'status_menu' => $filter['status_menu']]) }}" class="tombol-sekunder">Reset</a>
                </div>
            </form>

            <div class="mt-5 grid gap-2">
                @forelse ($daftarBahan as $bahan)
                    <div class="rounded-xl border border-zinc-200 bg-white p-3 transition hover:border-emerald-200 hover:shadow-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-zinc-950">{{ $bahan->nama }}</div>
                                <div class="mt-1 text-xs text-zinc-500">{{ $bahan->satuan }} · {{ $bahan->resep_menu_count }} resep</div>
                            </div>
                            <span class="badge-status {{ $bahan->status_aktif ? 'badge-selesai' : 'badge-netral' }}">{{ $bahan->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <button type="button" class="tombol-sekunder px-2" aria-label="Edit bahan {{ $bahan->nama }}" data-modal-target="#modal-edit-bahan-{{ $bahan->id }}">Edit</button>
                            <form method="post" action="{{ route('menu.bahan.hapus', $bahan) }}" data-confirm-title="Hapus bahan {{ $bahan->nama }}?" data-confirm-text="Resep yang memakai bahan ini akan ikut terhapus dan riwayat pemakaian tetap menyimpan nama bahan." data-confirm-button="Hapus bahan" data-confirm-variant="danger">
                                @csrf @method('delete')
                                <button type="submit" class="tombol-bahaya w-full px-2" aria-label="Hapus bahan {{ $bahan->nama }}">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50/40 p-6 text-center text-sm text-zinc-600">
                        <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-white text-emerald-700 shadow-sm" aria-hidden="true"><x-lucide-package-search class="h-5 w-5" /></span>
                        @if (filled($filter['cari_bahan']) || $filter['status_bahan'] !== 'semua')
                            <p class="mt-3 font-semibold text-zinc-800">Tidak ada bahan yang cocok dengan filter</p>
                            <p class="mt-1">Ubah pencarian atau kembalikan filter bahan.</p>
                            <a href="{{ route('menu', ['cari_menu' => $filter['cari_menu'], 'kategori' => $filter['kategori'], 'status_menu' => $filter['status_menu']]) }}" class="tombol-sekunder mt-4">Hapus filter bahan</a>
                        @else
                            <p class="mt-3 font-semibold text-zinc-800">Belum ada bahan terdaftar</p>
                            <p class="mt-1">Tambahkan bahan agar dapat digunakan pada resep menu.</p>
                            <button type="button" class="tombol-sekunder mt-4" data-modal-target="#modal-tambah-bahan">Tambah bahan</button>
                        @endif
                    </div>
                @endforelse
            </div>
            <div class="mt-4">{{ $daftarBahan->links() }}</div>
        </section>
    </div>

    @php($resepTambahMenu = $formAktif === 'menu.simpan' ? old('resep', []) : [])
    <dialog id="modal-tambah-menu" class="dialog-admin" aria-labelledby="judul-modal-tambah-menu" @if ($modalTerbuka === 'modal-tambah-menu') data-modal-open-on-load @endif>
        <form method="post" action="{{ route('menu.simpan') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_form_id" value="menu.simpan">
            <input type="hidden" name="modal_terbuka" value="modal-tambah-menu">
            <div class="dialog-admin-header">
                <div>
                    <h2 id="judul-modal-tambah-menu" class="judul-panel">Tambah Menu</h2>
                    <p class="teks-redup mt-1">Isi data utama menu yang akan tampil di POS.</p>
                </div>
                <button type="button" class="tombol-sekunder" data-modal-close>Tutup</button>
            </div>
            <div class="dialog-admin-body grid gap-4 md:grid-cols-2">
                <label class="label-admin">Nama Menu
                    <input name="nama" value="{{ $formAktif === 'menu.simpan' ? old('nama') : '' }}" placeholder="Nama menu" class="input-admin mt-1" required>
                </label>
                <label class="label-admin">Kategori
                    <select name="kategori_menu_id" class="input-admin mt-1">
                        <option value="" @selected(($formAktif === 'menu.simpan' ? old('kategori_menu_id') : '') === '')>Tanpa kategori</option>
                        @foreach ($daftarKategori as $kategori)
                            <option value="{{ $kategori->id }}" @selected((string) ($formAktif === 'menu.simpan' ? old('kategori_menu_id') : '') === (string) $kategori->id)>{{ $kategori->nama }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="label-admin md:col-span-2">Gambar Menu
                    <img src="" alt="Preview gambar menu" class="mt-2 hidden h-28 w-28 rounded-md object-cover" data-image-preview>
                    <input name="gambar_menu" type="file" accept="image/png,image/jpeg,image/webp" class="input-admin mt-1" data-image-input>
                    <span class="mt-1 block text-xs font-normal text-zinc-500">PNG, JPG, atau WebP maksimal 4 MB.</span>
                </label>
                <x-field-uang id="harga-jual-tambah" name="harga_jual" label="Harga Jual" :use-old="$formAktif === 'menu.simpan'" placeholder="Harga jual" required />
                <div class="label-admin field-dengan-bantuan">
                    <div class="label-dengan-bantuan">
                        <label for="stok-menu-tambah">Stok Menu</label>
                        <button type="button" class="tombol-bantuan-field" data-help-toggle="bantuan-stok-menu-tambah" aria-controls="bantuan-stok-menu-tambah" aria-expanded="false" title="Bantuan Stok Menu">?</button>
                    </div>
                    <p id="bantuan-stok-menu-tambah" class="panel-bantuan-field" hidden>Jumlah porsi atau item menu yang siap dijual. Angka ini otomatis berkurang saat transaksi berhasil.</p>
                    <input id="stok-menu-tambah" name="stok_menu" type="number" min="0" value="{{ $formAktif === 'menu.simpan' ? old('stok_menu') : '' }}" placeholder="Stok menu" class="input-admin mt-1" required>
                </div>
                <label class="mt-6 flex items-center gap-2 text-sm font-medium text-zinc-700"><input type="checkbox" name="status_aktif" value="1" @checked($formAktif === 'menu.simpan' ? old('status_aktif') : true)> Aktif</label>
                <label class="label-admin md:col-span-2">Deskripsi
                    <textarea name="deskripsi" placeholder="Deskripsi menu" class="input-admin mt-1" rows="3">{{ $formAktif === 'menu.simpan' ? old('deskripsi') : '' }}</textarea>
                </label>
                <div class="md:col-span-2 rounded-lg border border-zinc-200">
                    <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-sm font-semibold text-zinc-950">Bahan Menu</h3>
                            <p class="mt-1 text-xs text-zinc-500">Tambahkan bahan dan jumlah pemakaian per porsi sejak menu dibuat.</p>
                        </div>
                        <button type="button" class="tombol-sekunder" data-resep-add data-resep-template="#template-resep-tambah-menu" data-resep-container="#resep-tambah-menu">Tambah Bahan</button>
                    </div>
                    <div id="resep-tambah-menu" class="space-y-3 p-4" data-resep-container data-resep-index="{{ count($resepTambahMenu) }}">
                        @forelse ($resepTambahMenu as $index => $resep)
                            <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_160px_auto]" data-resep-row>
                                <div class="min-w-0 space-y-2" data-bahan-lookup data-bahan-api-url="{{ route('menu.bahan.opsi') }}">
                                    <label for="bahan-search-tambah-{{ $index }}" class="sr-only">Cari bahan untuk resep menu</label>
                                    <input id="bahan-search-tambah-{{ $index }}" type="search" maxlength="120" class="input-admin" placeholder="Cari nama bahan…" autocomplete="off" data-bahan-search>
                                    <label for="bahan-tambah-{{ $index }}" class="sr-only">Bahan untuk resep menu</label>
                                    <select id="bahan-tambah-{{ $index }}" name="resep[{{ $index }}][bahan_id]" class="input-admin" data-resep-bahan-select data-selected-value="{{ $resep['bahan_id'] ?? '' }}" required>
                                        <option value="">Memuat daftar bahan…</option>
                                    </select>
                                    <p class="hidden text-xs text-zinc-500" data-bahan-empty>Tidak ada bahan yang cocok. Ubah kata pencarian.</p>
                                    <p class="sr-only" data-bahan-status role="status" aria-live="polite"></p>
                                    <button type="button" class="tombol-sekunder hidden min-h-9 w-full text-xs" data-bahan-load-more>Muat bahan lainnya</button>
                                    <button type="button" class="tombol-sekunder hidden min-h-9 w-full text-xs" data-bahan-retry>Coba muat ulang bahan</button>
                                </div>
                                <input name="resep[{{ $index }}][jumlah_bahan]" type="number" step="0.001" min="0.001" value="{{ $resep['jumlah_bahan'] ?? '' }}" placeholder="Jumlah" aria-label="Jumlah bahan per porsi" class="input-admin">
                                <button type="button" class="tombol-sekunder" data-resep-remove>Hapus</button>
                            </div>
                        @empty
                            <p class="text-sm text-zinc-500" data-resep-empty>Belum ada bahan ditambahkan.</p>
                        @endforelse
                    </div>
                    <template id="template-resep-tambah-menu">
                        <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_160px_auto]" data-resep-row>
                            <div class="min-w-0 space-y-2" data-bahan-lookup data-bahan-api-url="{{ route('menu.bahan.opsi') }}">
                                <input type="search" maxlength="120" class="input-admin" placeholder="Cari nama bahan…" autocomplete="off" aria-label="Cari bahan untuk resep menu" data-bahan-search>
                                <select name="resep[__INDEX__][bahan_id]" class="input-admin" aria-label="Bahan untuk resep menu" data-resep-bahan-select data-selected-value="" required>
                                    <option value="">Memuat daftar bahan…</option>
                                </select>
                                <p class="hidden text-xs text-zinc-500" data-bahan-empty>Tidak ada bahan yang cocok. Ubah kata pencarian.</p>
                                <p class="sr-only" data-bahan-status role="status" aria-live="polite"></p>
                                <button type="button" class="tombol-sekunder hidden min-h-9 w-full text-xs" data-bahan-load-more>Muat bahan lainnya</button>
                                <button type="button" class="tombol-sekunder hidden min-h-9 w-full text-xs" data-bahan-retry>Coba muat ulang bahan</button>
                            </div>
                            <input name="resep[__INDEX__][jumlah_bahan]" type="number" step="0.001" min="0.001" placeholder="Jumlah" aria-label="Jumlah bahan per porsi" class="input-admin">
                            <button type="button" class="tombol-sekunder" data-resep-remove>Hapus</button>
                        </div>
                    </template>
                </div>
            </div>
            <div class="dialog-admin-footer">
                <button type="button" class="tombol-sekunder" data-modal-close>Batal</button>
                <button class="tombol-utama">Simpan Menu</button>
            </div>
        </form>
    </dialog>

    <dialog id="modal-tambah-bahan" class="dialog-admin" aria-labelledby="judul-modal-tambah-bahan" @if ($modalTerbuka === 'modal-tambah-bahan') data-modal-open-on-load @endif>
        <form method="post" action="{{ route('menu.bahan.simpan') }}">
            @csrf
            <input type="hidden" name="_form_id" value="menu.bahan.simpan">
            <input type="hidden" name="modal_terbuka" value="modal-tambah-bahan">
            <div class="dialog-admin-header">
                <div>
                    <h2 id="judul-modal-tambah-bahan" class="judul-panel">Tambah Bahan</h2>
                    <p class="teks-redup mt-1">Bahan langsung tersedia untuk dipakai di resep menu.</p>
                </div>
                <button type="button" class="tombol-sekunder" data-modal-close>Tutup</button>
            </div>
            <div class="dialog-admin-body grid gap-4 md:grid-cols-2">
                <label class="label-admin">Nama Bahan
                    <input name="nama" value="{{ $formAktif === 'menu.bahan.simpan' ? old('nama') : '' }}" placeholder="Nama bahan" class="input-admin mt-1" required>
                </label>
                <label class="label-admin">Satuan
                    <input name="satuan" value="{{ $formAktif === 'menu.bahan.simpan' ? old('satuan') : '' }}" placeholder="Satuan" class="input-admin mt-1" required>
                </label>
                <label class="flex items-center gap-2 text-sm font-medium text-zinc-700"><input type="checkbox" name="status_aktif" value="1" @checked($formAktif === 'menu.bahan.simpan' ? old('status_aktif') : true)> Aktif</label>
            </div>
            <div class="dialog-admin-footer">
                <button type="button" class="tombol-sekunder" data-modal-close>Batal</button>
                <button class="tombol-utama">Simpan Bahan</button>
            </div>
        </form>
    </dialog>

    @foreach ($daftarMenu as $menu)
        @php($modalKelolaMenu = 'modal-kelola-menu-'.$menu->id)
        @php($formPerbaruiMenu = 'menu.perbarui.'.$menu->id)
        <dialog id="{{ $modalKelolaMenu }}" class="dialog-admin" aria-labelledby="judul-{{ $modalKelolaMenu }}" aria-describedby="deskripsi-{{ $modalKelolaMenu }}" @if ($modalTerbuka === $modalKelolaMenu) data-modal-open-on-load @endif>
            <div class="dialog-admin-header">
                <div>
                    <h2 id="judul-{{ $modalKelolaMenu }}" class="judul-panel">Kelola Menu</h2>
                    <p id="deskripsi-{{ $modalKelolaMenu }}" class="teks-redup mt-1">{{ $menu->nama }}</p>
                </div>
                <button type="button" class="tombol-sekunder" data-modal-close>Tutup</button>
            </div>
            <div class="dialog-admin-body space-y-5">
                <form id="form-menu-{{ $menu->id }}" method="post" action="{{ route('menu.perbarui', $menu) }}" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-2">
                    @csrf @method('put')
                    <input type="hidden" name="_form_id" value="{{ $formPerbaruiMenu }}">
                    <input type="hidden" name="modal_terbuka" value="{{ $modalKelolaMenu }}">
                    <label class="label-admin">Nama Menu
                        <input name="nama" value="{{ $formAktif === $formPerbaruiMenu ? old('nama') : $menu->nama }}" placeholder="Nama menu" class="input-admin mt-1" required>
                    </label>
                    <label class="label-admin">Kategori
                        <select name="kategori_menu_id" class="input-admin mt-1">
                            <option value="" @selected((string) ($formAktif === $formPerbaruiMenu ? old('kategori_menu_id') : $menu->kategori_menu_id) === '')>Tanpa kategori</option>
                            @foreach ($daftarKategori as $kategori)
                                <option value="{{ $kategori->id }}" @selected((string) ($formAktif === $formPerbaruiMenu ? old('kategori_menu_id') : $menu->kategori_menu_id) === (string) $kategori->id)>{{ $kategori->nama }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="label-admin md:col-span-2">Gambar Menu
                        <div class="mt-1 flex items-center gap-3">
                            @if ($menu->gambar_url)
                                <img src="{{ $menu->gambar_url }}" alt="{{ $menu->nama }}" class="h-16 w-16 shrink-0 rounded-md object-cover">
                            @else
                                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-md bg-zinc-100 text-xs font-semibold text-zinc-400">IMG</div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <input name="gambar_menu" type="file" accept="image/png,image/jpeg,image/webp" class="input-admin" data-image-input data-image-preview-target="#preview-menu-{{ $menu->id }}">
                                <img id="preview-menu-{{ $menu->id }}" src="" alt="Preview gambar menu" class="mt-2 hidden h-16 w-16 rounded-md object-cover" data-image-preview>
                                <span class="mt-1 block text-xs font-normal text-zinc-500">Kosongkan jika tidak ingin mengganti gambar.</span>
                            </div>
                        </div>
                    </label>
                    <x-field-uang id="harga-jual-{{ $menu->id }}" name="harga_jual" label="Harga Jual" :value="$menu->harga_jual" :use-old="$formAktif === $formPerbaruiMenu" placeholder="Harga jual" required />
                    <div class="label-admin field-dengan-bantuan">
                        <div class="label-dengan-bantuan">
                            <label for="stok-menu-{{ $menu->id }}">Stok Menu</label>
                            <button type="button" class="tombol-bantuan-field" data-help-toggle="bantuan-stok-menu-{{ $menu->id }}" aria-controls="bantuan-stok-menu-{{ $menu->id }}" aria-expanded="false" title="Bantuan Stok Menu">?</button>
                        </div>
                        <p id="bantuan-stok-menu-{{ $menu->id }}" class="panel-bantuan-field" hidden>Jumlah porsi atau item menu yang siap dijual. Angka ini otomatis berkurang saat transaksi berhasil.</p>
                        <input id="stok-menu-{{ $menu->id }}" name="stok_menu" type="number" min="0" value="{{ $formAktif === $formPerbaruiMenu ? old('stok_menu') : $menu->stok_menu }}" placeholder="Stok menu" class="input-admin mt-1" required>
                    </div>
                    <label class="mt-6 flex items-center gap-2 text-sm font-medium text-zinc-700"><input type="checkbox" name="status_aktif" value="1" @checked($formAktif === $formPerbaruiMenu ? old('status_aktif') : $menu->status_aktif)> Aktif</label>
                    <label class="label-admin md:col-span-2">Deskripsi
                        <textarea name="deskripsi" placeholder="Deskripsi menu" class="input-admin mt-1" rows="3">{{ $formAktif === $formPerbaruiMenu ? old('deskripsi') : $menu->deskripsi }}</textarea>
                    </label>
                </form>

                <div class="rounded-lg border border-zinc-200">
                    <div class="border-b border-zinc-100 p-4">
                        <h3 class="text-sm font-semibold text-zinc-950">Resep Per Porsi</h3>
                        <p class="mt-1 text-xs text-zinc-500">Tambah bahan dan jumlah pemakaian untuk menu ini.</p>
                    </div>
                    <div class="space-y-4 p-4">
                        @php($formTambahResep = 'menu.resep.simpan.'.$menu->id)
                        <form method="post" action="{{ route('menu.resep.simpan') }}" class="grid gap-3 md:grid-cols-[1fr_160px_auto]">
                            @csrf
                            <input type="hidden" name="_form_id" value="{{ $formTambahResep }}">
                            <input type="hidden" name="modal_terbuka" value="{{ $modalKelolaMenu }}">
                            <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                            <div class="min-w-0 space-y-2" data-bahan-lookup data-bahan-api-url="{{ route('menu.bahan.opsi') }}">
                                <label for="bahan-search-menu-{{ $menu->id }}" class="sr-only">Cari bahan untuk resep {{ $menu->nama }}</label>
                                <input id="bahan-search-menu-{{ $menu->id }}" type="search" maxlength="120" class="input-admin" placeholder="Cari nama bahan…" autocomplete="off" data-bahan-search>
                                <label for="bahan-pilih-menu-{{ $menu->id }}" class="sr-only">Pilih bahan untuk resep {{ $menu->nama }}</label>
                                <select id="bahan-pilih-menu-{{ $menu->id }}" name="bahan_id" class="input-admin" data-resep-bahan-select data-selected-value="{{ $formAktif === $formTambahResep ? old('bahan_id') : '' }}" required>
                                    <option value="">Memuat daftar bahan…</option>
                                </select>
                                <p class="hidden text-xs text-zinc-500" data-bahan-empty>Tidak ada bahan yang cocok. Ubah kata pencarian.</p>
                                <p class="sr-only" data-bahan-status role="status" aria-live="polite"></p>
                                <button type="button" class="tombol-sekunder hidden min-h-9 w-full text-xs" data-bahan-load-more>Muat bahan lainnya</button>
                                <button type="button" class="tombol-sekunder hidden min-h-9 w-full text-xs" data-bahan-retry>Coba muat ulang bahan</button>
                            </div>
                            <input name="jumlah_bahan" type="number" step="0.001" min="0.001" value="{{ $formAktif === $formTambahResep ? old('jumlah_bahan') : '' }}" placeholder="Jumlah" aria-label="Jumlah bahan per porsi" class="input-admin" required>
                            <button class="tombol-utama">Tambah</button>
                        </form>

                        <div class="divide-y divide-zinc-100 rounded-lg border border-zinc-200">
                            @forelse ($menu->resep as $resep)
                                @php($formPerbaruiResep = 'menu.resep.perbarui.'.$resep->id)
                                <div class="grid gap-3 p-3 md:grid-cols-[1fr_160px_auto] md:items-center">
                                    <div>
                                        <div class="font-semibold text-zinc-950">{{ $resep->bahan->nama }}</div>
                                        <div class="text-xs text-zinc-500">{{ $resep->bahan->satuan }}</div>
                                    </div>
                                    <form id="resep-menu-{{ $resep->id }}" method="post" action="{{ route('menu.resep.simpan') }}">
                                        @csrf
                                        <input type="hidden" name="_form_id" value="{{ $formPerbaruiResep }}">
                                        <input type="hidden" name="modal_terbuka" value="{{ $modalKelolaMenu }}">
                                        <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                        <input type="hidden" name="bahan_id" value="{{ $resep->bahan_id }}">
                                        <input name="jumlah_bahan" type="number" step="0.001" min="0.001" value="{{ $formAktif === $formPerbaruiResep ? old('jumlah_bahan') : $resep->jumlah_bahan }}" placeholder="Jumlah" aria-label="Jumlah {{ $resep->bahan->nama }} per porsi" class="input-admin-ringkas">
                                    </form>
                                    <div class="flex justify-end gap-2">
                                        <button form="resep-menu-{{ $resep->id }}" class="tombol-sekunder">Simpan</button>
                                        <form method="post" action="{{ route('menu.resep.hapus', $resep) }}" data-confirm-title="Hapus {{ $resep->bahan->nama }} dari resep?" data-confirm-text="Bahan ini akan dihapus dari resep menu tersebut." data-confirm-button="Hapus dari resep" data-confirm-variant="danger">
                                            @csrf @method('delete')
                                            <button class="tombol-bahaya">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="p-4 text-sm text-zinc-500">Belum ada bahan pada resep menu ini.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
            <div class="dialog-admin-footer">
                <button type="button" class="tombol-sekunder" data-modal-close>Batal</button>
                <button form="form-menu-{{ $menu->id }}" class="tombol-utama">Simpan Data Menu</button>
            </div>
        </dialog>
    @endforeach

    @foreach ($daftarBahan as $bahan)
        @php($modalEditBahan = 'modal-edit-bahan-'.$bahan->id)
        @php($formPerbaruiBahan = 'menu.bahan.perbarui.'.$bahan->id)
        <dialog id="{{ $modalEditBahan }}" class="dialog-admin" aria-labelledby="judul-{{ $modalEditBahan }}" aria-describedby="deskripsi-{{ $modalEditBahan }}" @if ($modalTerbuka === $modalEditBahan) data-modal-open-on-load @endif>
            <form method="post" action="{{ route('menu.bahan.perbarui', $bahan) }}">
                @csrf @method('put')
                <input type="hidden" name="_form_id" value="{{ $formPerbaruiBahan }}">
                <input type="hidden" name="modal_terbuka" value="{{ $modalEditBahan }}">
                <div class="dialog-admin-header">
                    <div>
                        <h2 id="judul-{{ $modalEditBahan }}" class="judul-panel">Edit Bahan</h2>
                        <p id="deskripsi-{{ $modalEditBahan }}" class="teks-redup mt-1">{{ $bahan->nama }}</p>
                    </div>
                    <button type="button" class="tombol-sekunder" data-modal-close>Tutup</button>
                </div>
                <div class="dialog-admin-body grid gap-4 md:grid-cols-2">
                    <label class="label-admin">Nama Bahan
                        <input name="nama" value="{{ $formAktif === $formPerbaruiBahan ? old('nama') : $bahan->nama }}" placeholder="Nama bahan" class="input-admin mt-1" required>
                    </label>
                    <label class="label-admin">Satuan
                        <input name="satuan" value="{{ $formAktif === $formPerbaruiBahan ? old('satuan') : $bahan->satuan }}" placeholder="Satuan" class="input-admin mt-1" required>
                    </label>
                    <label class="flex items-center gap-2 text-sm font-medium text-zinc-700"><input type="checkbox" name="status_aktif" value="1" @checked($formAktif === $formPerbaruiBahan ? old('status_aktif') : $bahan->status_aktif)> Aktif</label>
                </div>
                <div class="dialog-admin-footer">
                    <button type="button" class="tombol-sekunder" data-modal-close>Batal</button>
                    <button class="tombol-utama">Simpan Perubahan</button>
                </div>
            </form>
        </dialog>
    @endforeach

@endsection
