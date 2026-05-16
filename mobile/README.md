# POS Soto Saben - Flutter

Aplikasi kasir mobile untuk sistem POS Soto Saben.

## Menjalankan

Gunakan Flutter stable dari FVM lokal:

```bash
/home/alfiang/fvm/versions/stable/bin/flutter pub get
/home/alfiang/fvm/versions/stable/bin/flutter run --dart-define=ALAMAT_API=http://10.0.2.2:8000/api
```

Untuk perangkat fisik, ganti `10.0.2.2` dengan alamat IP komputer yang menjalankan Laravel.

## Akun Demo

- Kasir: `kasir@gmail.com` / `password`

## Build APK Debug

```bash
/home/alfiang/fvm/versions/stable/bin/flutter build apk --debug --dart-define=ALAMAT_API=http://10.0.2.2:8000/api
```

APK hasil build berada di `build/app/outputs/flutter-apk/app-debug.apk`.
