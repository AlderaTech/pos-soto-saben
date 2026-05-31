@extends('layouts.admin', ['judul' => 'Kategori Menu'])

@section('konten')
    @php($formAktif = old('_form_id'))

    <section class="panel-admin">
        <div class="mb-4">
            <h2 class="judul-panel">Tambah Kategori</h2>
            <p class="teks-redup mt-1">Kelompokkan menu agar daftar produk lebih mudah dibaca.</p>
        </div>
        <form method="post" action="{{ route('kategori-menu.simpan') }}" class="grid items-center gap-3 md:grid-cols-[minmax(160px,1fr)_minmax(180px,2fr)_74px_96px]">
            @csrf
            <input type="hidden" name="_form_id" value="kategori-menu.simpan">
            <input name="nama" value="{{ $formAktif === 'kategori-menu.simpan' ? old('nama') : '' }}" placeholder="Nama kategori" class="input-admin" required>
            <input name="deskripsi" value="{{ $formAktif === 'kategori-menu.simpan' ? old('deskripsi') : '' }}" placeholder="Deskripsi kategori" class="input-admin">
            <label class="flex items-center gap-2 text-sm font-medium text-zinc-700"><input type="checkbox" name="status_aktif" value="1" @checked($formAktif === 'kategori-menu.simpan' ? old('status_aktif') : true)> Aktif</label>
            <button class="tombol-utama h-10 px-3 whitespace-nowrap">Simpan</button>
        </form>
    </section>

    <section class="panel-admin mt-4">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="judul-panel">Daftar Kategori</h2>
                <p class="teks-redup mt-1">Perbarui nama, deskripsi, dan status kategori.</p>
            </div>
            <span class="badge-status badge-netral">{{ $daftarKategori->total() }} kategori</span>
        </div>
        <div class="tabel-bungkus">
            <table class="tabel-admin">
                <thead><tr><th>Nama</th><th>Deskripsi</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                @forelse ($daftarKategori as $kategori)
                    @php($formPerbaruiKategori = 'kategori-menu.perbarui.'.$kategori->id)
                    <tr>
                        <td><input form="perbarui-kategori-{{ $kategori->id }}" name="nama" value="{{ $formAktif === $formPerbaruiKategori ? old('nama') : $kategori->nama }}" placeholder="Nama kategori" class="input-admin-ringkas min-w-48"></td>
                        <td><input form="perbarui-kategori-{{ $kategori->id }}" name="deskripsi" value="{{ $formAktif === $formPerbaruiKategori ? old('deskripsi') : $kategori->deskripsi }}" placeholder="Deskripsi kategori" class="input-admin-ringkas min-w-64"></td>
                        <td><label class="flex items-center gap-2 text-sm font-medium text-zinc-700"><input form="perbarui-kategori-{{ $kategori->id }}" type="checkbox" name="status_aktif" value="1" @checked($formAktif === $formPerbaruiKategori ? old('status_aktif') : $kategori->status_aktif)> Aktif</label></td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <form id="perbarui-kategori-{{ $kategori->id }}" method="post" action="{{ route('kategori-menu.perbarui', $kategori) }}">
                                    @csrf @method('put')
                                    <input type="hidden" name="_form_id" value="{{ $formPerbaruiKategori }}">
                                    <button class="tombol-sekunder">Perbarui</button>
                                </form>
                                <form method="post" action="{{ route('kategori-menu.hapus', $kategori) }}" onsubmit="return confirm('Hapus kategori ini? Menu yang memakai kategori ini akan menjadi tanpa kategori.')">
                                    @csrf @method('delete')
                                    <button class="tombol-bahaya">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-zinc-500">Belum ada kategori.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $daftarKategori->links() }}</div>
    </section>
@endsection
