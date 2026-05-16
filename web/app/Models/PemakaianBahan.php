<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['transaksi_id', 'rincian_transaksi_id', 'bahan_id', 'nama_bahan', 'jumlah_bahan', 'satuan'])]
class PemakaianBahan extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'pemakaian_bahan';

    protected function casts(): array
    {
        return ['jumlah_bahan' => 'decimal:3'];
    }
}
