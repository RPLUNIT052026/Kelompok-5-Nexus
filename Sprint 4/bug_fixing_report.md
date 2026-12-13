# Bug Fixing Report — Sprint 4 (NEXUS Time)

## BUG-SP4-01: Gagal Masuk ke Halaman Admin (`admin.html`)
- **Severity:** Critical
- **Priority:** High
- **Status:** Fixed & Verified
- **Komponen Terdampak:**
  - `Sprint 3/front end/admin.html`
  - `Sprint 3/front end/supabase-api.js`
  - `Sprint 3/front end/config.js`
  - `Sprint 3/back end/setup_admin_lengkap.sql`
- **Deskripsi Masalah:**
  Pada tahap pengujian integrasi awal Sprint 4, pengguna/administrator tidak dapat masuk ke halaman admin (`admin.html`). Setelah memasukkan kredensial atau mengakses rute halaman admin, proses verifikasi gagal sehingga dashboard admin tidak dapat dibuka.
- **Langkah Reproduksi:**
  1. Jalankan aplikasi NEXUS Time dan buka halaman admin (`admin.html`).
  2. Masukkan kredensial akun admin yang telah disiapkan.
  3. Klik tombol masuk / verifikasi akses.
  4. **Hasil Sebelum Perbaikan:** Halaman gagal masuk ke dashboard admin dan tetap tertahan di halaman autentikasi / akses ditolak.
- **Analisis Penyebab (Root Cause):**
  1. Ketidaksesuaian pengecekan sesi autentikasi dan verifikasi data admin antara logika di `admin.html` dengan pemanggilan fungsi pada `supabase-api.js`.
  2. Kebijakan akses tabel (*Row Level Security* / RLS) dan pencocokan identitas admin pada `setup_admin_lengkap.sql` belum selaras dengan alur pembacaan status admin saat login di sisi klien (`config.js`).
- **Tindakan Perbaikan (Resolution):**
  1. Memperbaiki alur pengecekan sesi dan fungsi verifikasi akun admin di `supabase-api.js` serta penanganan state login di `admin.html`.
  2. Menyelaraskan konfigurasi inisialisasi klien di `config.js` serta aturan akses/data admin pada `setup_admin_lengkap.sql` agar pembacaan status admin berjalan valid saat proses login.
  3. Melakukan pengujian regresi pada `TC-INT-01` dan `TC-INT-02` hingga login dan akses dashboard `admin.html` berhasil 100%.