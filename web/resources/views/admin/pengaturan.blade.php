@extends('layouts.admin', ['judul' => 'Pengaturan Toko'])

@section('konten')
    @php($formAktif = old('_form_id') === 'pengaturan.simpan')

    <section class="panel-admin max-w-2xl">
        <div class="mb-4">
            <h2 class="judul-panel">Identitas Toko</h2>
            <p class="teks-redup mt-1">Informasi ini dipakai pada struk dan tampilan operasional.</p>
        </div>
        <form method="post" action="{{ route('pengaturan.simpan') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_form_id" value="pengaturan.simpan">
            <label class="label-admin block">Nama Toko
                <input name="nama_toko" value="{{ $formAktif ? old('nama_toko') : $pengaturanToko->nama_toko }}" placeholder="Nama toko" class="input-admin mt-1" required>
            </label>
            <label class="label-admin block">Alamat
                <textarea name="alamat" placeholder="Alamat toko" class="input-admin mt-1" rows="3">{{ $formAktif ? old('alamat') : $pengaturanToko->alamat }}</textarea>
            </label>
            <label class="label-admin block">Nomor Telepon
                <input name="nomor_telepon" value="{{ $formAktif ? old('nomor_telepon') : $pengaturanToko->nomor_telepon }}" placeholder="Nomor telepon toko" class="input-admin mt-1">
            </label>
            <label class="label-admin block">Teks Struk
                <input name="teks_struk" value="{{ $formAktif ? old('teks_struk') : $pengaturanToko->teks_struk }}" placeholder="Teks penutup struk" class="input-admin mt-1">
            </label>
            <button class="tombol-utama">Simpan Pengaturan</button>
        </form>
    </section>
@endsection
