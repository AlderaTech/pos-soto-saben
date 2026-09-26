<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kode',
    'token_hash',
    'nama',
    'nomor_telepon',
    'email',
    'jadwal_ambil',
    'catatan',
    'status',
    'subtotal',
    'total_bayar',
    'diterima_oleh',
    'diterima_pada',
    'kedaluwarsa_pada',
    'alasan_penolakan',
    'transaksi_id',
])]
class PesananOnline extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'pesanan_online';

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'jadwal_ambil' => 'datetime',
            'diterima_pada' => 'datetime',
            'kedaluwarsa_pada' => 'datetime',
            'subtotal' => 'decimal:2',
            'total_bayar' => 'decimal:2',
        ];
    }

    public function rincian(): HasMany
    {
        return $this->hasMany(RincianPesananOnline::class, 'pesanan_online_id');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diterima_oleh');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function pembayaranDuitku(): HasMany
    {
        return $this->hasMany(PembayaranDuitku::class, 'pesanan_online_id');
    }
}
