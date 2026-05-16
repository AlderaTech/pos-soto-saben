# POS Soto Saben - Flutter

Aplikasi kasir mobile untuk sistem POS Soto Saben.

## Menjalankan

Gunakan Flutter stable dari FVM lokal:

```bash
printf 'API_BASE_URL=http://10.0.2.2:8000/api\n' > .env
/home/alfiang/fvm/versions/stable/bin/flutter pub get
/home/alfiang/fvm/versions/stable/bin/flutter run
```

Untuk perangkat fisik, ganti `10.0.2.2` dengan alamat IP komputer yang menjalankan Laravel.

## Akun Demo

- Kasir: `kasir@gmail.com` / `password`

## Build APK Debug

```bash
printf 'API_BASE_URL=http://10.0.2.2:8000/api\n' > .env
/home/alfiang/fvm/versions/stable/bin/flutter build apk --debug
```

APK hasil build berada di `build/app/outputs/flutter-apk/app-debug.apk`.
