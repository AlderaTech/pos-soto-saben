<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'deskripsi', 'status_aktif'])]
class KategoriMenu extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'kategori_menu';

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function menu(): HasMany
    {
        return $this->hasMany(Menu::class, 'kategori_menu_id');
    }
}
