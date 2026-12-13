# Integration Testing — Sprint 4 NEXUS Time

**Proyek:** NEXUS Time  
**Kelompok:** Kelompok 5  
**Rilis:** Product Release 3  

## Skenario & Log Pengujian Integrasi
| ID Uji | Modul Terintegrasi | Skenario Pengujian | Hasil Aktual | Status | Catatan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| IT-NT-01 | Akses Halaman Admin (`admin.html`) | Membuka dan memverifikasi akses masuk ke `admin.html` | Gagal masuk pada uji awal, lalu berhasil setelah perbaikan | **Passed** | Terkait **BUG-NT-01** |
| IT-NT-02 | Autentikasi Admin (`admin.html` & `setup_admin_lengkap.sql`) | Login menggunakan akun admin valid dan uji akun tidak valid | Login admin valid masuk ke dashboard; akun tidak valid ditolak | **Passed** | Terverifikasi |
| IT-NT-03 | Sinkronisasi Data (`index.html` -> `supabase-api.js` -> `admin.html`) | Input data di `index.html` lalu cek pembaruan di `admin.html` | Data tersimpan di Supabase dan muncul di `admin.html` | **Passed** | Terverifikasi |
| IT-NT-04 | Pembaruan Data Admin (`admin.html` & `supabase.sql`) | Mengubah status data di `admin.html` lalu refresh halaman | Perubahan tersimpan dan tetap tampil setelah refresh | **Passed** | Terverifikasi |
| IT-NT-05 | Penanganan Sesi Admin | Mengakses `admin.html` tanpa sesi aktif / setelah logout | Akses dashboard diblokir dan diarahkan ke login admin | **Passed** | Terverifikasi |