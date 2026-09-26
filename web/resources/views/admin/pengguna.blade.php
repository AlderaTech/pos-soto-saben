@extends('layouts.admin', ['judul' => 'Pengguna'])

@section('konten')
    @php
        $formAktif = old('_form_id');
    @endphp

    <section class="panel-admin overflow-hidden border-emerald-100/80 p-0" aria-labelledby="tambah-pengguna-title">
        <div class="border-b border-emerald-100/80 bg-gradient-to-br from-emerald-50/90 via-white to-white px-4 py-5 sm:px-6 sm:py-6">
            <div class="flex items-start gap-3 sm:gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-emerald-100 bg-white text-emerald-700 shadow-sm shadow-emerald-950/5" aria-hidden="true">
                    <x-lucide-user-round-plus class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Administrasi</p>
                    <h2 id="tambah-pengguna-title" class="mt-1 text-lg font-bold tracking-tight text-zinc-950 sm:text-xl">Tambah pengguna</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-relaxed text-zinc-600">Buat akun dan atur akses kasir, admin, atau pemilik toko.</p>
                </div>
            </div>
        </div>

        <form method="post" action="{{ route('pengguna.simpan') }}" class="grid gap-4 p-4 sm:p-6 sm:grid-cols-2 xl:grid-cols-6 xl:items-end">
            @csrf
            <input type="hidden" name="_form_id" value="pengguna.simpan">

            <div class="min-w-0 xl:col-span-2">
                <label for="pengguna-baru-nama" class="mb-1.5 block text-sm font-semibold text-zinc-700">Nama pengguna <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="pengguna-baru-nama" name="nama" value="{{ $formAktif === 'pengguna.simpan' ? old('nama') : '' }}" placeholder="Nama lengkap" autocomplete="name" class="input-admin {{ $formAktif === 'pengguna.simpan' && $errors->has('nama') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === 'pengguna.simpan' && $errors->has('nama')) aria-invalid="true" aria-describedby="pengguna-baru-nama-error" @endif required>
                @if ($formAktif === 'pengguna.simpan')
                    @error('nama')<p id="pengguna-baru-nama-error" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="min-w-0 xl:col-span-2">
                <label for="pengguna-baru-email" class="mb-1.5 block text-sm font-semibold text-zinc-700">Email <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="pengguna-baru-email" name="email" type="email" value="{{ $formAktif === 'pengguna.simpan' ? old('email') : '' }}" placeholder="nama@contoh.com" autocomplete="email" class="input-admin {{ $formAktif === 'pengguna.simpan' && $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === 'pengguna.simpan' && $errors->has('email')) aria-invalid="true" aria-describedby="pengguna-baru-email-error" @endif required>
                @if ($formAktif === 'pengguna.simpan')
                    @error('email')<p id="pengguna-baru-email-error" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="min-w-0 xl:col-span-2">
                <label for="pengguna-baru-password" class="mb-1.5 block text-sm font-semibold text-zinc-700">Kata sandi <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="pengguna-baru-password" name="password" type="password" placeholder="Minimal 6 karakter" autocomplete="new-password" class="input-admin {{ $formAktif === 'pengguna.simpan' && $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === 'pengguna.simpan' && $errors->has('password')) aria-invalid="true" aria-describedby="pengguna-baru-password-error" @endif required>
                @if ($formAktif === 'pengguna.simpan')
                    @error('password')<p id="pengguna-baru-password-error" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="min-w-0 sm:col-span-1 xl:col-span-2">
                <label for="pengguna-baru-peran" class="mb-1.5 block text-sm font-semibold text-zinc-700">Peran</label>
                <select id="pengguna-baru-peran" name="peran" class="input-admin {{ $formAktif === 'pengguna.simpan' && $errors->has('peran') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === 'pengguna.simpan' && $errors->has('peran')) aria-invalid="true" aria-describedby="pengguna-baru-peran-error" @endif>
                    <option value="kasir" @selected(($formAktif === 'pengguna.simpan' ? old('peran', 'kasir') : 'kasir') === 'kasir')>Kasir</option>
                    <option value="admin" @selected(($formAktif === 'pengguna.simpan' ? old('peran', 'kasir') : 'kasir') === 'admin')>Admin</option>
                    <option value="pemilik" @selected(($formAktif === 'pengguna.simpan' ? old('peran', 'kasir') : 'kasir') === 'pemilik')>Pemilik</option>
                </select>
                @if ($formAktif === 'pengguna.simpan')
                    @error('peran')<p id="pengguna-baru-peran-error" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="flex min-h-10 items-center sm:col-span-1 xl:col-span-2">
                <label for="pengguna-baru-aktif" class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-lg px-1 text-sm font-medium text-zinc-700">
                    <input id="pengguna-baru-aktif" type="checkbox" name="status_aktif" value="1" class="h-4 w-4 rounded border-zinc-300 accent-emerald-700 focus:ring-emerald-200" @checked($formAktif === 'pengguna.simpan' ? old('status_aktif') : true)>
                    Akun aktif
                </label>
            </div>

            <button class="tombol-utama min-h-10 gap-2 sm:col-span-2 xl:col-span-2" type="submit">
                <x-lucide-user-round-plus class="h-4 w-4" aria-hidden="true" />
                <span>Simpan pengguna</span>
            </button>
        </form>
    </section>

    <section class="panel-admin mt-4 min-w-0 border-emerald-100/80 p-4 sm:p-6" aria-labelledby="daftar-pengguna-title">
        <div class="mb-4 flex flex-col gap-3 sm:mb-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Akses dan akun</p>
                <h2 id="daftar-pengguna-title" class="mt-1 text-lg font-bold tracking-tight text-zinc-950">Daftar pengguna</h2>
                <p class="mt-1 text-sm text-zinc-500">Perbarui identitas, peran, status aktif, atau kata sandi.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-800" aria-label="{{ $daftarPengguna->total() }} pengguna terdaftar">
                <x-lucide-users-round class="h-4 w-4" aria-hidden="true" />
                {{ $daftarPengguna->total() }} pengguna
            </span>
        </div>

        <div class="pengguna-table-wrap" role="region" tabindex="0" aria-label="Daftar pengguna">
            <table class="pengguna-table w-full table-fixed border-separate border-spacing-0 text-left text-sm">
                <caption class="sr-only">Daftar pengguna yang dapat diperbarui</caption>
                <thead>
                    <tr>
                        <th scope="col" class="w-[17%] rounded-tl-xl border-b border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs font-bold uppercase tracking-wide text-emerald-900">Nama</th>
                        <th scope="col" class="w-[19%] border-b border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs font-bold uppercase tracking-wide text-emerald-900">Email</th>
                        <th scope="col" class="w-[15%] border-b border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs font-bold uppercase tracking-wide text-emerald-900">Peran</th>
                        <th scope="col" class="w-[17%] border-b border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs font-bold uppercase tracking-wide text-emerald-900">Status</th>
                        <th scope="col" class="w-[18%] border-b border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs font-bold uppercase tracking-wide text-emerald-900">Kata sandi baru</th>
                        <th scope="col" class="w-[14%] rounded-tr-xl border-b border-emerald-100 bg-emerald-50/70 px-4 py-3 text-right text-xs font-bold uppercase tracking-wide text-emerald-900">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($daftarPengguna->count())
                    @foreach ($daftarPengguna as $pengguna)
                        @php
                            $formPerbaruiPengguna = 'pengguna.perbarui.'.$pengguna->id;
                            $statusPengguna = $formAktif === $formPerbaruiPengguna ? old('status_aktif') : $pengguna->status_aktif;
                            $namaPenggunaId = 'pengguna-'.$pengguna->id.'-nama';
                            $emailPenggunaId = 'pengguna-'.$pengguna->id.'-email';
                            $peranPenggunaId = 'pengguna-'.$pengguna->id.'-peran';
                            $statusPenggunaId = 'pengguna-'.$pengguna->id.'-aktif';
                            $passwordPenggunaId = 'pengguna-'.$pengguna->id.'-password';
                            $namaPenggunaErrorId = 'pengguna-'.$pengguna->id.'-nama-error';
                            $emailPenggunaErrorId = 'pengguna-'.$pengguna->id.'-email-error';
                            $peranPenggunaErrorId = 'pengguna-'.$pengguna->id.'-peran-error';
                            $passwordPenggunaErrorId = 'pengguna-'.$pengguna->id.'-password-error';
                        @endphp
                        <tr class="pengguna-row align-top">
                            <td class="px-4 py-3.5">
                                <span class="pengguna-cell-label">Nama</span>
                                <div class="min-w-0 flex-1">
                                    <label for="{{ $namaPenggunaId }}" class="sr-only">Nama pengguna: {{ $pengguna->nama }}</label>
                                    <input id="{{ $namaPenggunaId }}" form="perbarui-pengguna-{{ $pengguna->id }}" name="nama" value="{{ $formAktif === $formPerbaruiPengguna ? old('nama') : $pengguna->nama }}" placeholder="Nama pengguna" autocomplete="name" class="input-admin-ringkas w-full {{ $formAktif === $formPerbaruiPengguna && $errors->has('nama') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === $formPerbaruiPengguna && $errors->has('nama')) aria-invalid="true" aria-describedby="{{ $namaPenggunaErrorId }}" @endif required>
                                    @if ($formAktif === $formPerbaruiPengguna)
                                        @error('nama')<p id="{{ $namaPenggunaErrorId }}" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="pengguna-cell-label">Email</span>
                                <div class="min-w-0 flex-1">
                                    <label for="{{ $emailPenggunaId }}" class="sr-only">Email pengguna: {{ $pengguna->nama }}</label>
                                    <input id="{{ $emailPenggunaId }}" form="perbarui-pengguna-{{ $pengguna->id }}" name="email" type="email" value="{{ $formAktif === $formPerbaruiPengguna ? old('email') : $pengguna->email }}" placeholder="Email pengguna" autocomplete="email" class="input-admin-ringkas w-full {{ $formAktif === $formPerbaruiPengguna && $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === $formPerbaruiPengguna && $errors->has('email')) aria-invalid="true" aria-describedby="{{ $emailPenggunaErrorId }}" @endif required>
                                    @if ($formAktif === $formPerbaruiPengguna)
                                        @error('email')<p id="{{ $emailPenggunaErrorId }}" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="pengguna-cell-label">Peran</span>
                                <div class="min-w-0 flex-1">
                                    <label for="{{ $peranPenggunaId }}" class="sr-only">Peran pengguna: {{ $pengguna->nama }}</label>
                                    <select id="{{ $peranPenggunaId }}" form="perbarui-pengguna-{{ $pengguna->id }}" name="peran" class="input-admin-ringkas w-full {{ $formAktif === $formPerbaruiPengguna && $errors->has('peran') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === $formPerbaruiPengguna && $errors->has('peran')) aria-invalid="true" aria-describedby="{{ $peranPenggunaErrorId }}" @endif>
                                        @foreach (['pemilik', 'admin', 'kasir'] as $peran)
                                            <option value="{{ $peran }}" @selected(($formAktif === $formPerbaruiPengguna ? old('peran') : $pengguna->peran) === $peran)>{{ ucfirst($peran) }}</option>
                                        @endforeach
                                    </select>
                                    @if ($formAktif === $formPerbaruiPengguna)
                                        @error('peran')<p id="{{ $peranPenggunaErrorId }}" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="pengguna-cell-label">Status</span>
                                <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                                    <span class="badge-status {{ $statusPengguna ? 'badge-selesai' : 'badge-netral' }}">{{ $statusPengguna ? 'Aktif' : 'Nonaktif' }}</span>
                                    <label for="{{ $statusPenggunaId }}" class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-zinc-600">
                                        <input id="{{ $statusPenggunaId }}" form="perbarui-pengguna-{{ $pengguna->id }}" type="checkbox" name="status_aktif" value="1" class="h-4 w-4 rounded border-zinc-300 accent-emerald-700 focus:ring-emerald-200" @checked($statusPengguna)>
                                        Akun aktif
                                    </label>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="pengguna-cell-label">Kata sandi baru</span>
                                <div class="min-w-0 flex-1">
                                    <label for="{{ $passwordPenggunaId }}" class="sr-only">Kata sandi baru untuk {{ $pengguna->nama }}</label>
                                    <input id="{{ $passwordPenggunaId }}" form="perbarui-pengguna-{{ $pengguna->id }}" name="password" type="password" placeholder="Kosongkan agar tetap" autocomplete="new-password" class="input-admin-ringkas w-full {{ $formAktif === $formPerbaruiPengguna && $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '' }}" @if ($formAktif === $formPerbaruiPengguna && $errors->has('password')) aria-invalid="true" aria-describedby="{{ $passwordPenggunaErrorId }}" @endif>
                                    @if ($formAktif === $formPerbaruiPengguna)
                                        @error('password')<p id="{{ $passwordPenggunaErrorId }}" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="pengguna-cell-label">Aksi</span>
                                <div class="pengguna-actions flex min-w-0 flex-1 justify-end">
                                    <form id="perbarui-pengguna-{{ $pengguna->id }}" method="post" action="{{ route('pengguna.perbarui', $pengguna) }}">
                                        @csrf
                                        @method('put')
                                        <input type="hidden" name="_form_id" value="{{ $formPerbaruiPengguna }}">
                                        <button class="tombol-sekunder min-h-10 gap-2" type="submit" aria-label="Perbarui pengguna {{ $pengguna->nama }}">
                                            <x-lucide-save class="h-4 w-4" aria-hidden="true" />
                                            <span>Perbarui</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    @else
                        <tr class="pengguna-empty-row">
                            <td colspan="6" class="px-4 py-12 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                                    <x-lucide-users-round class="h-5 w-5" />
                                </span>
                                <p class="mt-3 font-semibold text-zinc-800">Belum ada pengguna</p>
                                <p class="mt-1 text-sm text-zinc-500">Akun yang ditambahkan akan tampil di daftar ini.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $daftarPengguna->links() }}</div>
    </section>

    <style>
        .pengguna-table-wrap {
            overflow: hidden;
            border: 1px solid #dcebdd;
            border-radius: 1rem;
            background: #fff;
        }

        .pengguna-row + .pengguna-row td {
            border-top: 1px solid #edf3ed;
        }

        .pengguna-cell-label {
            display: none;
        }

        @media (max-width: 1279px) {
            .pengguna-table thead {
                display: none;
            }

            .pengguna-table,
            .pengguna-table tbody {
                display: block;
                width: 100%;
            }

            .pengguna-table tbody {
                padding: 0.5rem;
            }

            .pengguna-row {
                display: block;
                overflow: hidden;
                margin-bottom: 0.75rem;
                border: 1px solid #e2ede3;
                border-radius: 0.9rem;
                background: #fff;
                box-shadow: 0 4px 14px rgba(32, 64, 43, 0.05);
            }

            .pengguna-empty-row {
                display: block;
            }

            .pengguna-empty-row td {
                display: block;
            }

            .pengguna-row:last-child {
                margin-bottom: 0;
            }

            .pengguna-row + .pengguna-row td {
                border-top: 0;
            }

            .pengguna-row td {
                display: flex;
                align-items: flex-start;
                gap: 0.75rem;
                padding: 0.75rem;
                border-top: 1px solid #f0f4f0;
            }

            .pengguna-row td:first-child {
                border-top: 0;
            }

            .pengguna-cell-label {
                display: block;
                flex: 0 0 6.5rem;
                padding-top: 0.55rem;
                color: #66756a;
                font-size: 0.68rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
            }

            .pengguna-actions {
                justify-content: stretch;
            }

            .pengguna-actions form,
            .pengguna-actions button {
                width: 100%;
            }
        }

        @media (max-width: 380px) {
            .pengguna-row td {
                gap: 0.45rem;
                padding-inline: 0.55rem;
            }

            .pengguna-cell-label {
                flex-basis: 5.8rem;
            }
        }
    </style>
@endsection
