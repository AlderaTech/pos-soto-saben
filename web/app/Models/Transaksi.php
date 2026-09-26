<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['kode_transaksi', 'pengguna_id', 'nama_kasir', 'tanggal_transaksi', 'subtotal', 'diskon', 'total_bayar', 'uang_diterima', 'uang_kembali', 'metode_pembayaran', 'status', 'idempotency_key', 'request_hash', 'dibatalkan_oleh', 'dibatalkan_pada', 'alasan_pembatalan', 'catatan'])]
class Transaksi extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'transaksi';

    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'datetime',
            'dibatalkan_pada' => 'datetime',
            'subtotal' => 'decimal:2',
            'diskon' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'uang_diterima' => 'decimal:2',
            'uang_kembali' => 'decimal:2',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibatalkan_oleh');
    }

    public function rincian(): HasMany
    {
        return $this->hasMany(RincianTransaksi::class, 'transaksi_id');
    }

    public function pemakaianBahan(): HasMany
    {
        return $this->hasMany(PemakaianBahan::class, 'transaksi_id');
    }

    public function pesananOnline(): HasOne
    {
        return $this->hasOne(PesananOnline::class, 'transaksi_id');
    }

    public function pembayaranDuitku(): HasOne
    {
        return $this->hasOne(PembayaranDuitku::class, 'transaksi_id');
    }
}
