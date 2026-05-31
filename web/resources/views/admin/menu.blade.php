@extends('layouts.admin', ['judul' => 'Menu'])

@section('konten')
    @php($modalTerbuka = old('modal_terbuka'))
    @php($formAktif = old('_form_id'))

    <section class="panel-admin">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <h2 class="judul-panel">Workspace Menu</h2>
                <p class="teks-redup mt-1">Kelola menu, bahan, dan resep per porsi dari satu halaman.</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <button type="button" class="tombol-sekunder" data-modal-target="#modal-tambah-bahan">Tambah Bahan</button>
                <button type="button" class="tombol-utama" data-modal-target="#modal-tambah-menu">Tambah Menu</button>
            </div>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3">
                <div class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Total menu</div>
                <div class="mt-1 text-2xl font-bold text-zinc-950">{{ $daftarMenu->total() }}</div>
            </div>
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3">
                <div class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Menu aktif</div>
                <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $jumlahMenuAktif }}</div>
            </div>
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3">
                <div class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Total bahan</div>
                <div class="mt-1 text-2xl font-bold text-zinc-950">{{ $daftarBahan->total() }}</div>
            </div>
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3">
                <div class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Bahan aktif</div>
                <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $jumlahBahanAktif }}</div>
            </div>
        </div>
    </section>

    <div class="mt-4 grid gap-4 2xl:grid-cols-[minmax(0,1.35fr)_minmax(360px,0.65fr)]">
        <section class="panel-admin min-w-0">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <h2 class="judul-panel">Daftar Menu</h2>
                    <p class="teks-redup mt-1">Buka kelola untuk mengubah data menu dan resepnya.</p>
                </div>
            </div>

            <form method="get" class="mt-5 grid gap-3 lg:grid-cols-[1fr_220px_180px_auto_auto]">
                <input name="cari_menu" value="{{ $filter['cari_menu'] }}" placeholder="Cari nama atau deskripsi menu" class="input-admin">
                <input type="hidden" name="cari_bahan" value="{{ $filter['cari_bahan'] }}">
                <input type="hidden" name="status_bahan" value="{{ $filter['status_bahan'] }}">
                <select name="kategori" class="input-admin">
                    <option value="">Semua kategori</option>
                    @foreach ($daftarKategori as $kategori)
                        <option value="{{ $kategori->id }}" @selected((string) $filter['kategori'] === (string) $kategori->id)>{{ $kategori->nama }}</option>
                    @endforeach
                </select>
                <select name="status_menu" class="input-admin">
                    <option value="semua" @selected($filter['status_menu'] === 'semua')>Semua status</option>
                    <option value="aktif" @selected($filter['status_menu'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filter['status_menu'] === 'nonaktif')>Nonaktif</option>
                </select>
                <button class="tombol-sekunder">Terapkan</button>
                <a href="{{ route('menu', ['cari_bahan' => $filter['cari_bahan'], 'status_bahan' => $filter['status_bahan']]) }}" class="tombol-sekunder">Reset</a>
            </form>

            <div class="mt-5 tabel-bungkus">
                <table class="tabel-admin w-full table-fixed">
                    <colgroup>
                        <col class="w-[33%]">
                        <col class="w-[14%]">
                        <col class="w-[11%]">
                        <col class="w-[8%]">
                        <col class="w-[9%]">
                        <col class="w-[9%]">
                        <col class="w-[16%]">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Kategori</th>
                            <th class="text-right">Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th>Resep</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($daftarMenu as $menu)
                        <tr>
                            <td>
                                <div class="flex min-w-0 items-center gap-3">
                                    @if ($menu->gambar_url)
                                        <img src="{{ $menu->gambar_url }}" alt="{{ $menu->nama }}" class="h-12 w-12 shrink-0 rounded-md object-cover">
                                    @else
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-md bg-zinc-100 text-xs font-semibold text-zinc-400">IMG</div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="truncate font-semibold text-zinc-950">{{ $menu->nama }}</div>
                                        <div class="mt-1 truncate text-xs text-zinc-500">{{ $menu->deskripsi ?: 'Tanpa deskripsi' }}</div>
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            @if (! $menu->gambar_url)
                                                <span class="badge-status badge-dibatalkan">Tanpa gambar</span>
                                            @endif
                                            @if (! $menu->kategori)
                                                <span class="badge-status badge-netral">Tanpa kategori</span>
                                            @endif
                                            @if ($menu->resep_count < 1)
                                                <span class="badge-status badge-netral">Tanpa resep</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="truncate">{{ $menu->kategori->nama ?? 'Tanpa kategori' }}</td>
                            <td class="whitespace-nowrap text-right font-semibold text-zinc-950">Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}</td>
                            <td>
                                <div class="font-medium text-zinc-900">{{ $menu->stok_menu }}</div>
                            </td>
                            <td><span class="badge-status {{ $menu->status_aktif ? 'badge-selesai' : 'badge-netral' }}">{{ $menu->status_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="whitespace-nowrap">{{ $menu->resep_count }} bahan</td>
                            <td>
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" class="tombol-sekunder px-2" data-modal-target="#modal-kelola-menu-{{ $menu->id }}">Kelola</button>
                                    <form method="post" action="{{ route('menu.hapus', $menu) }}" onsubmit="return confirm('Hapus menu ini? Resep menu akan ikut terhapus dan riwayat transaksi tetap menyimpan nama menu.')">
                                        @csrf @method('delete')
                                        <button class="tombol-bahaya w-full px-2">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-zinc-500">Tidak ada menu yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $daftarMenu->links() }}</div>
        </section>

        <section class="panel-admin min-w-0">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="judul-panel">Bahan</h2>
                    <p class="teks-redup mt-1">Satuan bahan untuk semua resep.</p>
                </div>
                <button type="button" class="tombol-sekunder" data-modal-target="#modal-tambah-bahan">Tambah</button>
            </div>

            <form method="get" class="mt-5 grid gap-3 sm:grid-cols-[1fr_150px_auto_auto]">
                <input type="hidden" name="cari_menu" value="{{ $filter['cari_menu'] }}">
                <input type="hidden" name="kategori" value="{{ $filter['kategori'] }}">
                <input type="hidden" name="status_menu" value="{{ $filter['status_menu'] }}">
                <input name="cari_bahan" value="{{ $filter['cari_bahan'] }}" placeholder="Cari bahan atau satuan" class="input-admin">
                <select name="status_bahan" class="input-admin">
                    <option value="semua" @selected($filter['status_bahan'] === 'semua')>Semua status</option>
                    <option value="aktif" @selected($filter['status_bahan'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filter['status_bahan'] === 'nonaktif')>Nonaktif</option>
                </select>
                <button class="tombol-sekunder sm:col-span-1">Terapkan</button>
                <a href="{{ route('menu', ['cari_menu' => $filter['cari_menu'], 'kategori' => $filter['kategori'], 'status_menu' => $filter['status_menu']]) }}" class="tombol-sekunder sm:col-span-1">Reset</a>
            </form>

            <div class="mt-5 grid gap-2">
                @forelse ($daftarBahan as $bahan)
                    <div class="rounded-lg border border-zinc-200 bg-white p-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-zinc-950">{{ $bahan->nama }}</div>
                                <div class="mt-1 text-xs text-zinc-500">{{ $bahan->satuan }} · {{ $bahan->resep_menu_count }} resep</div>
                            </div>
                            <span class="badge-status {{ $bahan->status_aktif ? 'badge-selesai' : 'badge-netral' }}">{{ $bahan->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <button type="button" class="tombol-sekunder px-2" data-modal-target="#modal-edit-bahan-{{ $bahan->id }}">Edit</button>
                            <form method="post" action="{{ route('menu.bahan.hapus', $bahan) }}" onsubmit="return confirm('Hapus bahan ini? Resep yang memakai bahan ini akan ikut terhapus dan riwayat pemakaian tetap menyimpan nama bahan.')">
                                @csrf @method('delete')
                                <button class="tombol-bahaya w-full px-2">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-sm text-zinc-500">Tidak ada bahan yang cocok dengan filter.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $daftarBahan->links() }}</div>
        </section>
    </div>

    @php($resepTambahMenu = $formAktif === 'menu.simpan' ? old('resep', []) : [])
    <dialog id="modal-tambah-menu" class="dialog-admin" @if ($modalTerbuka === 'modal-tambah-menu') data-modal-open-on-load @endif>
        <form method="post" action="{{ route('menu.simpan') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_form_id" value="menu.simpan">
            <input type="hidden" name="modal_terbuka" value="modal-tambah-menu">
            <div class="dialog-admin-header">
                <div>
                    <h2 class="judul-panel">Tambah Menu</h2>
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
                            <div class="grid gap-3 md:grid-cols-[1fr_160px_auto]" data-resep-row>
                                <select name="resep[{{ $index }}][bahan_id]" class="input-admin">
                                    <option value="">Pilih bahan</option>
                                    @foreach ($daftarBahanAktif as $bahan)
                                        <option value="{{ $bahan->id }}" @selected((string) ($resep['bahan_id'] ?? '') === (string) $bahan->id)>{{ $bahan->nama }} ({{ $bahan->satuan }})</option>
                                    @endforeach
                                </select>
                                <input name="resep[{{ $index }}][jumlah_bahan]" type="number" step="0.001" min="0.001" value="{{ $resep['jumlah_bahan'] ?? '' }}" placeholder="Jumlah" class="input-admin">
                                <button type="button" class="tombol-sekunder" data-resep-remove>Hapus</button>
                            </div>
                        @empty
                            <p class="text-sm text-zinc-500" data-resep-empty>Belum ada bahan ditambahkan.</p>
                        @endforelse
                    </div>
                    <template id="template-resep-tambah-menu">
                        <div class="grid gap-3 md:grid-cols-[1fr_160px_auto]" data-resep-row>
                            <select name="resep[__INDEX__][bahan_id]" class="input-admin">
                                <option value="">Pilih bahan</option>
                                @foreach ($daftarBahanAktif as $bahan)
                                    <option value="{{ $bahan->id }}">{{ $bahan->nama }} ({{ $bahan->satuan }})</option>
                                @endforeach
                            </select>
                            <input name="resep[__INDEX__][jumlah_bahan]" type="number" step="0.001" min="0.001" placeholder="Jumlah" class="input-admin">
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

    <dialog id="modal-tambah-bahan" class="dialog-admin" @if ($modalTerbuka === 'modal-tambah-bahan') data-modal-open-on-load @endif>
        <form method="post" action="{{ route('menu.bahan.simpan') }}">
            @csrf
            <input type="hidden" name="_form_id" value="menu.bahan.simpan">
            <input type="hidden" name="modal_terbuka" value="modal-tambah-bahan">
            <div class="dialog-admin-header">
                <div>
                    <h2 class="judul-panel">Tambah Bahan</h2>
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
        <dialog id="{{ $modalKelolaMenu }}" class="dialog-admin" @if ($modalTerbuka === $modalKelolaMenu) data-modal-open-on-load @endif>
            <div class="dialog-admin-header">
                <div>
                    <h2 class="judul-panel">Kelola Menu</h2>
                    <p class="teks-redup mt-1">{{ $menu->nama }}</p>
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
                            <select name="bahan_id" class="input-admin" required>
                                <option value="" @selected(($formAktif === $formTambahResep ? old('bahan_id') : '') === '')>Pilih bahan</option>
                                @foreach ($daftarBahanAktif as $bahan)
                                    <option value="{{ $bahan->id }}" @selected((string) ($formAktif === $formTambahResep ? old('bahan_id') : '') === (string) $bahan->id)>{{ $bahan->nama }} ({{ $bahan->satuan }})</option>
                                @endforeach
                            </select>
                            <input name="jumlah_bahan" type="number" step="0.001" min="0.001" value="{{ $formAktif === $formTambahResep ? old('jumlah_bahan') : '' }}" placeholder="Jumlah" class="input-admin" required>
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
                                        <input name="jumlah_bahan" type="number" step="0.001" min="0.001" value="{{ $formAktif === $formPerbaruiResep ? old('jumlah_bahan') : $resep->jumlah_bahan }}" placeholder="Jumlah" class="input-admin-ringkas">
                                    </form>
                                    <div class="flex justify-end gap-2">
                                        <button form="resep-menu-{{ $resep->id }}" class="tombol-sekunder">Simpan</button>
                                        <form method="post" action="{{ route('menu.resep.hapus', $resep) }}" onsubmit="return confirm('Hapus bahan dari resep menu ini?')">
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
        <dialog id="{{ $modalEditBahan }}" class="dialog-admin" @if ($modalTerbuka === $modalEditBahan) data-modal-open-on-load @endif>
            <form method="post" action="{{ route('menu.bahan.perbarui', $bahan) }}">
                @csrf @method('put')
                <input type="hidden" name="_form_id" value="{{ $formPerbaruiBahan }}">
                <input type="hidden" name="modal_terbuka" value="{{ $modalEditBahan }}">
                <div class="dialog-admin-header">
                    <div>
                        <h2 class="judul-panel">Edit Bahan</h2>
                        <p class="teks-redup mt-1">{{ $bahan->nama }}</p>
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
