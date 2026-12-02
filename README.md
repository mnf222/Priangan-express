# Priangan Kilat Express — Sistem Manajemen Pengiriman

UKK RPL 2026/2027, Soal 2 Varian B (Ekspedisi).

```
website/   Aplikasi web Laravel (Admin Loket, Manajer, cek resi publik) + REST API untuk kurir
android/   Sumber aplikasi Android Kurir (Ionic Vue)
docs/      ERD (docs/erd) dan diagram status paket (docs/uml)
```

## 1. Ringkasan

Priangan Kilat Express adalah perusahaan ekspedisi regional. Sistem ini dipakai oleh **Admin Loket** (menerima paket, menugaskan kurir, mencatat setoran COD, mengelola data kurir dan pelanggan), **Manajer** (mengatur tarif per zona dan melihat laporan), **Kurir** (mengantar paket lewat aplikasi Android), dan **pelanggan umum** (melacak resi tanpa login).

Masalah utama klien: ongkos kirim dan status paket sering salah catat, kurir kelebihan beban, dan uang COD sulit dilacak. Alur yang saya bangun: paket didaftarkan di loket dan ongkirnya dihitung otomatis oleh server dari zona dan berat. Paket bergerak mengikuti status `Diterima → Transit → Dikirim → Terkirim`. Server menolak loncat status dan menolak penugasan ke-21 untuk satu kurir. Kurir melaporkan hasil antar lewat APK. Uang COD yang diterima kurir dicatat setorannya oleh Admin per paket, dan Manajer melihat rekapnya.

Semua aturan bisnis diperiksa di server (bukan hanya di tampilan), dan semua perubahan status lewat satu class (`app/Services/PaketService.php`).

## 2. Teknologi

| Bagian | Teknologi | Alasan |
|---|---|---|
| Server + web | PHP 8.4, Laravel 13, Blade, Tailwind CSS (CDN) | Sesuai ketentuan soal; Blade sederhana untuk tampilan admin |
| Database | MySQL | Sesuai ketentuan soal; mendukung transaksi dan `lockForUpdate` |
| REST API | Laravel Sanctum (token Bearer) | Standar Laravel untuk API dari aplikasi mobile |
| APK | Ionic 8 + Vue 3 + Capacitor 7 | Satu kode web dibungkus menjadi APK asli; Vue paling mudah dipahami. Aplikasi memiliki layar sendiri dan memanggil REST API (bukan WebView ke situs web) |

## 3. Akun uji

Password di bawah hanya untuk uji.

| Peran | Login | Password | Catatan |
|---|---|---|---|
| Admin Loket | `admin@priangankilat.test` | `admin123` | login di web |
| Manajer | `manajer@priangankilat.test` | `manajer123` | login di web |
| Kurir (APK) | `KUR-02` | `password` |tepat 20 paket Dikirim (setelah `DemoSeeder`) |
| Kurir (APK) | `KUR-01` | `password` | untuk uji penugasan paket ke-21 dan alur lain |



## 4. Letak berkas

| Apa | Lokasi |
|---|---|
| Migrasi | `website/database/migrations/` |
| CSV dari klien | `website/database/data/` (`kurir.csv`, `pelanggan.csv`, `paket_historis.csv`, `seed_paket_dikirim.csv`) |
| Kode impor CSV | `website/app/Services/ImporCsv.php`, `website/app/Support/CsvPembersih.php`, halaman Admin `website/app/Http/Controllers/ImporCsvController.php` + `resources/views/admin/impor/`, perintah `website/app/Console/Commands/ImporCsvCommand.php` |
| Seeder akun dan tarif | `website/database/seeders/DatabaseSeeder.php`, `AkunUjiSeeder.php`, `TarifZonaSeeder.php` |
| Seeder data demo | `website/database/seeders/DemoSeeder.php` |
| Aturan bisnis (status, 20 paket, setoran COD) | `website/app/Services/PaketService.php` |
| Perhitungan ongkir dan biaya COD | `website/app/Support/Biaya.php` |
| REST API kurir | `website/routes/api.php`, `website/app/Http/Controllers/Api/KurirApiController.php` |
| Layanan Pusat Wilayah | `website/app/Services/WilayahService.php` |
| ERD dan diagram status | `docs/erd/`, `docs/uml/` |

Seeder demo menyiapkan **KUR-02 dengan tepat 20 paket Dikirim**. Data impor ikut dihitung: KUR-02 sudah membawa 4 paket Dikirim dari `paket_historis.csv`, jadi seeder hanya menambah 16 paket demo (resi `PKE-261101-9001` dst., data dari `seed_paket_dikirim.csv`). Seeder tidak menghapus data impor dan aman dijalankan berulang (tidak menggandakan data).

## 5. Keputusan saya

**Format dan validasi**
- **Nomor telepon:** ditolak jika memuat huruf atau kurang dari 10 digit. Format `08...`, `62...`, `+62...`, dengan spasi, strip, atau kurung diterima, lalu disimpan sebagai `08xxxxxxxxxx`.
- **Penyamaran telepon di cek resi:** 4 digit awal + `***` + 3 digit akhir, contoh `0812***789`. Dilakukan di server; browser hanya menerima nomor yang sudah disamarkan.
- **Nomor resi:** `PKE-YYMMDD-0001`, urutan reset tiap hari. Kolom unik di database, dan pembuatan diulang otomatis bila dua permintaan bertabrakan.
- **Pembulatan:** berat ditagih dibulatkan ke atas, minimum 1 kg. Express = ongkir dasar × 1,5. Biaya COD = 2% dari nilai COD, minimum Rp2.000.
- **Input nilai COD:** pemisah ribuan seperti `14.000` diterima dan dibaca sebagai 14000.

**Alur dan hak akses**
- **Gagal Kirim** adalah status tersendiri. Gagal ke-1: Admin boleh menugaskan ulang (kembali ke Dikirim). Gagal ke-2: penugasan ulang ditolak, hanya Retur. **Retur hanya boleh setelah gagal 2 kali**, karena soal menyebut Retur sebagai kelanjutan gagal kedua.
- **Catatan:** wajib saat Gagal Kirim, opsional saat Terkirim. Catatan tampil di cek resi publik, jadi kurir diminta tidak menulis data sensitif.
- **Setoran COD** tidak membuat entri riwayat karena tidak mengubah status paket.
- **Edit paket** (di halaman detail paket, hanya Admin): data pengirim dan penerima boleh diedit selama paket belum final (Terkirim/Retur). Berat, zona, layanan, dan COD hanya boleh diubah sebelum paket diserahkan ke kurir (Diterima/Transit). Nilai COD terkunci setelah uang COD disetor. Ongkir dan biaya COD dihitung ulang di server; **tarif/kg paket tetap** (butir 2) kecuali Admin sendiri mengganti zona. Paket hasil impor yang **perlu verifikasi** boleh dilengkapi (berat, zona) walau statusnya sudah final; setelah disimpan, tanda perlu verifikasi hilang. Edit data tidak mengubah status, sehingga tidak masuk riwayat status yang tampil di cek resi publik.
- **Filter daftar paket:** cari (resi, nama, telepon, kota), status, kurir, rentang tanggal masuk, hanya COD, dan perlu verifikasi. Karakter `%` dan `_` pada pencarian diperlakukan sebagai huruf biasa.
- **Admin melihat tarif tetapi tidak dapat mengubahnya.** Manajer hanya melihat data kurir dan pelanggan.
- **Nonaktifkan kurir:** ditolak jika kurir masih membawa paket Dikirim. Saat dinonaktifkan, token APK-nya dicabut. Data, riwayat, dan rekap COD kurir nonaktif tetap ada.
- **Kurir tidak bisa login di web.** Kurir hanya memakai APK.
- **Email kurir:** kolom email bersifat wajib di tabel pengguna, sehingga kurir diberi email penampung `kur-01@kurir.local` (tidak dipakai untuk login).

**Penugasan dan konkurensi**
- Penugasan dan setoran COD berjalan dalam transaksi dengan `lockForUpdate`. Dua permintaan bersamaan diproses bergantian, jadi batas 20 paket tidak bisa dilewati dan setoran tidak bisa tercatat dua kali.

**Data awal yang belum rapi (butir 10)** — impor (dashboard maupun `impor:csv`) aman dijalankan ulang:
- **Telepon** dirapikan ke `08xxxxxxxxxx`; **nama** diseragamkan menjadi Huruf Awal Besar.
- **Pelanggan** dengan telepon yang sama (setelah dirapikan) digabung menjadi satu.
- **Resi ganda** di `paket_historis.csv` digabung menjadi satu paket; kolom yang kosong diisi dari baris duplikatnya.
- **Berat kosong atau 0:** paket tetap diimpor, ditandai **perlu verifikasi**; ongkirnya Rp0 karena belum dapat dihitung (Admin melengkapi datanya).
- **Zona:** dari kolom zona di CSV bila ada; jika tidak, dari layanan Pusat Wilayah berdasarkan kota; jika tetap tidak ditemukan, dipakai zona terendah dan paket ditandai **zona manual + perlu verifikasi** agar diperiksa Admin.
- **Status** diterjemahkan dari teks CSV; kosong atau tidak dikenal dianggap `Terkirim`. Paket historis COD berstatus Terkirim dianggap **sudah disetor** (sesuai soal).
- **Tanggal masuk** diambil dari kolom `tanggal_terima`.
- **Kolom yang tidak ada di CSV:** `paket_historis.csv` tidak memuat telepon pengirim maupun alamat penerima, sehingga diisi `-`.
- **Hasil pada data klien yang diberikan:** kurir 8, pelanggan 40, paket 63 baris menjadi 60 (3 resi ganda: `PKE-261003-0001`, `PKE-261004-0004`, `PKE-261028-0001`), 5 paket tanpa berat bertanda perlu verifikasi.
- **Nama kolom CSV** dikenali lewat beberapa nama alternatif (daftar di `ImporCsv.php`, konstanta `ALIAS`).

## 6. Lembar self-check

Kolom klaim diisi setelah saya menguji langkah di kolom kanan.

| No | Butir penerimaan | Klaim (Ya/Tidak) | Langkah uji singkat |
|---|---|---|---|
| 1 | Input paket, resi otomatis unik reset harian, telepon divalidasi | ✅ | Login Admin → Paket → Tambah. Isi telepon `0812abc` → ditolak. Simpan dua paket → resi `PKE-<tgl>-0001`, `-0002` |
| 2 | Ongkir otomatis dari zona dan berat; Express +50%; paket lama tidak berubah saat tarif diubah (inti) | ✅ | 12 kg, Zona 1, Express → Rp144.000. Login Manajer → Tarif → ubah Zona 1; buka paket lama → ongkir tetap |
| 3 | Status berjenjang, loncat ditolak, Terkirim dan Retur final (inti) | ✅ | Paket Diterima: tidak ada tombol Dikirim. Paket Terkirim/Retur: tidak ada aksi |
| 4 | Riwayat setiap perubahan status (waktu, pelaku, catatan) | ✅ | Buka detail paket → bagian Riwayat Status |
| 5 | Gagal kirim maksimal 2 kali, lalu hanya Retur | ✅ | Di APK tandai Gagal Kirim dua kali (dengan penugasan ulang di antaranya); kirim ulang ketiga ditolak, hanya tombol Retur |
| 6 | Penugasan kurir, batas 20 paket, kurir nonaktif ditolak | ✅ | KUR-02 sudah 20 paket: tugaskan paket Transit ke KUR-02 → ditolak. Ke KUR-01 → berhasil |
| 7 | Cek resi publik tanpa login, telepon disamarkan di server | ✅ | Buka `/?resi=...` tanpa login. Telepon `0812***789`; Lihat Page Source: alamat, COD, pengirim tidak ada |
| 8 | Biaya COD 2% (min. Rp2.000); setoran per paket, tidak dua kali; rekap COD | ✅ | Paket COD Rp14.000 → biaya Rp2.000. Menu Setoran COD → catat → tombol tidak muncul lagi. Laporan 3 |
| 9 | Laporan per periode; hak akses Manajer/Admin; kurir bawa paket tidak bisa dinonaktifkan | ✅ | Login Admin, buka `/laporan` dan `/tarif` (POST) → 403. Nonaktifkan KUR-02 → ditolak. Laporan Manajer: 3 tabel |
| 10 | Impor CSV: resi ganda digabung, tanpa berat = perlu verifikasi, telepon dirapikan | ✅ | Menu Impor Data CSV: unggah 3 berkas. Ringkasan paket: 63 baris dibaca, 3 digabung, 60 paket, 5 perlu verifikasi. Telepon berformat `08...` |
| 11 | Pusat Wilayah dengan API key, fallback zona manual | ✅ | Ketik "Bandung" → zona otomatis. Kosongkan `WILAYAH_API_KEY` → dropdown manual muncul; paket tersimpan bertanda "zona manual" |
| 12 | Akun kurir (APK): dibuat Admin, login kode kurir, wajib ganti password, reset, logout | ✅ | Admin → Data Kurir → Tambah. Login di APK → dipaksa ganti password. Admin → Reset → login ulang dipaksa ganti lagi |
| 13 | Kurir melihat paket Dikirim miliknya; ubah Terkirim/Gagal Kirim dengan catatan; paket kurir lain tertutup | ✅ | Di APK tab Tugas. Gagal Kirim tanpa alasan → ditolak. Uji `POST /api/kurir/paket/{id lain}/status` → 404 |
| 14 | Kurir melihat COD Terkirim dan total belum disetor | ✅ | Di APK tab COD setelah mengantar paket COD; total berkurang setelah Admin mencatat setoran |



**Fitur opsional**

| No | Fitur | Dikerjakan |
|---|---|---|
| O1 | Berat volumetrik | Tidak |
| O2 | Asuransi opsional 0,5% | Tidak |
| O3 | Laporan performa kurir | Tidak |
| O4 | Penanda paket tertahan > 3 hari di Transit | Tidak |
| O5 | Reset password lewat email | Tidak |

## 7. Belum selesai / keterbatasan

- Fitur opsional O1–O5 tidak dikerjakan.
- Perubahan data lewat Edit paket tidak dicatat sebagai riwayat (riwayat hanya untuk perubahan status). Tidak ada log audit perubahan data.
- Belum ada pengujian otomatis (`php artisan test`); pengujian dilakukan manual lewat langkah di tabel self-check.
- Impor CSV mengenali nama kolom lewat daftar nama alternatif; kolom di luar daftar diabaikan (daftar bisa ditambah di `ImporCsv.php`).
- Impor paket memanggil layanan Pusat Wilayah per kota; bila layanan mati, tiap kota baru menunggu hingga 5 detik sebelum memakai zona cadangan.
- Zona cadangan saat impor (zona terendah + tanda "perlu verifikasi") adalah perkiraan, bukan data klien.
- Tampilan web dirancang untuk layar desktop; belum dioptimalkan untuk layar ponsel (APK memakai tampilan sendiri).
- APK hanya diuji pada jaringan lokal dengan HTTP biasa (tanpa HTTPS).
- Satu kurir hanya punya satu sesi APK aktif; login di perangkat lain mengeluarkan sesi sebelumnya.

## 8. Referensi dan bantuan

- Dokumentasi resmi Laravel, Laravel Sanctum, Ionic Vue, dan Capacitor.
- **Claude (Anthropic, asisten AI)** dipakai untuk membantu menyusun kerangka kode dan draf README ini.
