<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['menu_id', 'pengguna_id', 'tipe_pergerakan', 'jumlah', 'stok_sebelum', 'stok_sesudah', 'keterangan'])]
class RiwayatStokMenu extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'riwayat_stok_menu';
}
