# Master Plan Penyelesaian UKK RPL - Varian B (Ekspedisi)
**Studi Kasus:** Priangan Kilat Express
**Stack Teknologi:** Laravel 13, PHP 8.4, Tailwind CSS, MySQL

## Konteks Proyek
Aplikasi manajemen pengiriman barang (ekspedisi) berbasis web (untuk Admin & Manajer) dan aplikasi mobile/Android (untuk Kurir). Dokumen ini berisi rancangan pemenuhan **14 Butir Penerimaan Wajib** sesuai dengan soal UKK RPL.

Progress saat ini: 
- Setup database dan autentikasi selesai.
- CRUD dasar (Input Paket & Tabel Daftar Paket) selesai.
- Rute dasar telah berjalan.

---

## 🏁 Fase 1: Halaman Publik (Tanpa Login)
Fokus pada akses pelanggan umum untuk melacak paket.
- **Tugas 1:** Buat rute dan tampilan halaman Cek Resi (Input pencarian resi). *(Butir 7)*
- **Tugas 2:** Tampilkan data riwayat status paket (waktu, status, catatan). *(Butir 4 & 7)*
- **Tugas 3:** Samarkan nomor telepon penerima langsung di level Controller/Server (misal: `0812***789`). Alamat, nilai COD, dan nama pengirim disembunyikan. *(Butir 7)*

## ⚙️ Fase 2: Fitur Inti Admin Loket (Logika Bisnis)
Fokus pada alur pengiriman dan manajemen paket.
- **Tugas 1 (Penugasan Kurir):** Form/modal bagi Admin untuk menugaskan paket berstatus *Transit* ke Kurir. Status otomatis berubah menjadi *Dikirim*. Validasi: Maksimal 20 paket *Dikirim* per kurir. *(Butir 6)*
- **Tugas 2 (Manajemen Status):** Validasi urutan status (*Diterima -> Transit -> Dikirim -> Terkirim/Retur*). Status tidak boleh loncat. Terkirim/Retur bersifat final. *(Butir 3)*
- **Tugas 3 (Gagal Kirim):** Tracking jumlah gagal kirim. Jika sudah 2x Gagal Kirim, paket tidak bisa ditugaskan ulang dan status hanya bisa diubah menjadi *Retur* oleh Admin. *(Butir 5)*
- **Tugas 4 (Setoran COD):** Fitur untuk Admin mencatat paket COD (status Terkirim) bahwa uangnya sudah disetor oleh kurir. Validasi: Tidak boleh disetor 2x. Biaya COD 2% dibayar pengirim di awal. *(Butir 8)*
- **Tugas 5 (Manajemen Kurir & Pelanggan):** CRUD data Pelanggan dan Kurir oleh Admin. Termasuk menonaktifkan kurir (tidak bisa jika bawa paket) dan reset password kurir (wajib ganti saat login berikutnya). *(Butir 9 & 12)*

## 📊 Fase 3: Hak Akses & Dashboard Manajer
Fokus pada keamanan role (Manajer vs Admin) dan pelaporan.
- **Tugas 1 (Proteksi Role):** Middleware untuk membatasi akses menu Tarif dan Laporan HANYA untuk role Manajer. *(Butir 9)*
- **Tugas 2 (Manajemen Tarif):** Form Manajer mengubah tarif per kg per zona. **Penting:** Tarif yang diubah tidak boleh mengubah ongkir pada data paket lama (historis). *(Butir 2 & 9)*
- **Tugas 3 (Laporan Manajer):** Membuat 3 jenis laporan *(Butir 9)*:
  1. Laporan Pengiriman (Jumlah paket masuk berdasarkan tanggal masuk, dikelompokkan per status).
  2. Laporan Pendapatan (Total ongkir & biaya COD per zona berdasarkan tanggal masuk).
  3. Laporan Rekap COD per Kurir (Total belum disetor vs sudah disetor).

## 📱 Fase 4: REST API (Untuk APK Android Kurir)
Membangun backend untuk aplikasi mobile kurir.
- **Tugas 1 (API Auth):** Endpoint login menggunakan kode kurir (KUR-01) dan password. Deteksi login pertama untuk paksa ganti password. *(Butir 12)*
- **Tugas 2 (API Daftar Tugas):** Endpoint GET paket berstatus *Dikirim* khusus untuk kurir yang sedang login. *(Butir 13)*
- **Tugas 3 (API Update Status):** Endpoint POST untuk kurir update status paket menjadi *Terkirim* atau *Gagal Kirim* (wajib kirim alasan/catatan). *(Butir 13)*
- **Tugas 4 (API Info COD):** Endpoint GET untuk melihat total nilai COD yang belum disetor dari paket yang sudah *Terkirim*. *(Butir 14)*

## 🚀 Fase 5: Integrasi & Impor Data (Finishing)
Fokus pada pengolahan data eksternal dan perapihan awal.
- **Tugas 1 (Integrasi Pusat Wilayah):** Integrasi API Klien (Pusat Wilayah) saat input paket. Jika API mati/kota tidak dikenali, aktifkan fallback input zona secara manual. *(Butir 11)*
- **Tugas 2 (Impor Data CSV):** Script untuk impor `pelanggan.csv` dan `paket_historis.csv`. Logika pembersihan:
  - Gabungkan resi ganda menjadi satu.
  - Paket tanpa berat ditandai "perlu verifikasi".
  - Standarisasi/perapihan format nomor telepon. *(Butir 10)*