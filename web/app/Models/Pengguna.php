<?php

namespace App\Models;

use Database\Factories\PenggunaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['nama', 'email', 'kata_sandi', 'peran', 'status_aktif'])]
#[Hidden(['kata_sandi', 'token_ingat'])]
class Pengguna extends Authenticatable
{
    /** @use HasFactory<PenggunaFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'pengguna';

    protected $authPasswordName = 'kata_sandi';

    protected $rememberTokenName = 'token_ingat';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'kata_sandi' => 'hashed',
            'status_aktif' => 'boolean',
        ];
    }

    public function adalahAdmin(): bool
    {
        return in_array($this->peran, ['pemilik', 'admin'], true);
    }

    public function adalahKasir(): bool
    {
        return $this->peran === 'kasir';
    }
}
