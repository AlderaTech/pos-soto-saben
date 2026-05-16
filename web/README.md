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

Production web/API tersedia di `https://pos-soto-saben.solvo-tech.site`.

## API Mobile

Endpoint utama:

- `POST /api/masuk`
- `POST /api/keluar`
- `GET /api/saya`
- `GET /api/menu`
- `GET /api/transaksi`
- `POST /api/transaksi`

Response memakai key standar seperti `message`, `data`, `errors`, dan `token`; isi pesan/value menggunakan bahasa Indonesia.
