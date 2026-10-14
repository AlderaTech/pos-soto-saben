# POS Soto Saben - Laravel

Backend, API, dan web admin untuk sistem Point of Sale Soto Saben.

## Akun Demo

- Admin web: `admin@gmail.com` / `password`
- Kasir mobile: `kasir@gmail.com` / `password`

## Database

Project memakai MySQL container yang berjalan di `127.0.0.1:3306`.

```bash
docker exec mysql mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS pos_soto_saben CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed
```

## Menjalankan Web

```bash
composer install
npm install
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

Web admin tersedia di `http://127.0.0.1:8000/masuk`.

Menu pelanggan ada di `/pesan`. Pesanan online yang diterima kasir menahan stok sampai dibayar, dibatalkan, atau kedaluwarsa 30 menit setelah jadwal ambil. Jalankan scheduler Laravel agar pelepasan stok tetap otomatis:

```bash
php artisan schedule:work
```

## Duitku

Pembayaran Duitku harus dikonfigurasi melalui environment server. Gunakan kredensial sandbox saat pengembangan, lalu kredensial produksi saat merchant siap menerima transaksi nyata:

```dotenv
DUITKU_MERCHANT_CODE=kode_merchant
DUITKU_API_KEY=api_key
DUITKU_SANDBOX=true
DUITKU_QRIS_PAYMENT_METHOD=SP
DUITKU_QRIS_EXPIRY_MINUTES=10
DUITKU_POP_EXPIRY_MINUTES=30
DUITKU_STATUS_CHECK_COOLDOWN_SECONDS=30
```

`DUITKU_QRIS_PAYMENT_METHOD` memilih kanal QRIS Duitku yang dipakai untuk membuat QR, dan harus aktif pada akun merchant. Contoh kode: `SP` (ShopeePay), `NQ` (Nobu), `GQ` (Gudang Voucher), atau `SQ` (Nusapay). Nilai bawaan `SP`; sesuaikan dengan kanal yang diaktifkan Duitku untuk merchant. Set `DUITKU_SANDBOX=false` untuk produksi.

Daftarkan callback HTTPS publik `https://<host>/api/duitku/callback` pada konfigurasi Duitku untuk Merchant API V2 dan POP. Endpoint ini memeriksa HMAC-SHA256, order ID, dan nominal sebelum menandai pembayaran lunas. Redirect pelanggan kembali ke website hanya menampilkan status; callback terverifikasi yang menyelesaikan transaksi.

Jadwalkan rekonsiliasi pembayaran melalui Laravel scheduler. Setiap lima menit aplikasi memeriksa status Duitku untuk pembayaran yang melewati masa berlaku; stok transaksi QRIS tetap direservasi sampai gateway melaporkan status terminal.

Di production, daftarkan cron Laravel berikut setiap menit:

```cron
* * * * * cd /path/ke/web && php artisan schedule:run >> /dev/null 2>&1
```

Production web/API tersedia di `https://pos-soto-saben.alfian-gading.my.id`.

## API Mobile

Endpoint utama:

- `POST /api/masuk`
- `POST /api/keluar`
- `GET /api/saya`
- `GET /api/menu`
- `GET /api/transaksi`
- `POST /api/transaksi`
- `POST /api/transaksi/pop` (checkout Duitku POP untuk transaksi kasir)
- `POST /api/transaksi/qris`
- `GET /api/transaksi/{id}/struk`
- `GET /api/pesanan-online`
- `POST /api/pesanan-online/{id}/terima`
- `POST /api/pesanan-online/{id}/tolak`
- `POST /api/pesanan-online/{id}/batalkan`
- `POST /api/pesanan-online/{id}/bayar`
- `POST /api/pesanan-online/{id}/bayar-pop` (checkout Duitku POP untuk pesanan online)
- `POST /api/pesanan-online/{id}/bayar-qris`
- `GET /api/pembayaran-duitku/{id}/status`

Response memakai key standar seperti `message`, `data`, `errors`, dan `token`; isi pesan/value menggunakan bahasa Indonesia.

Aplikasi kasir mobile menggunakan Duitku POP untuk pembayaran digital. Endpoint QRIS lama tetap tersedia untuk memeriksa invoice QRIS yang dibuat oleh versi sebelumnya.

Pelanggan membuka `/pesan` tanpa akun dan mengisi email untuk pembayaran Duitku. Kasir tetap menghubungi pelanggan untuk verifikasi manual sebelum menerima pesanan; pesanan yang sudah diterima dapat dibayar online lewat Duitku atau langsung di kedai.
