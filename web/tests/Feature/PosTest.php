<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\ResepMenu;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_root_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/')->assertRedirect('/masuk');
    }

    public function test_admin_dapat_masuk_dan_melihat_dasbor(): void
    {
        Pengguna::factory()->create([
            'email' => 'admin@sotosaben.test',
            'kata_sandi' => Hash::make('password'),
            'peran' => 'pemilik',
        ]);

        $this->post('/masuk', [
            'email' => 'admin@sotosaben.test',
            'password' => 'password',
        ])->assertRedirect('/dasbor');

        $this->get('/dasbor')->assertOk()->assertSee('Penjualan Hari Ini');
    }

    public function test_kasir_tidak_dapat_masuk_web_admin(): void
    {
        $kasir = Pengguna::factory()->create([
            'email' => 'kasir@sotosaben.test',
            'kata_sandi' => Hash::make('password'),
            'peran' => 'kasir',
        ]);

        $this->post('/masuk', [
            'email' => $kasir->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->actingAs($kasir)->get('/pengguna')->assertForbidden();
    }

    public function test_admin_mengelola_menu_bahan_dan_resep_dari_satu_workspace(): void
    {
        $admin = $this->buatAdmin();
        $kategori = KategoriMenu::query()->create(['nama' => 'Makanan']);
        $menu = Menu::query()->create([
            'kategori_menu_id' => $kategori->id,
            'nama' => 'Soto Ayam',
            'harga_jual' => 15000,
            'stok_menu' => 10,
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->post('/menu/bahan', [
                'nama' => 'Ayam Suwir',
                'satuan' => 'gram',
                'status_aktif' => '1',
            ])
            ->assertSessionHas('status', 'Bahan berhasil disimpan.');

        $bahan = Bahan::query()->where('nama', 'Ayam Suwir')->firstOrFail();

        $this->actingAs($admin)
            ->post('/menu/resep', [
                'menu_id' => $menu->id,
                'bahan_id' => $bahan->id,
                'jumlah_bahan' => 50,
            ])
            ->assertSessionHas('status', 'Resep menu berhasil disimpan.');

        $this->assertDatabaseHas('resep_menu', [
            'menu_id' => $menu->id,
            'bahan_id' => $bahan->id,
            'jumlah_bahan' => 50,
        ]);

        $this->actingAs($admin)
            ->get('/menu')
            ->assertOk()
            ->assertSee('Menu & Bahan')
            ->assertSee('Soto Ayam')
            ->assertSee('Ayam Suwir');
    }

    public function test_admin_dapat_membuka_pos_dengan_menu_berkategori(): void
    {
        $admin = $this->buatAdmin();
        $kategori = KategoriMenu::query()->create(['nama' => 'Soto']);
        Menu::query()->create([
            'kategori_menu_id' => $kategori->id,
            'nama' => 'Soto Ayam',
            'harga_jual' => 15000,
            'stok_menu' => 10,
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->get('/pos')
            ->assertOk()
            ->assertSee('Soto Ayam')
            ->assertSee('Soto');
    }

    public function test_pos_mempertahankan_cart_dan_pembayaran_saat_validasi_gagal(): void
    {
        $admin = $this->buatAdmin();
        $kategori = KategoriMenu::query()->create(['nama' => 'Soto']);
        $menu = Menu::query()->create([
            'kategori_menu_id' => $kategori->id,
            'nama' => 'Soto Ayam',
            'harga_jual' => 15000,
            'stok_menu' => 10,
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->from('/pos')
            ->post('/pos', [
                '_form_id' => 'pos-transaksi',
                'filter_cari' => 'soto',
                'filter_kategori' => (string) $kategori->id,
                'jumlah' => [$menu->id => 2],
                'diskon' => 1000,
                'uang_diterima' => 10000,
                'metode_pembayaran' => 'tunai',
                'catatan' => 'Makan di tempat.',
                'idempotency_key' => str_repeat('a', 32),
            ])
            ->assertRedirect('/pos')
            ->assertSessionHasErrors('uang_diterima')
            ->assertSessionHas('_old_input._form_id', 'pos-transaksi')
            ->assertSessionHas('_old_input.filter_cari', 'soto')
            ->assertSessionHas('_old_input.filter_kategori', (string) $kategori->id)
            ->assertSessionHas('_old_input.jumlah.'.$menu->id, 2)
            ->assertSessionHas('_old_input.diskon', 1000)
            ->assertSessionHas('_old_input.uang_diterima', 10000)
            ->assertSessionHas('_old_input.metode_pembayaran', 'tunai')
            ->assertSessionHas('_old_input.catatan', 'Makan di tempat.');

        $this->actingAs($admin)
            ->get('/pos')
            ->assertOk()
            ->assertSee('name="filter_cari" value="soto"', false)
            ->assertSee('value="'.$kategori->id.'" selected', false)
            ->assertSee('"jumlah":2', false)
            ->assertSee('value="1000" data-uang-value', false)
            ->assertSee('value="10000" data-uang-value', false)
            ->assertSee('value="tunai" selected', false)
            ->assertSee('Makan di tempat.');
    }

    public function test_old_input_kategori_hanya_berlaku_untuk_form_yang_gagal(): void
    {
        $admin = $this->buatAdmin();
        $kategori = KategoriMenu::query()->create([
            'nama' => 'Minuman',
            'deskripsi' => 'Kategori lama',
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->from('/kategori-menu')
            ->put(route('kategori-menu.perbarui', $kategori), [
                '_form_id' => 'kategori-menu.perbarui.'.$kategori->id,
                'nama' => '',
                'deskripsi' => 'Deskripsi yang sedang diedit',
            ])
            ->assertRedirect('/kategori-menu')
            ->assertSessionHasErrors('nama')
            ->assertSessionHas('_old_input._form_id', 'kategori-menu.perbarui.'.$kategori->id);

        $this->actingAs($admin)
            ->get('/kategori-menu')
            ->assertOk()
            ->assertSee('value="Deskripsi yang sedang diedit"', false)
            ->assertSee('placeholder="Nama kategori" class="input-admin-ringkas w-full', false);
    }

    public function test_admin_dapat_menambah_menu_beserta_bahan_per_porsi(): void
    {
        $admin = $this->buatAdmin();
        $kategori = KategoriMenu::query()->create(['nama' => 'Soto']);
        $ayam = Bahan::query()->create([
            'nama' => 'Ayam Suwir',
            'satuan' => 'gram',
            'status_aktif' => true,
        ]);
        $kuah = Bahan::query()->create([
            'nama' => 'Kuah Soto',
            'satuan' => 'ml',
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->post('/menu', [
                'kategori_menu_id' => $kategori->id,
                'nama' => 'Soto Ayam Lengkap',
                'harga_jual' => 18000,
                'stok_menu' => 20,
                'status_aktif' => '1',
                'deskripsi' => 'Soto ayam dengan resep langsung saat pembuatan menu.',
                'resep' => [
                    ['bahan_id' => $ayam->id, 'jumlah_bahan' => 60],
                    ['bahan_id' => $kuah->id, 'jumlah_bahan' => 300],
                ],
            ])
            ->assertSessionHas('status', 'Menu berhasil disimpan.');

        $menu = Menu::query()->where('nama', 'Soto Ayam Lengkap')->firstOrFail();

        $this->assertDatabaseHas('resep_menu', [
            'menu_id' => $menu->id,
            'bahan_id' => $ayam->id,
            'jumlah_bahan' => 60,
        ]);
        $this->assertDatabaseHas('resep_menu', [
            'menu_id' => $menu->id,
            'bahan_id' => $kuah->id,
            'jumlah_bahan' => 300,
        ]);
    }

    public function test_halaman_bahan_dan_resep_menu_lama_dihapus(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->get('/bahan')->assertNotFound();
        $this->actingAs($admin)->get('/resep-menu')->assertNotFound();
    }

    public function test_api_kasir_dapat_membuat_transaksi_mengurangi_stok_menu_dan_mencatat_pemakaian_bahan(): void
    {
        $this->travelTo(Carbon::create(2026, 5, 31, 15, 27, 0, 'Asia/Jakarta'));
        $kasir = Pengguna::factory()->create([
            'email' => 'kasir@sotosaben.test',
            'kata_sandi' => Hash::make('password'),
            'peran' => 'kasir',
        ]);

        $kategori = KategoriMenu::query()->create(['nama' => 'Makanan']);
        $menu = Menu::query()->create([
            'kategori_menu_id' => $kategori->id,
            'nama' => 'Soto Ayam',
            'harga_jual' => 15000,
            'stok_menu' => 5,
            'status_aktif' => true,
        ]);
        $bahan = Bahan::query()->create([
            'nama' => 'Ayam Suwir',
            'satuan' => 'gram',
            'status_aktif' => true,
        ]);
        ResepMenu::query()->create([
            'menu_id' => $menu->id,
            'bahan_id' => $bahan->id,
            'jumlah_bahan' => 50,
        ]);

        $token = $this->postJson('/api/masuk', [
            'email' => $kasir->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/transaksi', [
                'rincian' => [
                    ['menu_id' => $menu->id, 'jumlah' => 2],
                ],
                'uang_diterima' => 50000,
                'diskon' => 0,
                'metode_pembayaran' => 'tunai',
                'idempotency_key' => str_repeat('b', 32),
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Transaksi berhasil disimpan.')
            ->assertJsonPath('data.kode_transaksi', 'TRX-20260531-0001');

        $transaksi = Transaksi::query()->firstOrFail();
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame(
            '2026-05-31 15:27:00',
            $transaksi->tanggal_transaksi->format('Y-m-d H:i:s'),
        );

        $this->assertSame(3, $menu->refresh()->stok_menu);
        $this->assertDatabaseHas('pemakaian_bahan', [
            'bahan_id' => $bahan->id,
            'nama_bahan' => 'Ayam Suwir',
            'jumlah_bahan' => 100,
            'satuan' => 'gram',
        ]);
    }

    public function test_api_menolak_rincian_duplikat_yang_melebihi_stok_agregat(): void
    {
        $kasir = Pengguna::factory()->create([
            'kata_sandi' => Hash::make('password'),
            'peran' => 'kasir',
        ]);

        $kategori = KategoriMenu::query()->create(['nama' => 'Makanan']);
        $menu = Menu::query()->create([
            'kategori_menu_id' => $kategori->id,
            'nama' => 'Soto Ayam',
            'harga_jual' => 15000,
            'stok_menu' => 5,
            'status_aktif' => true,
        ]);

        $token = $this->postJson('/api/masuk', [
            'email' => $kasir->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/transaksi', [
                'rincian' => [
                    ['menu_id' => $menu->id, 'jumlah' => 4],
                    ['menu_id' => $menu->id, 'jumlah' => 4],
                ],
                'uang_diterima' => 200000,
                'diskon' => 0,
                'metode_pembayaran' => 'tunai',
            ])
            ->assertUnprocessable();

        $this->assertSame(5, $menu->refresh()->stok_menu);
    }

    public function test_kasir_tidak_dapat_melihat_detail_transaksi_kasir_lain(): void
    {
        $kasirPemilik = Pengguna::factory()->create([
            'kata_sandi' => Hash::make('password'),
            'peran' => 'kasir',
        ]);
        $kasirLain = Pengguna::factory()->create([
            'kata_sandi' => Hash::make('password'),
            'peran' => 'kasir',
        ]);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-20260516-9999',
            'pengguna_id' => $kasirPemilik->id,
            'nama_kasir' => $kasirPemilik->nama,
            'tanggal_transaksi' => now(),
            'subtotal' => 15000,
            'diskon' => 0,
            'total_bayar' => 15000,
            'uang_diterima' => 20000,
            'uang_kembali' => 5000,
            'metode_pembayaran' => 'tunai',
            'status' => 'selesai',
        ]);

        $token = $this->postJson('/api/masuk', [
            'email' => $kasirLain->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/transaksi/'.$transaksi->id)
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke transaksi ini.');
    }

    public function test_admin_membatalkan_transaksi_dengan_alasan_dan_audit_log(): void
    {
        $admin = $this->buatAdmin();
        $menu = Menu::query()->create([
            'nama' => 'Soto Ayam',
            'harga_jual' => 15000,
            'stok_menu' => 3,
            'status_aktif' => true,
        ]);
        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-20260516-0001',
            'pengguna_id' => $admin->id,
            'nama_kasir' => $admin->nama,
            'tanggal_transaksi' => now(),
            'subtotal' => 30000,
            'diskon' => 0,
            'total_bayar' => 30000,
            'uang_diterima' => 50000,
            'uang_kembali' => 20000,
            'metode_pembayaran' => 'tunai',
            'status' => 'selesai',
        ]);
        $transaksi->rincian()->create([
            'menu_id' => $menu->id,
            'nama_menu' => $menu->nama,
            'harga_jual' => 15000,
            'jumlah' => 2,
            'subtotal' => 30000,
        ]);

        $this->actingAs($admin)
            ->post(route('transaksi.batalkan', $transaksi))
            ->assertSessionHasErrors('alasan_pembatalan');

        $this->actingAs($admin)
            ->post(route('transaksi.batalkan', $transaksi), [
                'alasan_pembatalan' => 'Pelanggan membatalkan pesanan.',
            ])
            ->assertSessionHas('status', 'Transaksi berhasil dibatalkan dan stok dikembalikan.');

        $this->assertSame(5, $menu->refresh()->stok_menu);
        $this->assertDatabaseHas('transaksi', [
            'id' => $transaksi->id,
            'status' => 'dibatalkan',
            'dibatalkan_oleh' => $admin->id,
            'alasan_pembatalan' => 'Pelanggan membatalkan pesanan.',
        ]);
        $this->assertDatabaseHas('aktivitas_admin', [
            'aksi' => 'transaksi.dibatalkan',
            'subjek_id' => $transaksi->id,
        ]);
    }

    private function buatAdmin(): Pengguna
    {
        return Pengguna::factory()->create([
            'kata_sandi' => Hash::make('password'),
            'peran' => 'admin',
        ]);
    }
}
