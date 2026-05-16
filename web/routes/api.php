<?php

use App\Http\Controllers\PengendaliApi;
use Illuminate\Support\Facades\Route;

Route::post('/masuk', [PengendaliApi::class, 'masuk']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/keluar', [PengendaliApi::class, 'keluar']);
    Route::get('/saya', [PengendaliApi::class, 'saya']);
    Route::get('/menu', [PengendaliApi::class, 'menu']);
    Route::get('/transaksi', [PengendaliApi::class, 'transaksi']);
    Route::post('/transaksi', [PengendaliApi::class, 'simpanTransaksi']);
    Route::get('/transaksi/{transaksi}', [PengendaliApi::class, 'detailTransaksi']);
});
