<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    app(\App\Services\PembayaranDuitkuService::class)->rekonsiliasiKedaluwarsa();
})->name('duitku-rekonsiliasi-pembayaran-kedaluwarsa')->everyFiveMinutes();

Schedule::call(function (): void {
    app(\App\Services\PesananOnlineService::class)->kedaluwarsakan();
})->name('pesanan-online-kedaluwarsa')->everyMinute();
