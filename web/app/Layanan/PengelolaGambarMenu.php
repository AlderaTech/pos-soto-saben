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
        $gambarWebp = $this->buatWebpRingkas($file);

        if ($gambarWebp !== null) {
            $namaFile = Str::slug($namaMenu).'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.webp';
            $path = self::DIREKTORI_PUBLIC.'/'.$namaFile;

            if (Storage::disk('public')->put($path, $gambarWebp)) {
                return $path;
            }

            throw new RuntimeException('Gambar menu gagal disimpan.');
        }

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

    private function buatWebpRingkas(File|UploadedFile $file): ?string
    {
        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return null;
        }

        $kontenSumber = file_get_contents($file->getPathname());
        if (! is_string($kontenSumber) || $kontenSumber === '') {
            return null;
        }

        $dimensi = @getimagesizefromstring($kontenSumber);
        if (! is_array($dimensi) || ($dimensi[0] * $dimensi[1]) > 16_000_000) {
            return null;
        }

        $gambar = @imagecreatefromstring($kontenSumber);
        if ($gambar === false) {
            return null;
        }

        $lebarSumber = imagesx($gambar);
        $tinggiSumber = imagesy($gambar);
        $skala = min(1, 1440 / max($lebarSumber, $tinggiSumber));
        $lebar = max(1, (int) round($lebarSumber * $skala));
        $tinggi = max(1, (int) round($tinggiSumber * $skala));
        $gambarHasil = $gambar;

        if ($lebar !== $lebarSumber || $tinggi !== $tinggiSumber) {
            $gambarHasil = imagecreatetruecolor($lebar, $tinggi);
            imagealphablending($gambarHasil, false);
            imagesavealpha($gambarHasil, true);
            imagecopyresampled($gambarHasil, $gambar, 0, 0, 0, 0, $lebar, $tinggi, $lebarSumber, $tinggiSumber);
        } elseif (imageistruecolor($gambarHasil)) {
            imagealphablending($gambarHasil, false);
            imagesavealpha($gambarHasil, true);
        }

        ob_start();
        $tersimpan = imagewebp($gambarHasil, null, 82);
        $hasil = ob_get_clean();

        if ($gambarHasil !== $gambar) {
            imagedestroy($gambarHasil);
        }
        imagedestroy($gambar);

        return $tersimpan && is_string($hasil) && $hasil !== '' ? $hasil : null;
    }

    private function hapusJikaAda(?string $pathLama, string $pathBaru): void
    {
        if ($pathLama && $pathLama !== $pathBaru) {
            Storage::disk('public')->delete($pathLama);
        }
    }
}
