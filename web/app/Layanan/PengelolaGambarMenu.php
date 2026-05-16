<?php

namespace App\Layanan;

use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PengelolaGambarMenu
{
    private const DIREKTORI_PUBLIC = 'menu';

    public function simpanDariUpload(UploadedFile $gambar, string $namaMenu, ?string $pathLama = null): string
    {
        $path = $this->simpanFile($gambar, $namaMenu);
        $this->hapusJikaAda($pathLama, $path);

        return $path;
    }

    public function salinDariPrivate(string $pathPrivate, string $namaMenu, ?string $pathLama = null): ?string
    {
        $diskPrivate = Storage::disk('local');

        if (! $diskPrivate->exists($pathPrivate)) {
            return null;
        }

        $path = $this->simpanFile(new File($diskPrivate->path($pathPrivate)), $namaMenu);
        $this->hapusJikaAda($pathLama, $path);

        return $path;
    }

    public function hapus(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    private function simpanFile(File|UploadedFile $file, string $namaMenu): string
    {
        $ekstensi = Str::lower($file instanceof UploadedFile
            ? ($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg')
            : ($file->extension() ?: 'jpg'));
        $namaFile = Str::slug($namaMenu).'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$ekstensi;
        $path = Storage::disk('public')->putFileAs(self::DIREKTORI_PUBLIC, $file, $namaFile);

        if (! is_string($path)) {
            throw new RuntimeException('Gambar menu gagal disimpan.');
        }

        return $path;
    }

    private function hapusJikaAda(?string $pathLama, string $pathBaru): void
    {
        if ($pathLama && $pathLama !== $pathBaru) {
            Storage::disk('public')->delete($pathLama);
        }
    }
}
