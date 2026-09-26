@extends('layouts.admin', ['judul' => 'Pengaturan Toko'])

@section('konten')
    @php($formAktif = old('_form_id') === 'pengaturan.simpan')
    @php($deskripsiTeksStruk = 'pengaturan-teks-struk-bantuan'.($formAktif && $errors->has('teks_struk') ? ' pengaturan-teks-struk-error' : ''))

    <section aria-labelledby="judul-pengaturan" class="panel-admin overflow-hidden border-emerald-100/80 p-0">
        <header class="border-b border-emerald-100/80 bg-gradient-to-br from-emerald-50/90 via-white to-white px-4 py-5 sm:px-6 sm:py-6">
            <div class="flex items-start gap-3 sm:gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-emerald-100 bg-white text-emerald-700 shadow-sm shadow-emerald-950/5" aria-hidden="true">
                    <x-lucide-store class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Profil usaha</p>
                    <h2 id="judul-pengaturan" class="mt-1 text-lg font-bold tracking-tight text-zinc-950 sm:text-xl">Identitas Toko</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-relaxed text-zinc-600">Atur informasi Soto Saben yang dicantumkan pada struk transaksi.</p>
                </div>
            </div>
        </header>

        <form method="post" action="{{ route('pengaturan.simpan') }}" class="p-4 sm:p-6">
            @csrf
            <input type="hidden" name="_form_id" value="pengaturan.simpan">

            <section aria-labelledby="judul-identitas" class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h3 id="judul-identitas" class="text-sm font-bold text-zinc-900">Informasi toko</h3>
                    <p class="mt-1 text-xs leading-relaxed text-zinc-500">Nama, alamat, dan nomor telepon akan membantu pelanggan mengenali toko pada struk.</p>
                </div>

                <div class="min-w-0">
                    <label for="pengaturan-nama-toko" class="mb-1.5 block text-sm font-semibold text-zinc-700">Nama toko <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="pengaturan-nama-toko" name="nama_toko" value="{{ $formAktif ? old('nama_toko') : $pengaturanToko->nama_toko }}" placeholder="Contoh: Soto Saben" autocomplete="organization" class="input-admin {{ $formAktif && $errors->has('nama_toko') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif && $errors->has('nama_toko')) aria-invalid="true" aria-describedby="pengaturan-nama-toko-error" @endif required>
                    @if ($formAktif)
                        @error('nama_toko')<p id="pengaturan-nama-toko-error" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                    @endif
                </div>

                <div class="min-w-0">
                    <label for="pengaturan-nomor-telepon" class="mb-1.5 block text-sm font-semibold text-zinc-700">Nomor telepon <span class="font-normal text-zinc-400">(opsional)</span></label>
                    <input id="pengaturan-nomor-telepon" name="nomor_telepon" value="{{ $formAktif ? old('nomor_telepon') : $pengaturanToko->nomor_telepon }}" placeholder="Contoh: 0812 3456 7890" autocomplete="tel" inputmode="tel" class="input-admin {{ $formAktif && $errors->has('nomor_telepon') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif && $errors->has('nomor_telepon')) aria-invalid="true" aria-describedby="pengaturan-nomor-telepon-error" @endif>
                    @if ($formAktif)
                        @error('nomor_telepon')<p id="pengaturan-nomor-telepon-error" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                    @endif
                </div>

                <div class="min-w-0 sm:col-span-2">
                    <label for="pengaturan-alamat" class="mb-1.5 block text-sm font-semibold text-zinc-700">Alamat <span class="font-normal text-zinc-400">(opsional)</span></label>
                    <textarea id="pengaturan-alamat" name="alamat" placeholder="Alamat toko" rows="3" class="input-admin resize-y {{ $formAktif && $errors->has('alamat') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif && $errors->has('alamat')) aria-invalid="true" aria-describedby="pengaturan-alamat-error" @endif>{{ $formAktif ? old('alamat') : $pengaturanToko->alamat }}</textarea>
                    @if ($formAktif)
                        @error('alamat')<p id="pengaturan-alamat-error" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                    @endif
                </div>
            </section>

            <section aria-labelledby="judul-pesan-struk" class="mt-6 border-t border-zinc-100 pt-5">
                <h3 id="judul-pesan-struk" class="text-sm font-bold text-zinc-900">Pesan penutup struk</h3>
                <p id="pengaturan-teks-struk-bantuan" class="mt-1 text-xs leading-relaxed text-zinc-500">Teks singkat ini ditampilkan di bagian bawah struk. Contoh: “Terima kasih, selamat menikmati.”</p>
                <div class="mt-3">
                    <label for="pengaturan-teks-struk" class="mb-1.5 block text-sm font-semibold text-zinc-700">Teks struk <span class="font-normal text-zinc-400">(opsional)</span></label>
                    <input id="pengaturan-teks-struk" name="teks_struk" value="{{ $formAktif ? old('teks_struk') : $pengaturanToko->teks_struk }}" placeholder="Terima kasih, selamat menikmati." aria-describedby="{{ $deskripsiTeksStruk }}" class="input-admin {{ $formAktif && $errors->has('teks_struk') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif && $errors->has('teks_struk')) aria-invalid="true" @endif>
                    @if ($formAktif)
                        @error('teks_struk')<p id="pengaturan-teks-struk-error" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                    @endif
                </div>
            </section>

            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-zinc-100 pt-5 sm:flex-row sm:justify-end">
                <button class="tombol-utama min-h-11 w-full gap-2 px-5 sm:w-auto" type="submit">
                    <x-lucide-save class="h-4 w-4" aria-hidden="true" />
                    <span>Simpan pengaturan</span>
                </button>
            </div>
        </form>
    </section>
@endsection
