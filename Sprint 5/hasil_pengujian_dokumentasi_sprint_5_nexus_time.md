# Hasil Pengujian & Dokumentasi Sprint 5 — NEXUS Time

**Proyek:** NEXUS Time

**Kelompok:** Kelompok 5

**Tahap:** Sprint 5 — Final Testing & Deployment Preparation (**Final Product Release**)

## 1. Ringkasan Sprint 5 & Tautan Artefak Final

Sprint 5 berfokus pada finalisasi pengembangan aplikasi **NEXUS Time** menuju **Final Product Release**, mencakup pengujian akhir secara menyeluruh (*Final Testing*), penyelesaian kendala minor (*Bug Fixing*), publikasi aplikasi (*Deployment*), serta penyusunan panduan pengguna (*User Manual*) dan dokumentasi teknis (*Project Documentation*).

### Tautan Proyek Final

* **Repository GitHub Final:** `[Masukkan Tautan GitHub Kelompok 5]`

* **Tautan Aplikasi (Deployment Live):** `[Masukkan Tautan Deployment Live]`

* **Tautan Desain UI/UX (Figma):** `[Masukkan Tautan Figma Kelompok 5]`

## 2. Hasil Pengujian Akhir (Final Testing Report)

Pengujian akhir dilakukan pada versi **Final Product Release** menggunakan metode **Black-Box Testing** (fungsionalitas antarmuka pengguna & panel admin) dan **White-Box Testing** (alur logika kode, validasi sesi, serta integrasi API Supabase).

### A. Pengujian Black-Box (End-to-End)

| ID Uji | Fitur / Halaman | Skenario Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status | 
| ----- | ----- | ----- | ----- | ----- | ----- | 
| FT-BB-01 | Halaman Utama (`index.html`) | Mengakses URL aplikasi NEXUS Time hasil deployment | Halaman utama tampil lengkap, responsif, dan seluruh elemen berjalan normal | Halaman tampil lengkap dan responsif | **Passed** | 
| FT-BB-02 | Pemesanan / Input Data (`index.html`) | Mengisi dan mengirimkan form layanan dengan data lengkap | Data tersimpan ke database Supabase dan muncul notifikasi sukses | Data tersimpan dan notifikasi tampil | **Passed** | 
| FT-BB-03 | Validasi Form (`index.html`) | Mengirimkan form dengan kolom wajib yang kosong | Sistem menolak pengiriman dan menampilkan pesan peringatan | Sistem menahan submit & memberi peringatan | **Passed** | 
| FT-BB-04 | Autentikasi Admin (`admin.html`) | Masuk ke panel admin menggunakan kredensial admin yang valid | Berhasil masuk ke dashboard admin tanpa hambatan | Berhasil masuk ke dashboard admin | **Passed** | 
| FT-BB-05 | Keamanan Akses (`admin.html`) | Mencoba masuk menggunakan kredensial salah atau tanpa sesi login | Sistem menolak akses dan menahan pengguna di halaman login | Akses ditolak dengan aman | **Passed** | 
| FT-BB-06 | Pengelolaan & Pembaruan Data (`admin.html`) | Admin melihat data masuk dan mengubah status layanan | Status terbarui di Supabase dan tetap bertahan saat halaman di-refresh | Status tersimpan permanen di database | **Passed** | 

### B. Pengujian White-Box (Logika & Integrasi)

| ID Uji | Komponen Kode | Jalur Logika yang Diuji | Hasil Evaluasi | Status | 
| ----- | ----- | ----- | ----- | ----- | 
| FT-WB-01 | `config.js` & `supabase-api.js` | Inisialisasi klien Supabase dan penanganan error jaringan/query | Klien terinisialisasi dengan benar dan error ditangani melalui blok `try-catch` | **Passed** | 
| FT-WB-02 | `admin.html` & `supabase-api.js` | Percabangan pengecekan sesi dan status *role* admin saat memuat halaman | Sesi admin valid merender dashboard; sesi tidak valid mengalihkan ke form login | **Passed** | 
| FT-WB-03 | `supabase.sql` & `setup_admin_lengkap.sql` | Kesesuaian relasi tabel dan kebijakan *Row Level Security* (RLS) | Operasi baca, tambah, dan ubah data berjalan sesuai hak akses masing-masing peran | **Passed** | 

**Kesimpulan Pengujian:** Seluruh skenario pengujian akhir (**FT-BB-01** s.d. **FT-WB-03**) memperoleh status **Passed** (tingkat kelulusan 100%).

## 3. Bug Fixing Report

| ID Bug | Nama Bug | Modul / File Terkait | Tingkat Keparahan | Status | 
| ----- | ----- | ----- | ----- | ----- | 
| BUG-NT-01 | Gagal Masuk ke Halaman Admin (`admin.html`) *(Verifikasi Lintas Sprint)* | `admin.html`, `supabase-api.js`, `config.js`, `setup_admin_lengkap.sql` | Critical | Verified Fixed | 
| BUG-NT-02 | Pesan Umpan Balik & Indikator Loading Kurang Jelas Saat Proses Request | `index.html`, `admin.html` | Minor | Fixed & Verified | 

### Detail Perbaikan Sprint 5 — BUG-NT-02

* **Deskripsi Masalah:** Saat pengguna mengirim data atau admin melakukan login pada kondisi koneksi lambat, tampilan belum memberikan indikator proses yang jelas sehingga berpotensi memicu pengiriman ganda (*double submit*).

* **Solusi & Perbaikan:** Menambahkan indikator *loading state* saat tombol aksi ditekan serta memperjelas pesan notifikasi sukses maupun gagal pada `index.html` dan `admin.html`.

## 4. User Manual (Panduan Penggunaan Aplikasi)

### A. Panduan untuk Pengguna (User)

1. **Membuka Aplikasi:** Buka peramban (*browser*) dan akses tautan aplikasi **NEXUS Time** (`[Masukkan Tautan Deployment Live]`).

2. **Melakukan Pemesanan / Pengajuan Layanan:**

   * Tinjau layanan atau slot jadwal yang tersedia pada halaman utama (`index.html`).

   * Pilih layanan dan waktu yang diinginkan, lalu lengkapi formulir data diri serta kebutuhan pada kolom yang tersedia.

   * Klik tombol **Kirim / Pesan** dan tunggu hingga muncul notifikasi konfirmasi bahwa data berhasil dicatat.

### B. Panduan untuk Administrator (Admin)

1. **Login ke Panel Admin:** Buka tautan `[Masukkan Tautan Deployment Live]/admin.html`, masukkan kredensial akun admin yang terdaftar, lalu klik **Masuk / Login**.

2. **Mengelola Data Pengguna:** Pantau daftar data/pesanan yang masuk pada dashboard `admin.html`, lalu perbarui status pemrosesan (misalnya: *Menunggu*, *Diproses*, atau *Selesai*) sesuai tindak lanjut layanan.

3. **Logout:** Klik tombol **Logout / Keluar** setelah selesai mengelola data untuk mengakhiri sesi dengan aman.

## 5. Project Documentation & Progres Keseluruhan

### A. Arsitektur & Struktur Teknis Sistem

1. **Front-End (`Sprint 3/front end/`):**

   * `index.html`: Antarmuka utama pengguna untuk melihat layanan dan melakukan input pemesanan/jadwal.

   * `admin.html`: Panel kontrol admin untuk autentikasi, pemantauan data masuk, dan pembaruan status.

   * `config.js`: Konfigurasi `SUPABASE_URL` dan `SUPABASE_ANON_KEY` untuk koneksi ke layanan Supabase.

   * `supabase-api.js`: Modul JavaScript untuk komunikasi data (CRUD & autentikasi) antara antarmuka klien dan Supabase.

2. **Database & Backend Setup (`Sprint 3/database/` & `Sprint 3/back end/`):**

   * `supabase.sql`: Skrip pembentukan skema tabel utama dan relasi basis data.

   * `setup_admin_lengkap.sql`: Skrip konfigurasi hak akses admin dan kebijakan *Row Level Security* (RLS).

### B. Prosedur Deployment

1. Jalankan `supabase.sql` dan `setup_admin_lengkap.sql` pada *SQL Editor* proyek Supabase.

2. Pastikan kredensial koneksi pada `config.js` sesuai dengan proyek Supabase aktif.

3. Publikasikan berkas pada direktori `Sprint 3/front end/` melalui layanan *web hosting* statis (GitHub Pages, Vercel, atau Netlify).

### C. Rekapitulasi Progres Sprint 1 – Sprint 5

* **Sprint 1:** Perancangan *Project Overview*, *Function Point*, arsitektur sistem, ERD, *flowchart*, dan *wireframe* NEXUS Time.

* **Sprint 2:** Pemodelan sistem (*Use Case Diagram*, *Class Diagram*, *Context & System Analysis*, dan 5 skenario *Sequence Diagram*).

* **Sprint 3:** Implementasi antarmuka (`index.html`, `admin.html`), integrasi API (`supabase-api.js`), serta skema database (`supabase.sql`, `setup_admin_lengkap.sql`).

* **Sprint 4:** Integrasi modul menyeluruh (**Product Release 3**), eksekusi *integration testing*, *user feedback*, dan perbaikan bug gagal masuk halaman admin (**BUG-NT-01**).

* **Sprint 5:** *Final testing* (Black-Box & White-Box), *bug fixing* akhir (**BUG-NT-02**), *deployment*, *user manual*, dan dokumentasi final (**Final Product Release**).