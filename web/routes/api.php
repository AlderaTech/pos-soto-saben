<?php

use App\Http\Controllers\PengendaliApi;
use App\Http\Controllers\PengendaliPesananOnlineApi;
use App\Http\Controllers\PengendaliStrukApi;
use App\Http\Controllers\PengendaliPembayaranDuitku;
use Illuminate\Support\Facades\Route;

Route::post('/masuk', [PengendaliApi::class, 'masuk']);
Route::post('/duitku/callback', [PengendaliPembayaranDuitku::class, 'callback'])->name('api.duitku.callback');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/keluar', [PengendaliApi::class, 'keluar']);
    Route::get('/saya', [PengendaliApi::class, 'saya']);
    Route::get('/menu', [PengendaliApi::class, 'menu']);
    Route::get('/transaksi', [PengendaliApi::class, 'transaksi']);
    Route::post('/transaksi', [PengendaliApi::class, 'simpanTransaksi']);
    Route::post('/transaksi/qris', [PengendaliApi::class, 'simpanTransaksiQris']);
    Route::get('/transaksi/{transaksi}', [PengendaliApi::class, 'detailTransaksi']);
    Route::get('/transaksi/{transaksi}/struk', [PengendaliStrukApi::class, 'unduh']);

    Route::get('/pesanan-online', [PengendaliPesananOnlineApi::class, 'index']);
    Route::post('/pesanan-online/{pesanan}/terima', [PengendaliPesananOnlineApi::class, 'terima']);
    Route::post('/pesanan-online/{pesanan}/tolak', [PengendaliPesananOnlineApi::class, 'tolak']);
    Route::post('/pesanan-online/{pesanan}/batalkan', [PengendaliPesananOnlineApi::class, 'batalkan']);
    Route::post('/pesanan-online/{pesanan}/bayar', [PengendaliPesananOnlineApi::class, 'bayar']);
    Route::post('/pesanan-online/{pesanan}/bayar-qris', [PengendaliPesananOnlineApi::class, 'bayarQris']);
    Route::get('/pembayaran-duitku/{pembayaran}/status', [PengendaliPembayaranDuitku::class, 'statusApi']);
});
