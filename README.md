# Sistem Informasi Logistik dan Manajemen Retur Barang - DC Cakung

Aplikasi web manajemen operasional logistik, pencatatan transaksi penjualan, verifikasi pengajuan retur, serta pengelolaan pencairan dana refund untuk Distribution Center (DC) Cakung. Proyek ini disusun untuk memenuhi Ujian Akhir Semester (UAS) mata kuliah Basis Data Lanjut.

## Informasi Akademik

- Institusi: Universitas Pembangunan Nasional "Veteran" Jakarta
- Fakultas / Program Studi: Fakultas Ilmu Komputer / S1 Sains Data
- Mata Kuliah: Basis Data Lanjut (SDT124305 / 3 SKS)
- Semester / Tahun Akademik: Ganjil TA. 2026/2027
- Dosen Pengampu: Nindy Irzavika, S.Si., M.T.
- Nama Basis Data: db_logistik_cakung

## Anggota Kelompok 1

1. Ivan Fransiscus - Manajemen Retur dan Pencairan Refund (retur.php, refund.php)
2. Aulia Adzkia - Koneksi Pusat, Manajemen Hak Akses, dan Transaksi Atomik (koneksi.php, login.php, logout.php, setup_user.sql, transaksi.php)
3. Misya Adina - Dashboard Analitik dan Laporan (index.php)
4. Ananda Darryl - Katalog Produk, Pencarian Terindeks, dan Stored Function (produk.php)
5. Nayshilla Nesvy - Master Data Pelanggan, Petugas, dan Navigasi (pelanggan.php, petugas.php, navbar.php)

## Teknologi yang Digunakan

- Bahasa Pemrograman: PHP Native (PHP 8.2 melalui XAMPP)
- Sistem Manajemen Basis Data: MySQL / MariaDB (InnoDB)
- Antarmuka Pengguna: HTML5 dan Bootstrap 5.3.3 (CDN)
- Ekstensi Koneksi: MySQLi

## Implementasi Milestone 1 hingga Milestone 4

Aplikasi ini terhubung langsung ke basis data db_logistik_cakung dan menjalankan seluruh objek basis data yang telah dirancang:

### Milestone 1 - Perancangan Basis Data dan Normalisasi 3NF
- Mencakup 8 tabel operasional utama yang saling berelasi menggunakan Foreign Key: pelanggan, produk, petugas, transaksi, detail_transaksi, pengajuan_retur, detail_retur, dan refund.
- Dilengkapi fitur pengelolaan data (CRUD) melalui antarmuka web.

### Milestone 2 - Query Analitik dan View
- Penerapan kueri JOIN multi-tabel untuk laporan penjualan lengkap serta riwayat retur dan refund.
- Penerapan Subquery (pelanggan dengan total belanja di atas rata-rata dan produk paling sering diretur) serta Common Table Expression (CTE) dengan fungsi jendela DENSE_RANK untuk pemeringkatan performa retur per kategori dan dampak finansial per produk.
- Penerapan 2 objek VIEW pada halaman dashboard, yaitu view_laporan_retur_harian dan view_stok_kritis.

### Milestone 3 - Stored Routine, Trigger, dan Indexing
- 3 Stored Procedure: TambahTransaksi (IN), UpdateStatusRetur (IN), dan TotalRefundPetugas (IN dan OUT).
- 3 Stored Function: hitung_total_transaksi, total_stok_terjual, dan hitung_diskon_logistik.
- 4 Trigger (BEFORE dan AFTER): trg_before_insert_detail_transaksi (validasi kecukupan stok dan pengisian harga otomatis), trg_after_insert_detail_transaksi (pengurangan stok dan akumulasi total bayar otomatis), trg_before_insert_detail_retur (validasi barang dan batas maksimum kuantitas retur), serta trg_after_update_status_retur (restock otomatis untuk barang berkondisi Salah Kirim saat retur disetujui).
- 5 Index (Single-Column dan Composite): idx_produk_nama, idx_produk_kategori_stok, idx_transaksi_tanggal, idx_transaksi_status_pelanggan, dan idx_retur_status_tanggal.

### Milestone 4 - Transaksi Atomik, Keamanan Hak Akses, dan Event Scheduler
- Transaksi Atomik: Penerapan START TRANSACTION, COMMIT, dan ROLLBACK pada pencatatan pesanan serta pemrosesan retur dan refund agar perubahan data bersifat all-or-nothing.
- Keamanan dan Manajemen Hak Akses (GRANT dan REVOKE): Autentikasi web terhubung langsung ke akun MySQL sesuai peran operasional (Admin, Kasir/Finance, dan Viewer/Gudang) sehingga pembatasan izin berlaku nyata pada tingkat server basis data.
- 2 Event Scheduler beserta tabel pendukungnya: evt_rekap_retur_harian (rekap harian setiap pukul 23:59 ke tabel rekap_retur_harian) dan evt_arsip_retur_lama (pengarsipan pengajuan retur berusia lebih dari 30 hari ke tabel arsip_pengajuan_retur).

## Struktur Berkas Proyek

```text
Project-BDL-Group1/
├── db_logistik_cakung.sql   # Ekspor penuh basis data (tabel, data, view, routine, trigger, index, event)
├── setup_user.sql           # Skrip pembuatan akun pengguna MySQL dan hak akses (GRANT)
├── koneksi.php              # Koneksi pusat MySQLi berbasis sesi peran pengguna
├── login.php                # Halaman autentikasi pengguna
├── logout.php               # Penghapusan sesi login
├── navbar.php               # Komponen navigasi utama
├── index.php                # Dashboard analitik (VIEW dan CTE)
├── produk.php               # Katalog produk, pencarian terindeks, dan Stored Function
├── pelanggan.php            # Manajemen data pelanggan
├── petugas.php              # Manajemen data petugas
├── transaksi.php            # Pencatatan transaksi atomik dan detail pesanan
├── retur.php                # Pengajuan dan verifikasi retur (Stored Procedure dan Trigger)
└── refund.php               # Pengelolaan pencairan dana refund dan rekap per petugas
```

## Panduan Instalasi dan Menjalankan Aplikasi

1. Pastikan XAMPP (Apache dan MySQL/MariaDB) sudah terpasang dan berjalan.
2. Clone repository ini ke dalam direktori htdocs XAMPP:

```bash
cd C:\xampp\htdocs
git clone https://github.com/ivanfransiscuss/Project-BDL-Group1.git
```

3. Buka phpMyAdmin melalui browser pada alamat http://localhost/phpmyadmin.
4. Jika sudah memiliki basis data db_logistik_cakung versi lama, hapus terlebih dahulu melalui tab Operations lalu pilih Drop the database agar tidak terjadi konflik Foreign Key saat impor.
5. Impor basis data utama:
   - Pada halaman utama phpMyAdmin, buka tab Import.
   - Pilih file db_logistik_cakung.sql dari folder Project-BDL-Group1, lalu klik Import.
6. Impor konfigurasi hak akses pengguna:
   - Kembali ke tab Import pada halaman utama phpMyAdmin.
   - Pilih file setup_user.sql dari folder Project-BDL-Group1, lalu klik Import.
7. Akses aplikasi melalui browser pada alamat:

```text
http://localhost/Project-BDL-Group1/login.php
```

## Akun Pengujian Hak Akses

Aplikasi menerapkan pembatasan otorisasi langsung menggunakan kredensial MySQL yang dibuat melalui setup_user.sql:

| Peran Aplikasi | Username MySQL | Password | Hak Akses Basis Data |
| :--- | :--- | :--- | :--- |
| Admin | admin_logistik | Admin123! | ALL PRIVILEGES pada db_logistik_cakung |
| Kasir / Finance | kasir_finance | Kasir123! | SELECT, INSERT, UPDATE, EXECUTE |
| Viewer / Gudang | viewer_gudang | Viewer123! | SELECT, EXECUTE |