<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\PembayaranDuitku;
use App\Models\PembayaranDuitkuIdempotensi;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PembayaranPosMenungguTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_menerima_transaksi_tunai_saat_checkout_duitku_lain_masih_menunggu(): void
    {
        $kasir = $this->buatAdmin();
        $menu = $this->buatMenu(5);
        $pembayaranLama = $this->buatPembayaranMenunggu($kasir, $menu, 1, str_repeat('a', 32));

        $this->actingAs($kasir)
            ->post(route('pos.simpan'), [
                '_form_id' => 'pos-transaksi',
                'jumlah' => [$menu->id => 1],
                'uang_diterima' => 20000,
                'diskon' => 0,
                'metode_pembayaran' => 'tunai',
                'idempotency_key' => str_repeat('b', 32),
            ])
            ->assertRedirect(route('pos', ['transaksi_terakhir' => 2]));

        $this->assertDatabaseHas('pembayaran_duitku', [
            'id' => $pembayaranLama->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('transaksi', [
            'id' => 2,
            'metode_pembayaran' => 'tunai',
            'status' => 'selesai',
        ]);
        $this->assertSame(3, $menu->refresh()->stok_menu);

        $this->actingAs($kasir)
            ->get('/pos')
            ->assertOk()
            ->assertSee('Pesanan ini masih menunggu pembayaran')
            ->assertSee('Buka checkout Duitku')
            ->assertSee('name="metode_pembayaran"', false);
    }

    public function test_pos_dapat_membuat_checkout_digital_kedua_dengan_idempotensi_terpisah(): void
    {
        $this->siapkanDuitku();
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'createInvoice')) {
                return Http::response([
                    'statusCode' => '00',
                    'paymentUrl' => 'https://checkout.example.test/pay',
                ], 200);
            }

            return Http::response(['statusCode' => '01'], 200);
        });

        $kasir = $this->buatAdmin();
        $menu = $this->buatMenu(5);
        $pembayaranLama = $this->buatPembayaranMenunggu($kasir, $menu, 1, str_repeat('c', 32));
        $payload = [
            '_form_id' => 'pos-transaksi',
            'jumlah' => [$menu->id => 1],
            'uang_diterima' => 0,
            'diskon' => 0,
            'metode_pembayaran' => 'duitku',
            'idempotency_key' => str_repeat('d', 32),
        ];

        $this->actingAs($kasir)->post(route('pos.simpan'), $payload)->assertRedirect('https://checkout.example.test/pay');
        $this->assertSame(2, Transaksi::query()->count());
        $this->assertSame(2, PembayaranDuitku::query()->count());

        // Replaying the same browser request returns its original checkout instead of reserving stock twice.
        $this->actingAs($kasir)->post(route('pos.simpan'), $payload)->assertRedirect('https://checkout.example.test/pay');
        $this->assertSame(2, Transaksi::query()->count());
        $this->assertSame(2, PembayaranDuitku::query()->count());

        // A new request key creates a separate order while the older checkout remains payable.
        $payload['idempotency_key'] = str_repeat('e', 32);
        $this->actingAs($kasir)->post(route('pos.simpan'), $payload)->assertRedirect('https://checkout.example.test/pay');
        $this->assertSame(3, Transaksi::query()->count());
        $this->assertSame(3, PembayaranDuitku::query()->count());
        $this->assertSame(2, $menu->refresh()->stok_menu);
        $this->assertSame('pending', $pembayaranLama->refresh()->status);

        $this->actingAs($kasir)
            ->get('/pos')
            ->assertOk()
            ->assertSee('Pesanan lain masih menunggu pembayaran')
            ->assertSee('2 pesanan')
            ->assertSee($pembayaranLama->transaksi->kode_transaksi)
            ->assertSee('Periksa status');
    }

    public function test_pos_tidak_menggunakan_stok_yang_sudah_direservasi_pembayaran_lama(): void
    {
        $this->siapkanDuitku();
        $kasir = $this->buatAdmin();
        $menu = $this->buatMenu(5);
        $pembayaranLama = $this->buatPembayaranMenunggu($kasir, $menu, 4, str_repeat('f', 32));

        $this->actingAs($kasir)
            ->from('/pos')
            ->post(route('pos.simpan'), [
                '_form_id' => 'pos-transaksi',
                'jumlah' => [$menu->id => 2],
                'uang_diterima' => 40000,
                'diskon' => 0,
                'metode_pembayaran' => 'tunai',
                'idempotency_key' => str_repeat('1', 32),
            ])
            ->assertRedirect('/pos')
            ->assertSessionHasErrors('rincian');

        $this->assertSame(1, $menu->refresh()->stok_menu);
        $this->assertSame(1, Transaksi::query()->count());
        $this->assertSame('pending', $pembayaranLama->refresh()->status);
    }

    public function test_status_terminal_satu_checkout_hanya_mengembalikan_stok_pesanannya(): void
    {
        $this->siapkanDuitku();
        Http::fake([
            'sandbox.duitku.com/webapi/api/merchant/transactionStatus' => Http::response(['statusCode' => '02'], 200),
        ]);

        $kasir = $this->buatAdmin();
        $menu = $this->buatMenu(5);
        $pembayaranGagal = $this->buatPembayaranMenunggu($kasir, $menu, 1, str_repeat('2', 32));
        $pembayaranTetapAktif = $this->buatPembayaranMenunggu($kasir, $menu, 1, str_repeat('3', 32));
        $pembayaranGagal->update(['status_checked_at' => null]);

        $this->actingAs($kasir)
            ->get(route('pos', ['pembayaran' => $pembayaranGagal->id]))
            ->assertOk()
            ->assertSee('Pesanan lain masih menunggu pembayaran')
            ->assertSee($pembayaranTetapAktif->transaksi->kode_transaksi);

        $this->assertSame('failed', $pembayaranGagal->refresh()->status);
        $this->assertSame('dibatalkan', $pembayaranGagal->transaksi->refresh()->status);
        $this->assertSame('pending', $pembayaranTetapAktif->refresh()->status);
        $this->assertSame(4, $menu->refresh()->stok_menu);
    }

    public function test_api_tetap_menolak_transaksi_tunai_selama_pembayaran_digital_menunggu(): void
    {
        $kasir = Pengguna::factory()->create([
            'kata_sandi' => Hash::make('password'),
            'peran' => 'kasir',
        ]);
        $menu = $this->buatMenu(5);
        $this->buatPembayaranMenunggu($kasir, $menu, 1, str_repeat('4', 32));
        $token = $this->postJson('/api/masuk', [
            'email' => $kasir->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/transaksi', [
                'rincian' => [['menu_id' => $menu->id, 'jumlah' => 1]],
                'uang_diterima' => 20000,
                'diskon' => 0,
                'metode_pembayaran' => 'tunai',
                'idempotency_key' => str_repeat('5', 32),
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'pending_digital_payment');

        $this->assertSame(4, $menu->refresh()->stok_menu);
        $this->assertSame(1, Transaksi::query()->count());
    }

    private function buatAdmin(): Pengguna
    {
        return Pengguna::factory()->create([
            'kata_sandi' => Hash::make('password'),
            'peran' => 'admin',
        ]);
    }

    private function buatMenu(int $stok): Menu
    {
        return Menu::query()->create([
            'nama' => 'Soto Ayam',
            'harga_jual' => 20000,
            'stok_menu' => $stok,
            'status_aktif' => true,
        ]);
    }

    private function buatPembayaranMenunggu(Pengguna $kasir, Menu $menu, int $jumlah, string $idempotencyKey): PembayaranDuitku
    {
        $subtotal = (float) $menu->harga_jual * $jumlah;
        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-PENDING-'.bin2hex(random_bytes(4)),
            'pengguna_id' => $kasir->id,
            'nama_kasir' => $kasir->nama,
            'tanggal_transaksi' => now(),
            'subtotal' => $subtotal,
            'diskon' => 0,
            'total_bayar' => $subtotal,
            'uang_diterima' => 0,
            'uang_kembali' => 0,
            'metode_pembayaran' => 'duitku',
            'status' => 'menunggu_pembayaran',
        ]);
        $transaksi->rincian()->create([
            'menu_id' => $menu->id,
            'nama_menu' => $menu->nama,
            'harga_jual' => $menu->harga_jual,
            'jumlah' => $jumlah,
            'subtotal' => $subtotal,
        ]);
        $menu->decrement('stok_menu', $jumlah);

        $pembayaran = PembayaranDuitku::query()->create([
            'merchant_order_id' => 'M-'.bin2hex(random_bytes(12)),
            'transaksi_id' => $transaksi->id,
            'kasir_id' => $kasir->id,
            'jenis' => 'transaksi',
            'metode' => 'pop',
            'idempotency_key' => $idempotencyKey,
            'request_hash' => hash('sha256', $idempotencyKey),
            'status' => 'pending',
            'amount' => $subtotal,
            'payment_url' => 'https://checkout.example.test/old',
            'expires_at' => now()->addMinutes(30),
            'status_checked_at' => now(),
        ]);
        PembayaranDuitkuIdempotensi::query()->create([
            'kasir_id' => $kasir->id,
            'pembayaran_duitku_id' => $pembayaran->id,
            'idempotency_key' => $idempotencyKey,
            'request_hash' => hash('sha256', $idempotencyKey),
        ]);

        return $pembayaran;
    }

    private function siapkanDuitku(): void
    {
        config([
            'services.duitku.merchant_code' => 'TESTMERCHANT',
            'services.duitku.api_key' => 'test-api-key',
            'services.duitku.sandbox' => true,
        ]);
    }
}
