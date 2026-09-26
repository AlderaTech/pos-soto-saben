@extends('layouts.admin', ['judul' => 'Kategori Menu'])

@section('konten')
    @php
        $formAktif = old('_form_id');
    @endphp

    <section class="panel-admin overflow-hidden border-emerald-100/80 p-0">
        <div class="border-b border-emerald-100/80 bg-gradient-to-br from-emerald-50/90 via-white to-white px-4 py-5 sm:px-6 sm:py-6">
            <div class="flex items-start gap-3 sm:gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-emerald-100 bg-white text-emerald-700 shadow-sm shadow-emerald-950/5" aria-hidden="true">
                    <x-lucide-tags class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Master data</p>
                    <h2 class="mt-1 text-lg font-bold tracking-tight text-zinc-950 sm:text-xl">Tambah kategori</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-relaxed text-zinc-600">Buat kelompok menu yang akan digunakan saat mengatur dan memilih menu di kasir.</p>
                </div>
            </div>
        </div>

        <form method="post" action="{{ route('kategori-menu.simpan') }}" class="grid gap-4 p-4 sm:p-6 md:grid-cols-12 md:items-end">
            @csrf
            <input type="hidden" name="_form_id" value="kategori-menu.simpan">

            <div class="min-w-0 md:col-span-4">
                <label for="kategori-baru-nama" class="mb-1.5 block text-sm font-semibold text-zinc-700">Nama kategori <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="kategori-baru-nama" name="nama" value="{{ $formAktif === 'kategori-menu.simpan' ? old('nama') : '' }}" placeholder="Contoh: Minuman" class="input-admin {{ $formAktif === 'kategori-menu.simpan' && $errors->has('nama') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === 'kategori-menu.simpan' && $errors->has('nama')) aria-invalid="true" aria-describedby="kategori-baru-nama-error" @endif required>
                @if ($formAktif === 'kategori-menu.simpan')
                    @error('nama')<p id="kategori-baru-nama-error" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="min-w-0 md:col-span-5">
                <label for="kategori-baru-deskripsi" class="mb-1.5 block text-sm font-semibold text-zinc-700">Deskripsi <span class="font-normal text-zinc-400">(opsional)</span></label>
                <input id="kategori-baru-deskripsi" name="deskripsi" value="{{ $formAktif === 'kategori-menu.simpan' ? old('deskripsi') : '' }}" placeholder="Keterangan singkat kategori" class="input-admin {{ $formAktif === 'kategori-menu.simpan' && $errors->has('deskripsi') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === 'kategori-menu.simpan' && $errors->has('deskripsi')) aria-invalid="true" aria-describedby="kategori-baru-deskripsi-error" @endif>
                @if ($formAktif === 'kategori-menu.simpan')
                    @error('deskripsi')<p id="kategori-baru-deskripsi-error" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="flex min-h-10 items-center md:col-span-1">
                <label for="kategori-baru-aktif" class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-lg px-1 text-sm font-medium text-zinc-700">
                    <input id="kategori-baru-aktif" type="checkbox" name="status_aktif" value="1" class="h-4 w-4 rounded border-zinc-300 accent-emerald-700 focus:ring-emerald-200" @checked($formAktif === 'kategori-menu.simpan' ? old('status_aktif') : true)>
                    Aktif
                </label>
            </div>

            <button class="tombol-utama min-h-10 gap-2 px-4 md:col-span-2" type="submit">
                <x-lucide-plus class="h-4 w-4" aria-hidden="true" />
                <span>Simpan kategori</span>
            </button>
        </form>
    </section>

    <section class="panel-admin mt-4 min-w-0 border-emerald-100/80 p-4 sm:p-6">
        <div class="mb-4 flex flex-col gap-3 sm:mb-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Daftar master data</p>
                <h2 class="mt-1 text-lg font-bold tracking-tight text-zinc-950">Kategori menu</h2>
                <p class="mt-1 text-sm text-zinc-500">Perbarui nama, deskripsi, atau status kategori.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-800" aria-label="{{ $daftarKategori->total() }} kategori terdaftar">
                <x-lucide-tags class="h-4 w-4" aria-hidden="true" />
                {{ $daftarKategori->total() }} kategori
            </span>
        </div>

        <div class="kategori-menu-table-wrap" role="region" tabindex="0" aria-label="Daftar kategori menu">
            <table class="kategori-menu-table w-full border-separate border-spacing-0 text-left text-sm">
                <caption class="sr-only">Daftar kategori menu yang dapat diperbarui atau dihapus</caption>
                <thead>
                    <tr>
                        <th scope="col" class="rounded-tl-xl border-b border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs font-bold uppercase tracking-wide text-emerald-900">Nama kategori</th>
                        <th scope="col" class="border-b border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs font-bold uppercase tracking-wide text-emerald-900">Deskripsi</th>
                        <th scope="col" class="border-b border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs font-bold uppercase tracking-wide text-emerald-900">Status</th>
                        <th scope="col" class="rounded-tr-xl border-b border-emerald-100 bg-emerald-50/70 px-4 py-3 text-right text-xs font-bold uppercase tracking-wide text-emerald-900">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($daftarKategori->count())
                        @foreach ($daftarKategori as $kategori)
                        @php
                            $formPerbaruiKategori = 'kategori-menu.perbarui.'.$kategori->id;
                            $statusKategori = $formAktif === $formPerbaruiKategori ? old('status_aktif') : $kategori->status_aktif;
                            $namaKategoriId = 'kategori-'.$kategori->id.'-nama';
                            $deskripsiKategoriId = 'kategori-'.$kategori->id.'-deskripsi';
                            $namaKategoriErrorId = 'kategori-'.$kategori->id.'-nama-error';
                            $deskripsiKategoriErrorId = 'kategori-'.$kategori->id.'-deskripsi-error';
                        @endphp
                        <tr class="kategori-menu-row align-top">
                            <td class="px-4 py-3.5">
                                <span class="kategori-menu-cell-label">Nama</span>
                                <div class="min-w-0 flex-1">
                                    <label for="{{ $namaKategoriId }}" class="sr-only">Nama kategori {{ $kategori->nama }}</label>
                                    <input id="{{ $namaKategoriId }}" form="perbarui-kategori-{{ $kategori->id }}" name="nama" value="{{ $formAktif === $formPerbaruiKategori ? old('nama') : $kategori->nama }}" placeholder="Nama kategori" class="input-admin-ringkas w-full {{ $formAktif === $formPerbaruiKategori && $errors->has('nama') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === $formPerbaruiKategori && $errors->has('nama')) aria-invalid="true" aria-describedby="{{ $namaKategoriErrorId }}" @endif required>
                                    @if ($formAktif === $formPerbaruiKategori)
                                        @error('nama')<p id="{{ $namaKategoriErrorId }}" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="kategori-menu-cell-label">Deskripsi</span>
                                <div class="min-w-0 flex-1">
                                    <label for="{{ $deskripsiKategoriId }}" class="sr-only">Deskripsi kategori {{ $kategori->nama }}</label>
                                    <input id="{{ $deskripsiKategoriId }}" form="perbarui-kategori-{{ $kategori->id }}" name="deskripsi" value="{{ $formAktif === $formPerbaruiKategori ? old('deskripsi') : $kategori->deskripsi }}" placeholder="Deskripsi kategori" class="input-admin-ringkas w-full {{ $formAktif === $formPerbaruiKategori && $errors->has('deskripsi') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === $formPerbaruiKategori && $errors->has('deskripsi')) aria-invalid="true" aria-describedby="{{ $deskripsiKategoriErrorId }}" @endif>
                                    @if ($formAktif === $formPerbaruiKategori)
                                        @error('deskripsi')<p id="{{ $deskripsiKategoriErrorId }}" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="kategori-menu-cell-label">Status</span>
                                <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                                    <span class="badge-status {{ $statusKategori ? 'badge-selesai' : 'badge-netral' }}">{{ $statusKategori ? 'Aktif' : 'Nonaktif' }}</span>
                                    <label for="kategori-{{ $kategori->id }}-aktif" class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-zinc-600">
                                        <input id="kategori-{{ $kategori->id }}-aktif" form="perbarui-kategori-{{ $kategori->id }}" type="checkbox" name="status_aktif" value="1" class="h-4 w-4 rounded border-zinc-300 accent-emerald-700 focus:ring-emerald-200" @checked($statusKategori)>
                                        Jadikan aktif
                                    </label>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="kategori-menu-cell-label">Aksi</span>
                                <div class="kategori-menu-actions flex min-w-0 flex-1 justify-end gap-2">
                                    <form id="perbarui-kategori-{{ $kategori->id }}" method="post" action="{{ route('kategori-menu.perbarui', $kategori) }}">
                                        @csrf
                                        @method('put')
                                        <input type="hidden" name="_form_id" value="{{ $formPerbaruiKategori }}">
                                        <button class="tombol-sekunder min-h-10 gap-2" type="submit" aria-label="Perbarui kategori {{ $kategori->nama }}">
                                            <x-lucide-save class="h-4 w-4" aria-hidden="true" />
                                            <span>Perbarui</span>
                                        </button>
                                    </form>
                                    <form method="post" action="{{ route('kategori-menu.hapus', $kategori) }}" data-confirm-title="Hapus kategori {{ $kategori->nama }}?" data-confirm-text="Menu yang memakai kategori ini akan menjadi tanpa kategori." data-confirm-button="Hapus kategori" data-confirm-variant="danger">
                                        @csrf
                                        @method('delete')
                                        <button class="tombol-bahaya min-h-10 gap-2 px-3" type="submit" aria-label="Hapus kategori {{ $kategori->nama }}">
                                            <x-lucide-trash-2 class="h-4 w-4" aria-hidden="true" />
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    @else
                        <tr class="kategori-menu-empty-row">
                            <td colspan="4" class="px-4 py-12 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                                    <x-lucide-tags class="h-5 w-5" />
                                </span>
                                <p class="mt-3 font-semibold text-zinc-800">Belum ada kategori menu</p>
                                <p class="mt-1 text-sm text-zinc-500">Kategori yang Anda tambahkan akan tampil di daftar ini.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $daftarKategori->links() }}</div>
    </section>

    <style>
        .kategori-menu-table-wrap {
            overflow: hidden;
            border: 1px solid #dcebdd;
            border-radius: 1rem;
            background: #fff;
        }

        .kategori-menu-row + .kategori-menu-row td {
            border-top: 1px solid #edf3ed;
        }

        .kategori-menu-cell-label {
            display: none;
        }

        @media (max-width: 1199px) {
            .kategori-menu-table thead {
                display: none;
            }

            .kategori-menu-table,
            .kategori-menu-table tbody {
                display: block;
                width: 100%;
            }

            .kategori-menu-table tbody {
                padding: 0.5rem;
            }

            .kategori-menu-row {
                display: block;
                overflow: hidden;
                margin-bottom: 0.75rem;
                border: 1px solid #e2ede3;
                border-radius: 0.9rem;
                background: #fff;
                box-shadow: 0 4px 14px rgba(32, 64, 43, 0.05);
            }

            .kategori-menu-empty-row {
                display: block;
            }

            .kategori-menu-empty-row td {
                display: block;
            }

            .kategori-menu-row:last-child {
                margin-bottom: 0;
            }

            .kategori-menu-row + .kategori-menu-row td {
                border-top: 0;
            }

            .kategori-menu-row td {
                display: flex;
                align-items: flex-start;
                gap: 0.75rem;
                padding: 0.75rem;
                border-top: 1px solid #f0f4f0;
            }

            .kategori-menu-row td:first-child {
                border-top: 0;
            }

            .kategori-menu-cell-label {
                display: block;
                flex: 0 0 4.5rem;
                padding-top: 0.55rem;
                color: #66756a;
                font-size: 0.68rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
            }

            .kategori-menu-actions {
                justify-content: stretch;
            }

            .kategori-menu-actions form {
                flex: 1 1 0;
                min-width: 0;
            }

            .kategori-menu-actions button {
                width: 100%;
                padding-inline: 0.55rem;
            }
        }

        @media (max-width: 380px) {
            .kategori-menu-actions {
                flex-direction: column;
            }
        }
    </style>
@endsection
