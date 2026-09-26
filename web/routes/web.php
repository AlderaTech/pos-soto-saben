<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AutentikasiController;
use App\Http\Controllers\PesananPublikController;
use App\Http\Controllers\PembayaranDuitkuController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dasbor') : redirect()->route('masuk'));

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [AutentikasiController::class, 'tampilMasuk'])->name('masuk');
    Route::post('/masuk', [AutentikasiController::class, 'masuk'])->name('masuk.proses');
});

Route::get('/pesan', [PesananPublikController::class, 'katalog'])->name('pesan');
Route::post('/pesanan', [PesananPublikController::class, 'buat'])->middleware('throttle:6,1')->name('pesanan.buat');
Route::post('/pesanan/{token}/bayar', [PesananPublikController::class, 'bayarOnline'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:6,1')
    ->name('pesanan.bayar');
Route::get('/pesanan/{token}', [PesananPublikController::class, 'status'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->name('pesanan.status');
Route::get('/pesanan/{token}/struk', [PesananPublikController::class, 'struk'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->name('pesanan.struk');
Route::get('/duitku/kembali', [PembayaranDuitkuController::class, 'kembali'])->name('duitku.kembali');

Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::post('/keluar', [AutentikasiController::class, 'keluar'])->name('keluar');

    Route::get('/dasbor', [AdminController::class, 'dasbor'])->name('dasbor');
    Route::get('/qr-menu', [AdminController::class, 'qrMenu'])->name('qr-menu');

    Route::get('/kategori-menu', [AdminController::class, 'kategoriMenu'])->name('kategori-menu');
    Route::post('/kategori-menu', [AdminController::class, 'simpanKategoriMenu'])->name('kategori-menu.simpan');
    Route::put('/kategori-menu/{kategoriMenu}', [AdminController::class, 'perbaruiKategoriMenu'])->name('kategori-menu.perbarui');
    Route::delete('/kategori-menu/{kategoriMenu}', [AdminController::class, 'hapusKategoriMenu'])->name('kategori-menu.hapus');

    Route::get('/menu', [AdminController::class, 'menu'])->name('menu');
    Route::post('/menu', [AdminController::class, 'simpanMenu'])->name('menu.simpan');
    Route::get('/menu/bahan', [AdminController::class, 'opsiBahan'])->name('menu.bahan.opsi');
    Route::post('/menu/bahan', [AdminController::class, 'simpanBahan'])->name('menu.bahan.simpan');
    Route::put('/menu/bahan/{bahan}', [AdminController::class, 'perbaruiBahan'])->name('menu.bahan.perbarui');
    Route::delete('/menu/bahan/{bahan}', [AdminController::class, 'hapusBahan'])->name('menu.bahan.hapus');
    Route::post('/menu/resep', [AdminController::class, 'simpanResepMenu'])->name('menu.resep.simpan');
    Route::delete('/menu/resep/{resepMenu}', [AdminController::class, 'hapusResepMenu'])->name('menu.resep.hapus');
    Route::put('/menu/{menu}', [AdminController::class, 'perbaruiMenu'])->name('menu.perbarui');
    Route::delete('/menu/{menu}', [AdminController::class, 'hapusMenu'])->name('menu.hapus');

    Route::get('/pengguna', [AdminController::class, 'pengguna'])->name('pengguna');
    Route::post('/pengguna', [AdminController::class, 'simpanPengguna'])->name('pengguna.simpan');
    Route::put('/pengguna/{pengguna}', [AdminController::class, 'perbaruiPengguna'])->name('pengguna.perbarui');
    Route::get('/aktivitas', [AdminController::class, 'aktivitas'])->name('aktivitas');

    Route::get('/pos/menu', [AdminController::class, 'menuPos'])->name('pos.menu');
    Route::get('/pos', [AdminController::class, 'pos'])->name('pos');
    Route::get('/pos/pembayaran/{pembayaran}/status', [PembayaranDuitkuController::class, 'statusPos'])->name('pos.pembayaran.status');
    Route::post('/pos/pembayaran/{pembayaran}/qr', [PembayaranDuitkuController::class, 'ulangiQrisPos'])->name('pos.pembayaran.qr.ulangi');
    Route::post('/pos/pembayaran/{pembayaran}/batalkan', [AdminController::class, 'batalkanPembayaranPos'])->name('pos.pembayaran.batalkan');
    Route::post('/pos/transaksi/{transaksi}/batalkan', [AdminController::class, 'batalkanTransaksiPos'])->name('pos.transaksi.batalkan');
    Route::post('/pos', [AdminController::class, 'simpanTransaksi'])->name('pos.simpan');

    Route::get('/transaksi', [AdminController::class, 'transaksi'])->name('transaksi');
    Route::get('/transaksi/{transaksi}', [AdminController::class, 'detailTransaksi'])->name('transaksi.detail');
    Route::post('/transaksi/{transaksi}/batalkan', [AdminController::class, 'batalkanTransaksi'])->name('transaksi.batalkan');

    Route::get('/laporan/harian', [AdminController::class, 'laporanHarian'])->name('laporan.harian');
    Route::get('/laporan/bulanan', [AdminController::class, 'laporanBulanan'])->name('laporan.bulanan');
    Route::get('/laporan/export', [AdminController::class, 'exportLaporan'])->name('laporan.export');

    Route::get('/pengaturan', [AdminController::class, 'pengaturan'])->name('pengaturan');
    Route::post('/pengaturan', [AdminController::class, 'simpanPengaturan'])->name('pengaturan.simpan');
});
