<?php

namespace Database\Seeders;

use App\Layanan\PengelolaGambarMenu;
use App\Models\KategoriMenu;
use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    private const DIREKTORI_GAMBAR_MENU = 'generated/menu-images/source/';

    public function run(): void
    {
        $kategori = KategoriMenu::query()->pluck('id', 'nama');
        $pengelolaGambarMenu = app(PengelolaGambarMenu::class);
        $daftarMenu = [
            ['kategori' => 'Soto', 'nama' => 'Soto Ayam Reguler', 'deskripsi' => 'Soto ayam porsi reguler dengan bihun, sayur, dan taburan bawang goreng.', 'harga_jual' => 15000, 'stok_menu' => 60, 'status_aktif' => true, 'gambar' => 'soto-ayam-reguler.png'],
            ['kategori' => 'Soto', 'nama' => 'Soto Ayam Jumbo', 'deskripsi' => 'Porsi besar untuk pelanggan yang ingin tambahan ayam dan kuah.', 'harga_jual' => 21000, 'stok_menu' => 35, 'status_aktif' => true, 'gambar' => 'soto-ayam-reguler.png'],
            ['kategori' => 'Soto', 'nama' => 'Soto Daging', 'deskripsi' => 'Soto kuah bening dengan daging sapi iris.', 'harga_jual' => 23000, 'stok_menu' => 40, 'status_aktif' => true, 'gambar' => 'soto-daging.png'],
            ['kategori' => 'Soto', 'nama' => 'Soto Campur', 'deskripsi' => 'Kombinasi ayam suwir, daging iris, bihun, dan sayuran.', 'harga_jual' => 25000, 'stok_menu' => 30, 'status_aktif' => true, 'gambar' => 'soto-daging.png'],
            ['kategori' => 'Nasi & Paket', 'nama' => 'Nasi Putih', 'deskripsi' => 'Nasi putih hangat sebagai pelengkap soto.', 'harga_jual' => 5000, 'stok_menu' => 120, 'status_aktif' => true, 'gambar' => 'nasi-putih.png'],
            ['kategori' => 'Nasi & Paket', 'nama' => 'Paket Soto Ayam Nasi', 'deskripsi' => 'Soto ayam reguler lengkap dengan nasi putih.', 'harga_jual' => 19000, 'stok_menu' => 50, 'status_aktif' => true, 'gambar' => 'paket-soto-ayam-nasi.png'],
            ['kategori' => 'Nasi & Paket', 'nama' => 'Paket Soto Daging Nasi', 'deskripsi' => 'Soto daging lengkap dengan nasi putih.', 'harga_jual' => 27000, 'stok_menu' => 35, 'status_aktif' => true, 'gambar' => 'paket-soto-ayam-nasi.png'],
            ['kategori' => 'Sate & Lauk', 'nama' => 'Sate Telur Puyuh', 'deskripsi' => 'Sate telur puyuh manis gurih untuk pendamping soto.', 'harga_jual' => 4000, 'stok_menu' => 100, 'status_aktif' => true, 'gambar' => 'sate-telur-puyuh.png'],
            ['kategori' => 'Sate & Lauk', 'nama' => 'Sate Usus', 'deskripsi' => 'Sate usus bumbu kecap khas angkringan.', 'harga_jual' => 3500, 'stok_menu' => 90, 'status_aktif' => true, 'gambar' => 'sate-usus.png'],
            ['kategori' => 'Sate & Lauk', 'nama' => 'Perkedel', 'deskripsi' => 'Perkedel kentang goreng untuk tambahan lauk.', 'harga_jual' => 3000, 'stok_menu' => 90, 'status_aktif' => true, 'gambar' => 'gorengan-lauk.png'],
            ['kategori' => 'Sate & Lauk', 'nama' => 'Tempe Goreng', 'deskripsi' => 'Tempe goreng satuan.', 'harga_jual' => 2500, 'stok_menu' => 130, 'status_aktif' => true, 'gambar' => 'gorengan-lauk.png'],
            ['kategori' => 'Sate & Lauk', 'nama' => 'Tahu Goreng', 'deskripsi' => 'Tahu goreng satuan.', 'harga_jual' => 2500, 'stok_menu' => 130, 'status_aktif' => true, 'gambar' => 'gorengan-lauk.png'],
            ['kategori' => 'Minuman', 'nama' => 'Es Teh Manis', 'deskripsi' => 'Teh manis dingin.', 'harga_jual' => 5000, 'stok_menu' => 120, 'status_aktif' => true, 'gambar' => 'es-teh-manis.png'],
            ['kategori' => 'Minuman', 'nama' => 'Teh Hangat', 'deskripsi' => 'Teh manis hangat.', 'harga_jual' => 4000, 'stok_menu' => 100, 'status_aktif' => true, 'gambar' => 'es-teh-manis.png'],
            ['kategori' => 'Minuman', 'nama' => 'Es Jeruk', 'deskripsi' => 'Jeruk peras dingin dengan gula secukupnya.', 'harga_jual' => 7000, 'stok_menu' => 70, 'status_aktif' => true, 'gambar' => 'es-jeruk.png'],
            ['kategori' => 'Menu Musiman', 'nama' => 'Soto Ceker Musiman', 'deskripsi' => 'Menu musiman yang belum aktif di periode saat ini.', 'harga_jual' => 18000, 'stok_menu' => 0, 'status_aktif' => false, 'gambar' => 'soto-ayam-reguler.png'],
        ];

        foreach ($daftarMenu as $menu) {
            $model = Menu::query()->firstOrCreate(
                ['nama' => $menu['nama']],
                [
                    'kategori_menu_id' => $kategori[$menu['kategori']] ?? null,
                    'deskripsi' => $menu['deskripsi'],
                    'harga_jual' => $menu['harga_jual'],
                    'stok_menu' => $menu['stok_menu'],
                    'status_aktif' => $menu['status_aktif'],
                ]
            );

            $model->fill([
                'kategori_menu_id' => $kategori[$menu['kategori']] ?? null,
                'deskripsi' => $menu['deskripsi'],
                'harga_jual' => $menu['harga_jual'],
                'stok_menu' => $menu['stok_menu'],
                'status_aktif' => $menu['status_aktif'],
            ])->save();

            $pathGambar = $pengelolaGambarMenu->salinDariPrivate(
                self::DIREKTORI_GAMBAR_MENU.$menu['gambar'],
                $model->nama,
                $model->gambar_menu,
            );

            if ($pathGambar) {
                $model->forceFill(['gambar_menu' => $pathGambar])->save();
            }
        }
    }
}
