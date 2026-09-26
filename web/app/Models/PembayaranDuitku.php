<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'merchant_order_id',
    'reference',
    'transaksi_id',
    'pesanan_online_id',
    'kasir_id',
    'idempotency_key',
    'jenis',
    'metode',
    'request_hash',
    'payment_code',
    'status',
    'amount',
    'qr_string',
    'payment_url',
    'publisher_order_id',
    'expires_at',
    'paid_at',
    'status_checked_at',
])]
class PembayaranDuitku extends Model
{
    protected $table = 'pembayaran_duitku';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'status_checked_at' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function pesananOnline(): BelongsTo
    {
        return $this->belongsTo(PesananOnline::class, 'pesanan_online_id');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }
}
