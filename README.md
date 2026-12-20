# Mading Online · TI FT ULM

Prototipe lokal untuk UAS Manajemen Proyek Teknologi Informasi, Kelompok 3. Revisi dari sumber kode 19 Desember 2026 (`ee8eb41`). Proses utama menghubungkan pengajuan mahasiswa, peninjauan dosen, penerbitan dan notifikasi.

## Menjalankan salinan demo baru

Gunakan PHP 8.4.1 atau versi 8.x yang lebih baru, Composer 2, SQLite dan ekstensi PHP yang sesuai dengan `composer.lock`. Jalankan dari direktori yang berisi `artisan`. Instalasi pertama memerlukan koneksi internet. Aset tampilan sudah tersedia di `public/build`.

```powershell
php -v
composer install
composer check-platform-reqs
php tools/init-demo.php
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1
```

Buka [Mading Online](http://127.0.0.1:8000). Aplikasi memakai akun uji yang sama dengan versi tim. Tombol peran mengisi email saja. Gunakan akun ini hanya pada data dummy di lingkungan uji terisolasi.

`tools/init-demo.php` menyiapkan berkas yang belum ada. Kunci aplikasi yang sudah terisi dipertahankan. Periksa tujuan database sebelum migrasi. Seeder hanya untuk data uji baru. Bila database sudah berisi akun, lewati migrasi dan seeding untuk menjalankan demo yang sudah disiapkan. Gunakan login lama di database itu.

## Akun Uji Dummy (Tanpa Data Pribadi Asli)
Kata sandi semua akun uji: `password123`
- **Admin Prodi**: `admin.prodi@ulm.ac.id`
- **Dosen Moderator**: `dosen1@ulm.ac.id`
- **Mahasiswa**: `mhs01@mhs.ulm.ac.id`
- **Akun Nonaktif (Uji `TC-01`)**: `nonaktif@mhs.ulm.ac.id`

## Demo di kelas

1. Sebelum menampilkan layar, buka dua profil peramban terpisah. Masuk sebagai **Mahasiswa** di profil pertama dan **Dosen** di profil kedua. Tombol peran hanya mengisi alamat email.
2. Ajukan karya dengan judul unik, kategori Karya Mahasiswa, satu tag dan satu gambar dummy. Perlihatkan status menunggu.
3. Buka **Moderasi** di profil dosen. Pilih judul yang sama dan setujui.
4. Kembali ke profil mahasiswa. Cocokkan judul pada notifikasi, beranda dan pencarian.

SSO kampus belum aktif. Dalam pengaturan demo, email tercatat di log lokal. Hindari menampilkan terminal, konfigurasi, log dan tautan pengaturan ulang sandi kepada penonton.

## Pengujian

```powershell
php artisan test --testdox
node --test tests/ui/demo.test.mjs
```

Kode revisi memuat 49 metode PHPUnit dan 9 pemeriksaan Node. Hasil 44 pengujian dan 326 pemeriksaan pada laporan 19 Desember berasal dari versi sebelumnya dengan dependensi berbeda. Catat hasil versi ini setelah dijalankan. UAT bersama pengguna masih belum dilakukan.

## Tim dan dokumentasi

| Anggota | Tanggung jawab |
| --- | --- |
| Muhammad Azma Al Faqih | Manajemen proyek dan analisis bisnis |
| Muhammad Dzul Fathi Ahyan | Backend |
| Sebastian Abe Santoso | Frontend dan UI/UX |
| Muhammad Nafis Putra | QA dan keamanan |
| Nazwa Amanda | Rilis dan dokumentasi |

- [Panduan pengguna](docs/PANDUAN_PENGGUNA.md)
- [Instalasi, pengujian dan pemulihan](docs/DOKUMENTASI_TEKNIS.md)
- [Perubahan dan pengujian ulang](docs/CATATAN_REVISI.md)
- [Formulir UAT dan serah terima](docs/FORM_UAT_DAN_HANDOVER.md)
