<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kategori_menu_id', 'nama', 'deskripsi', 'gambar_menu', 'harga_jual', 'stok_menu', 'status_aktif'])]
class Menu extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'menu';

    protected $appends = ['gambar_url'];

    protected function casts(): array
    {
        return [
            'harga_jual' => 'decimal:2',
            'stok_menu' => 'integer',
            'status_aktif' => 'boolean',
        ];
    }

    public function getGambarUrlAttribute(): ?string
    {
        if (! $this->gambar_menu) {
            return null;
        }

        return url('storage/'.ltrim($this->gambar_menu, '/'));
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMenu::class, 'kategori_menu_id');
    }

    public function resep(): HasMany
    {
        return $this->hasMany(ResepMenu::class, 'menu_id');
    }
}
