# Aplikasi Mading Online — Program Studi Teknologi Informasi FT ULM

Proyek UAS Mata Kuliah **Manajemen Proyek Teknologi Informasi (MPTI)** — **Kelompok 3** (Prodi S1 Teknologi Informasi, Fakultas Teknik, Universitas Lambung Mangkurat).

## Fitur Utama (6 Modul MVP)
1. **Autentikasi & RBAC (`B2`)**: Login domain kampus (`@ulm.ac.id` & `@mhs.ulm.ac.id`), Adapter SSO dengan *fallback* login lokal (`CR-02`), rate limiting 5×/menit, dan manajemen 3 peran (Admin Prodi, Dosen, Mahasiswa).
2. **Posting & Arsip Otomatis (`B3`)**: Pengumuman resmi langsung terbit (`RB-03`), pengajuan karya mahasiswa melalui moderasi (`RB-02`), sematan maks. 3 postingan (`RB-08`), lampiran tervalidasi MIME & ukuran (`RB-06`), dan penjadwal `DailyMaintenance` (`RB-09`).
3. **Kategori, Tag & Pencarian (`B4`)**: 6 kategori resmi, maks. 5 tag (`RB-05`), dan pencarian kata kunci + filter kategori/rentang tanggal.
4. **Moderasi & Laporan Konten (`B5`)**: Antrean *Master-Detail* dengan *row-level locking* (`SELECT ... FOR UPDATE`), alasan wajib ≥ 10 karakter (`RB-04`), dan auto-hide saat 3 laporan unik (`RB-10`).
5. **Interaksi & Notifikasi (`B6`)**: Toggle like (`RB-07`), komentar publik, notifikasi in-app, serta email penting via *Mail Adapter* (Mailpit/Log di lokal).
6. **Dashboard Analitik & Ekspor CSV (`B7`)**: 4 KPI SMART (Adopsi `T2`, Postingan/Minggu `T4`, Median Waktu Baca `T3`, Laporan Terbuka), grafik Chart.js, dan unduh laporan CSV.

## Cara Menjalankan di Lokal
```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

## Akun Uji Dummy (Tanpa Data Pribadi Asli)
Kata sandi semua akun uji: `password123`
- **Admin Prodi**: `admin.prodi@ulm.ac.id`
- **Dosen Moderator**: `dosen1@ulm.ac.id`
- **Mahasiswa**: `mhs01@mhs.ulm.ac.id`
- **Akun Nonaktif (Uji TC-01)**: `nonaktif@mhs.ulm.ac.id`

## Menjalankan Pengujian Otomatis (12 Test Case)
```powershell
php artisan test
```
