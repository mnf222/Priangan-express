# Aplikasi Android Kurir (Ionic Vue)

Aplikasi asli untuk Kurir. Memanggil REST API server Laravel (`/api/kurir/...`). Tiga layar:

| Layar | File | Fungsi |
|---|---|---|
| Login | `src/views/LoginPage.vue` | Kode kurir + password + alamat server; paksa ganti password jika sementara |
| Ganti password | `src/views/GantiPasswordPage.vue` | Password lama, baru (min. 8), konfirmasi |
| Beranda | `src/views/HomePage.vue` | Tab **Tugas** (paket Dikirim, tombol Terkirim / Gagal Kirim) dan tab **COD** (total belum disetor) |

Semua pemanggilan server ada di satu file: `src/api.js`.

## Prasyarat

- Node.js 20 atau lebih baru
- Android Studio (dengan Android SDK) dan JDK 17+ (sudah termasuk di Android Studio)

## Membangun APK

```powershell
cd android
npm install
npm run build
npx cap add android        # sekali saja; membuat folder native android/android
```

Izinkan koneksi HTTP biasa (server lokal tidak memakai HTTPS). Buka
`android/android/app/src/main/AndroidManifest.xml`, lalu pada tag `<application ...>` tambahkan atribut:

```xml
android:usesCleartextTraffic="true"
```

Lanjutkan:

```powershell
npx cap sync android
npx cap open android       # membuka Android Studio
```

Di Android Studio: tunggu Gradle selesai sinkronisasi, lalu **Build → Build Bundle(s) / APK(s) → Build APK(s)**.
APK ada di `android/android/app/build/outputs/apk/debug/app-debug.apk`. Salin ke folder `apk/` di akar repositori
(sebaiknya ganti nama menjadi `priangan-kilat-kurir.apk`).

Setelah mengubah kode di `src/`, ulangi: `npm run build` → `npx cap sync android` → Build APK.

## Uji cepat di browser (tanpa APK)

```powershell
npm run dev
```

Buka `http://localhost:8100`. Server Laravel harus berjalan (`php artisan serve --host=0.0.0.0`), dan alamat
server di layar login diisi `http://localhost:8000`.

## Alamat server

Diisi di layar login (tersimpan di perangkat). Dari HP, gunakan IP laptop, contoh `http://192.168.1.10:8000`.
**Jangan memakai `localhost`** pada HP.
