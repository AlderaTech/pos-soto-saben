<?php

use App\Http\Controllers\ApiController;
use App\Http\Controllers\PesananOnlineApiController;
use App\Http\Controllers\StrukApiController;
use App\Http\Controllers\PembayaranDuitkuController;
use Illuminate\Support\Facades\Route;

Route::post('/masuk', [ApiController::class, 'masuk']);
Route::post('/duitku/callback', [PembayaranDuitkuController::class, 'callback'])->name('api.duitku.callback');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/keluar', [ApiController::class, 'keluar']);
    Route::get('/saya', [ApiController::class, 'saya']);
    Route::get('/menu', [ApiController::class, 'menu']);
    Route::get('/transaksi', [ApiController::class, 'transaksi']);
    Route::post('/transaksi', [ApiController::class, 'simpanTransaksi']);
    Route::post('/transaksi/qris', [ApiController::class, 'simpanTransaksiQris']);
    Route::post('/transaksi/pop', [ApiController::class, 'simpanTransaksiPop']);
    Route::get('/transaksi/{transaksi}', [ApiController::class, 'detailTransaksi']);
    Route::get('/transaksi/{transaksi}/struk', [StrukApiController::class, 'unduh']);

    Route::get('/pesanan-online', [PesananOnlineApiController::class, 'index']);
    Route::post('/pesanan-online/{pesanan}/terima', [PesananOnlineApiController::class, 'terima']);
    Route::post('/pesanan-online/{pesanan}/tolak', [PesananOnlineApiController::class, 'tolak']);
    Route::post('/pesanan-online/{pesanan}/batalkan', [PesananOnlineApiController::class, 'batalkan']);
    Route::post('/pesanan-online/{pesanan}/bayar', [PesananOnlineApiController::class, 'bayar']);
    Route::post('/pesanan-online/{pesanan}/bayar-qris', [PesananOnlineApiController::class, 'bayarQris']);
    Route::post('/pesanan-online/{pesanan}/bayar-pop', [PesananOnlineApiController::class, 'bayarPop']);
    Route::get('/pembayaran-duitku/{pembayaran}/status', [PembayaranDuitkuController::class, 'statusApi']);
});
