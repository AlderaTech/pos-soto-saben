# POS Soto Saben - Flutter

Aplikasi kasir mobile untuk sistem POS Soto Saben.

## Menjalankan

Gunakan Flutter stable dari FVM lokal:

```bash
printf 'API_BASE_URL=http://10.0.2.2:8000/api\n' > .env
/home/alfiang/fvm/versions/stable/bin/flutter pub get
/home/alfiang/fvm/versions/stable/bin/flutter run
```

Untuk perangkat fisik, gunakan URL yang bisa diakses dari HP. Jika memakai ngrok, isi `.env` seperti ini:

```bash
printf 'API_BASE_URL=https://your-ngrok-subdomain.ngrok-free.app/api\n' > .env
/home/alfiang/fvm/versions/stable/bin/flutter run
```

File `.env` hanya untuk local dan tidak di-commit. Build GitHub Actions mengambil `API_BASE_URL` / `API_BASE_URL_DEBUG` dari GitHub Variables atau Secrets, lalu membuat `.env` sementara di runner.

## Akun Demo

- Kasir: `kasir@gmail.com` / `password`

## Build APK Debug

```bash
printf 'API_BASE_URL=http://10.0.2.2:8000/api\n' > .env
/home/alfiang/fvm/versions/stable/bin/flutter build apk --debug
```

APK hasil build berada di `build/app/outputs/flutter-apk/app-debug.apk`.
