<?php

use App\Http\Controllers\PengendaliAdmin;
use App\Http\Controllers\PengendaliAutentikasi;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dasbor') : redirect()->route('masuk'));

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [PengendaliAutentikasi::class, 'tampilMasuk'])->name('masuk');
    Route::post('/masuk', [PengendaliAutentikasi::class, 'masuk'])->name('masuk.proses');
});

Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::post('/keluar', [PengendaliAutentikasi::class, 'keluar'])->name('keluar');

    Route::get('/dasbor', [PengendaliAdmin::class, 'dasbor'])->name('dasbor');

    Route::get('/kategori-menu', [PengendaliAdmin::class, 'kategoriMenu'])->name('kategori-menu');
    Route::post('/kategori-menu', [PengendaliAdmin::class, 'simpanKategoriMenu'])->name('kategori-menu.simpan');
    Route::put('/kategori-menu/{kategoriMenu}', [PengendaliAdmin::class, 'perbaruiKategoriMenu'])->name('kategori-menu.perbarui');
    Route::delete('/kategori-menu/{kategoriMenu}', [PengendaliAdmin::class, 'hapusKategoriMenu'])->name('kategori-menu.hapus');

    Route::get('/menu', [PengendaliAdmin::class, 'menu'])->name('menu');
    Route::post('/menu', [PengendaliAdmin::class, 'simpanMenu'])->name('menu.simpan');
    Route::post('/menu/bahan', [PengendaliAdmin::class, 'simpanBahan'])->name('menu.bahan.simpan');
    Route::put('/menu/bahan/{bahan}', [PengendaliAdmin::class, 'perbaruiBahan'])->name('menu.bahan.perbarui');
    Route::delete('/menu/bahan/{bahan}', [PengendaliAdmin::class, 'hapusBahan'])->name('menu.bahan.hapus');
    Route::post('/menu/resep', [PengendaliAdmin::class, 'simpanResepMenu'])->name('menu.resep.simpan');
    Route::delete('/menu/resep/{resepMenu}', [PengendaliAdmin::class, 'hapusResepMenu'])->name('menu.resep.hapus');
    Route::put('/menu/{menu}', [PengendaliAdmin::class, 'perbaruiMenu'])->name('menu.perbarui');
    Route::delete('/menu/{menu}', [PengendaliAdmin::class, 'hapusMenu'])->name('menu.hapus');

    Route::get('/pengguna', [PengendaliAdmin::class, 'pengguna'])->name('pengguna');
    Route::post('/pengguna', [PengendaliAdmin::class, 'simpanPengguna'])->name('pengguna.simpan');
    Route::put('/pengguna/{pengguna}', [PengendaliAdmin::class, 'perbaruiPengguna'])->name('pengguna.perbarui');
    Route::get('/aktivitas', [PengendaliAdmin::class, 'aktivitas'])->name('aktivitas');

    Route::get('/pos', [PengendaliAdmin::class, 'pos'])->name('pos');
    Route::post('/pos', [PengendaliAdmin::class, 'simpanTransaksi'])->name('pos.simpan');

    Route::get('/transaksi', [PengendaliAdmin::class, 'transaksi'])->name('transaksi');
    Route::get('/transaksi/{transaksi}', [PengendaliAdmin::class, 'detailTransaksi'])->name('transaksi.detail');
    Route::post('/transaksi/{transaksi}/batalkan', [PengendaliAdmin::class, 'batalkanTransaksi'])->name('transaksi.batalkan');

    Route::get('/laporan/harian', [PengendaliAdmin::class, 'laporanHarian'])->name('laporan.harian');
    Route::get('/laporan/bulanan', [PengendaliAdmin::class, 'laporanBulanan'])->name('laporan.bulanan');
    Route::get('/laporan/export', [PengendaliAdmin::class, 'exportLaporan'])->name('laporan.export');

    Route::get('/pengaturan', [PengendaliAdmin::class, 'pengaturan'])->name('pengaturan');
    Route::post('/pengaturan', [PengendaliAdmin::class, 'simpanPengaturan'])->name('pengaturan.simpan');
});
