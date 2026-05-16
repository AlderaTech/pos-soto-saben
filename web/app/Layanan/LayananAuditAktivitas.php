<?php

namespace App\Layanan;

use App\Models\AktivitasAdmin;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Model;

class LayananAuditAktivitas
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function catat(?Pengguna $pengguna, string $aksi, string $deskripsi, ?Model $subjek = null, array $metadata = []): void
    {
        AktivitasAdmin::query()->create([
            'pengguna_id' => $pengguna?->id,
            'nama_pengguna' => $pengguna?->nama,
            'aksi' => $aksi,
            'subjek_tipe' => $subjek ? class_basename($subjek) : null,
            'subjek_id' => $subjek?->getKey(),
            'deskripsi' => $deskripsi,
            'metadata' => $metadata ?: null,
        ]);
    }
}
