<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kasir_id', 'pembayaran_duitku_id', 'idempotency_key', 'request_hash'])]
class PembayaranDuitkuIdempotensi extends Model
{
    protected $table = 'pembayaran_duitku_idempotensi';

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(PembayaranDuitku::class, 'pembayaran_duitku_id');
    }
}
