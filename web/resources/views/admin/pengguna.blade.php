@extends('layouts.admin', ['judul' => 'Pengguna'])

@section('konten')
    <section class="panel-admin">
        <div class="mb-4">
            <h2 class="judul-panel">Tambah Pengguna</h2>
            <p class="teks-redup mt-1">Atur akses kasir, admin, dan pemilik toko.</p>
        </div>
        <form method="post" action="{{ route('pengguna.simpan') }}" class="grid gap-3 md:grid-cols-6">
            @csrf
            <input name="nama" placeholder="Nama pengguna" class="input-admin" required>
            <input name="email" type="email" placeholder="Email pengguna" class="input-admin" required>
            <input name="password" type="password" placeholder="Kata sandi" class="input-admin" required>
            <select name="peran" class="input-admin"><option value="kasir">Kasir</option><option value="admin">Admin</option><option value="pemilik">Pemilik</option></select>
            <label class="flex items-center gap-2 text-sm font-medium text-zinc-700"><input type="checkbox" name="status_aktif" value="1" checked> Aktif</label>
            <button class="tombol-utama">Simpan</button>
        </form>
    </section>

    <section class="panel-admin mt-4">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="judul-panel">Daftar Pengguna</h2>
                <p class="teks-redup mt-1">Ubah peran, status aktif, dan kata sandi pengguna.</p>
            </div>
            <span class="badge-status badge-netral">{{ $daftarPengguna->total() }} pengguna</span>
        </div>
        <div class="tabel-bungkus">
            <table class="tabel-admin">
                <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Kata Sandi Baru</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                @forelse ($daftarPengguna as $pengguna)
                    <tr>
                        <td><input form="perbarui-pengguna-{{ $pengguna->id }}" name="nama" value="{{ $pengguna->nama }}" placeholder="Nama pengguna" class="input-admin-ringkas min-w-44"></td>
                        <td><input form="perbarui-pengguna-{{ $pengguna->id }}" name="email" type="email" value="{{ $pengguna->email }}" placeholder="Email pengguna" class="input-admin-ringkas min-w-56"></td>
                        <td><select form="perbarui-pengguna-{{ $pengguna->id }}" name="peran" class="input-admin-ringkas min-w-32">@foreach (['pemilik','admin','kasir'] as $peran)<option value="{{ $peran }}" @selected($pengguna->peran === $peran)>{{ ucfirst($peran) }}</option>@endforeach</select></td>
                        <td><label class="flex items-center gap-2 text-sm font-medium text-zinc-700"><input form="perbarui-pengguna-{{ $pengguna->id }}" type="checkbox" name="status_aktif" value="1" @checked($pengguna->status_aktif)> Aktif</label></td>
                        <td><input form="perbarui-pengguna-{{ $pengguna->id }}" name="password" type="password" placeholder="Kosongkan jika tetap" class="input-admin-ringkas min-w-44"></td>
                        <td class="text-right">
                            <form id="perbarui-pengguna-{{ $pengguna->id }}" method="post" action="{{ route('pengguna.perbarui', $pengguna) }}">
                                @csrf @method('put')
                                <button class="tombol-sekunder">Perbarui</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-zinc-500">Belum ada pengguna.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $daftarPengguna->links() }}</div>
    </section>
@endsection
