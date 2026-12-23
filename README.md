<h1 align="center">Mading Online</h1>

<p align="center">
  Papan pengumuman dan galeri karya mahasiswa<br>
  Program Studi Teknologi Informasi · Universitas Lambung Mangkurat
</p>

<p align="center">
  <a href="#mulai-cepat">Mulai cepat</a> ·
  <a href="#akun-demo">Akun demo</a> ·
  <a href="#terbitkan-karya-pertama">Terbitkan karya pertama</a> ·
  <a href="#pengembangan">Pengembangan</a> ·
  <a href="#dokumentasi">Dokumentasi</a>
</p>

<p align="center">
  <img src="docs/images/antrean-moderasi.jpg" width="76%" alt="Antrean moderasi di desktop. Dosen dapat meninjau isi karya, menulis catatan, dan memilih keputusan.">
  <img src="docs/images/beranda-ponsel.jpg" width="22%" alt="Beranda di ponsel dengan pengumuman magang yang disematkan dan menu Cari serta Arsip.">
</p>

Mahasiswa dapat mencari lowongan magang, memeriksa jadwal ujian, dan menelusuri arsip per semester. Dosen dan admin dapat langsung menerbitkan informasi resmi. Saat mahasiswa mengajukan karya, moderator meninjaunya dan penulis menerima notifikasi hasilnya.

## Mulai cepat

Gunakan **PHP 8.x (minimal 8.4.1)**, **Composer 2**, dan **SQLite** dengan ekstensi `pdo_sqlite`. Aset di [`public/build`](public/build) sudah siap dipakai. Node.js hanya diperlukan untuk membangun ulang aset atau menjalankan pengujian antarmuka.

Untuk instalasi baru, buka terminal di folder yang berisi `artisan`.

```sh
composer install
composer check-platform-reqs
php tools/init-demo.php
```

[Skrip inisialisasi](tools/init-demo.php) mempertahankan kunci aplikasi yang sudah terisi. Sebelum melanjutkan, pastikan `.env` menunjuk ke database uji kosong. Jalankan `db:seed` sekali untuk mengisi data contoh.

```sh
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1
```

Buka [127.0.0.1:8000](http://127.0.0.1:8000). Jika demo sudah terpasang dan data uji sudah tersedia, cukup jalankan `php artisan serve --host=127.0.0.1`.

> **Status prototipe.** Demo menggunakan data fiktif. SSO kampus belum aktif dan email hanya tercatat di log lokal dengan konfigurasi bawaan. Uji penerimaan pengguna (UAT) masih menunggu pelaksanaan.

## Akun demo

Masuk secara manual menggunakan email kampus dan kata sandi yang ditetapkan oleh [seeder](database/seeders/DatabaseSeeder.php) *(tombol isi cepat peran pada halaman masuk telah dihapus sesuai arahan dosen untuk kebutuhan pengujian realistis)*.

| Peran | Email demo | Coba setelah masuk |
| --- | --- | --- |
| Mahasiswa (10 akun) | `mhs01@mhs.ulm.ac.id` s.d. `mhs10@mhs.ulm.ac.id` | Cari `magang`, uji notifikasi per pengguna vs broadcast, atau buka arsip **Genap 2025/2026**. |
| Dosen (3 akun) | `dosen1@ulm.ac.id`, `dosen2@ulm.ac.id`, `dosen3@ulm.ac.id` | Tinjau karya di menu **Moderasi** dan uji notifikasi hasil moderasi. |
| Admin prodi (2 akun) | `admin.prodi@ulm.ac.id`, `admin2@ulm.ac.id` | Terbitkan pengumuman broadcast, buka **Dashboard**, dan ekspor publikasi ke CSV. |

<details>
<summary>Sandi demo lokal dan akun nonaktif</summary>

Sandi untuk akun uji di atas adalah `password123`. Gunakan hanya pada database demo terisolasi.

Akun `nonaktif@mhs.ulm.ac.id` sengaja dinonaktifkan untuk menguji penolakan akses (TC-01).

</details>

## Terbitkan karya pertama

Gunakan dua profil peramban agar sesi mahasiswa dan dosen tetap terpisah.

1. **Mahasiswa** — Pilih **Ajukan**. Beri judul *Peta titik banjir Banjarmasin*, pilih kategori **Karya Mahasiswa** dan jenis **Karya**, lalu tulis deskripsi minimal 10 karakter. Pilih **Ajukan Moderasi** dan periksa status **Menunggu Moderasi**.
2. **Dosen** — Buka **Moderasi**, pilih judul yang sama, lalu klik **Setujui & Terbitkan**.
3. **Mahasiswa** — Buka notifikasi **Postingan Anda Disetujui**. Cari `titik banjir` di beranda untuk memastikan karya bisa ditemukan.

Untuk mencoba alur revisi, pilih **Minta Revisi** pada pengajuan lain dan tulis alasan minimal 10 karakter. Karya kembali ke **Draf** agar penulis bisa memperbaiki dan mengajukannya lagi.

## Pengembangan

[Laravel 13](composer.json) menangani autentikasi, moderasi, dan akses data. Antarmuka menggunakan [Blade](resources/views), Tailwind CSS, dan Alpine.js. Dasbor admin menggunakan Chart.js. Tanggal publikasi dan filter laporan mengikuti WITA, sementara basis data menyimpan waktu dalam UTC.

| Tujuan | Perintah |
| --- | --- |
| Uji aplikasi dengan PHPUnit | `php artisan test --testdox` |
| Uji logika antarmuka dengan Node.js | `node --test tests/ui/demo.test.mjs` |
| Lihat jadwal pemeliharaan dan ringkasan email | `php artisan schedule:list` |
| Jalankan penjadwal di terminal terpisah | `php artisan schedule:work` |

<details>
<summary>Membangun ulang aset tampilan</summary>

Gunakan Node.js 22.12 atau lebih baru, atau 20.x mulai 20.19, sesuai [persyaratan Vite](package-lock.json). Saat mengubah CSS atau JavaScript, jalankan kedua perintah ini di terminal terpisah dari server Laravel.

```sh
npm ci
npm run dev
```

Setelah selesai, hentikan server Vite dan jalankan `npm run build`. Pastikan `public/build/manifest.json` menunjuk ke berkas hasil build yang tersedia.

</details>

## Dokumentasi

- [Panduan akun uji & target notifikasi](docs/AKUN_UJI_DAN_NOTIFIKASI.md) — daftar 16 akun multi-peran, aturan broadcast vs pengguna tertentu, dan skenario demo 2 browser.
- [Panduan pengguna](docs/PANDUAN_PENGGUNA.md) — pencarian, lampiran, moderasi, dan ekspor CSV.
- [Dokumentasi teknis](docs/DOKUMENTASI_TEKNIS.md) — arsitektur, konfigurasi, pencadangan, dan pemulihan.
- [Catatan revisi](docs/CATATAN_REVISI.md) — perubahan, cakupan pengujian, dan langkah uji ulang.
- [Formulir UAT dan serah terima](docs/FORM_UAT_DAN_HANDOVER.md) — skenario validasi pengguna dan daftar periksa penerimaan.

## Tim

Proyek UAS Manajemen Proyek Teknologi Informasi · Kelompok 3 · Fakultas Teknik ULM · 2026

| Anggota | Tanggung jawab |
| --- | --- |
| Muhammad Azma Al Faqih | Manajemen proyek dan analisis bisnis |
| Muhammad Dzul Fathi Ahyan | Backend |
| Sebastian Abe Santoso | Frontend dan UI/UX |
| Muhammad Nafis Putra | Pengujian dan keamanan |
| Nazwa Amanda | Rilis dan dokumentasi |
