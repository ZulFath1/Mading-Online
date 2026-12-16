# Aplikasi Mading Online — Program Studi Teknologi Informasi FT ULM

Proyek Akhir (UAS) Mata Kuliah **Manajemen Proyek Teknologi Informasi (MPTI)** — **Kelompok 3**  
Program Studi S1 Teknologi Informasi, Fakultas Teknik, Universitas Lambung Mangkurat (Desember 2026).

**Versi Rilis**: `v1.1.0-uas` | **Stack**: Laravel 13 (`v13.46.0`), PHP 8.5+, Blade, Tailwind CSS v4, Alpine.js, Chart.js, SQLite / MySQL 8 | **Pengujian**: 37/37 Automated Tests Lulus (306 Assertions) | **Code Style**: PSR-12 (Laravel Pint Passed)

---

## Anggota Kelompok 3
| No | Nama | NIM | Peran |
| :-: | :--- | :--- | :--- |
| 1 | Muhammad Azma Al Faqih | 2410817110008 | Project Manager & Business Analyst |
| 2 | Muhammad Dzul Fathi Ahyan | 2410817210011 | Lead Backend Engineer |
| 3 | Sebastian Abe Santoso | 2410817210002 | Frontend Engineer & UI/UX |
| 4 | Muhammad Nafis Putra | 2410817210021 | QA Engineer & Security Tester |
| 5 | Nazwa Amanda | 2410817320015 | DevOps & Technical Writer |

---

## Fitur Utama (6 Modul MVP — 11 FR & 21 Use Case)
1. **Autentikasi, Reset Sandi & RBAC (`B2` — `FR-01`, `FR-02`)**:
   - Login khusus domain kampus (`@ulm.ac.id` & `@mhs.ulm.ac.id` — `RB-01`), Adapter SSO dengan *fallback* login lokal (`CR-02`), reset kata sandi (`UC-02`), halaman **Profil & Preferensi `email_digest`**, serta **Kebijakan Privasi UU PDP (`NFR-04`)**.
   - Manajemen 3 peran (**Admin Prodi**, **Dosen Moderator**, **Mahasiswa**) dan proteksi akun nonaktif.
2. **Posting, Lampiran Aman & Arsip Otomatis (`B3` — `FR-03`, `FR-04`, `FR-08`)**:
   - Pengumuman dosen/admin langsung terbit (`RB-03`), pengajuan karya mahasiswa melalui moderasi (`RB-02`), sematan maks. 3 postingan (`RB-08`), pratinjau gambar *lazy-load*, hapus lampiran saat edit, serta penjadwal harian `mading:daily-maintenance` (`00:05`) dan `mading:send-daily-digest` (`07:00`).
3. **Kategori, Tag & Instant Live Search (`B4` — `FR-05`, `FR-06`)**:
   - 6 kategori resmi, maks. 5 tag chip interaktif (`RB-05`), *sliding pill* filter kategori/tab tanpa *full-page reload*, dan **Instant Live Search Autocomplete (`Ctrl+K`)** mulai dari 1 karakter.
4. **Moderasi & Laporan Konten (`B5` — `FR-07`)**:
   - Antrean **Master-Detail** dengan *row-level locking* (`SELECT ... FOR UPDATE`), alasan wajib ≥ 10 karakter untuk tolak/revisi (`RB-04`), pelaporan postingan maupun komentar, serta *auto-hide* saat mencapai 3 laporan unik (`RB-10`).
5. **Interaksi & Notifikasi (`B6` — `FR-09`, `FR-10`)**:
   - Toggle suka (`RB-07`), diskusi komentar, notifikasi in-app, serta email pengumuman penting melalui *Mail Adapter* lokal.
6. **Dashboard Analitik & Ekspor CSV (`B7` — `FR-11`)**:
   - 4 KPI SMART (Adopsi `T2`, Postingan/Minggu `T4`, Median Waktu Baca `T3`, Antrean & Laporan), grafik interaktif Chart.js, dan ekspor CSV aman (anti *CSV Formula Injection*).

---

## Keamanan & Pengujian (OWASP Top 10 & UU PDP)
- **Kontrol Keamanan**: OWASP Security Headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`), *bucket* rate-limiter terpisah (`login`, `posts`, `likes`, `comments`, `reports`, `search`, `reset`), sanitasi HTML anti-Nested XSS (`HtmlSanitizer`), verifikasi *magic-byte* unggahan anti-MIME spoofing, proteksi IDOR & Mass Assignment, *signed URL* lampiran privat, proteksi *Open Redirect*, dan penyembunyian `nim_nip` sesuai UU PDP.
- **37 Automated Tests (306 Assertions)**:
  - `tests/Feature/MadingOnlineTest.php`: 16 skenario fungsional & integrasi (`TC-01`–`TC-16`).
  - `tests/Feature/StressSpamAndUiResilienceTest.php`: 9 skenario uji stres, spam (`HTTP 429`), fuzzing tanggal, & anti-overflow UI.
  - `tests/Feature/SecurityAndDataLeakageTest.php`: 10 skenario uji serangan OWASP (SQLi, IDOR, XSS, CSV Injection, MIME Spoofing, Session Fixation, Open Redirect) & kebocoran data UU PDP.

---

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
Akses aplikasi di **http://127.0.0.1:8000**.

## Akun Uji Dummy (Tanpa Data Pribadi Asli)
Kata sandi semua akun uji: `password123` *(tersedia juga tombol **Isi Cepat Akun Demo 1-Klik** di halaman Login)*:
- **Admin Prodi**: `admin.prodi@ulm.ac.id`
- **Dosen Moderator**: `dosen1@ulm.ac.id`
- **Mahasiswa**: `mhs01@mhs.ulm.ac.id`
- **Akun Nonaktif (Uji `TC-01`)**: `nonaktif@mhs.ulm.ac.id`

## Menjalankan Pengujian & Standar Kode
```powershell
php artisan test --testdox
php vendor/laravel/pint/builds/pint --preset=laravel --test
```

## Dokumentasi Tambahan
- [Panduan Pengguna (3 Peran)](docs/PANDUAN_PENGGUNA.md)
- [Dokumentasi Teknis, Arsitektur & Backup/Rollback](docs/DOKUMENTASI_TEKNIS.md)
- [Instrumen UAT (8 Partisipan), Kuesioner SUS & Lembar Handover](docs/FORM_UAT_DAN_HANDOVER.md)
