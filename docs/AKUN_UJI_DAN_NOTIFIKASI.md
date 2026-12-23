# Panduan Akun Uji Multi-Peran & Mekanisme Target Notifikasi
## Aplikasi Mading Online — Prodi TI FT ULM (Revisi Pengujian Dosen)

Dokumen ini disusun untuk seluruh anggota Kelompok 3 sebagai acuan pengujian manual (*black-box* / UAT) dan demonstrasi cara kerja notifikasi di hadapan dosen pengampu.

---

## 1. Catatan Revisi Halaman Login
Sesuai arahan dosen pengampu, **3 tombol "Isi Cepat Akun Demo" pada halaman Login telah dihapus** agar skenario pengujian autentikasi dan perpindahan antarperan dilakukan secara realistis menggunakan email kampus dan kata sandi masing-masing akun.

---

## 2. Daftar Lengkap Akun Uji (16 Akun — Seeder Terbaru)
Jalankan `php artisan migrate:fresh --seed` untuk memastikan seluruh akun berikut tersedia di basis data lokal.

**Kata sandi seluruh akun uji**: `password123`

| Peran | Jumlah | Email Login | Nama Tampilan |
| :--- | :-: | :--- | :--- |
| **Admin Prodi** | 2 | `admin.prodi@ulm.ac.id` | Bu Lina (Admin Prodi TI) |
| **Admin Prodi** | — | `admin2@ulm.ac.id` | Pak Hendra (Admin Prodi TI) |
| **Dosen (Moderator)** | 3 | `dosen1@ulm.ac.id` | Dr. Sari Wulandari, M.Kom. |
| **Dosen (Moderator)** | — | `dosen2@ulm.ac.id` | Budi Santoso, S.Kom., M.T. |
| **Dosen (Moderator)** | — | `dosen3@ulm.ac.id` | Ir. Rahmat Hidayat, M.Kom. |
| **Mahasiswa** | 10 | `mhs01@mhs.ulm.ac.id` s.d. `mhs10@mhs.ulm.ac.id` | Rina Kusuma, Ahmad Fauzi, Nadia Rahmawati, dst. |
| **Akun Nonaktif** | 1 | `nonaktif@mhs.ulm.ac.id` | Akun Nonaktif (Uji penolakan login `TC-01`) |

---

## 3. Cara Kerja Target Notifikasi (Broadcast vs Pengguna Tertentu)
Sistem membedakan secara tegas kapan notifikasi dikirim ke **seluruh pengguna aktif** dan kapan hanya dikirim ke **pengguna tertentu** (terverifikasi otomatis pada `TC-17` di `tests/Feature/MadingOnlineTest.php`):

| No | Kejadian / Aksi | Jenis Notifikasi | Penerima Notifikasi | Yang TIDAK Menerima |
| :-: | :--- | :--- | :--- | :--- |
| 1 | **Admin / Dosen menerbitkan pengumuman** | `new_post` / `important_announcement` | **Broadcast ke SEMUA akun aktif** (seluruh mahasiswa, dosen, & admin lain) | Pembuat pengumuman itu sendiri |
| 2 | **Mahasiswa (`mhs01`) mengajukan karya** | `moderation_pending` | **Khusus SEMUA Moderator** (`dosen1`–`dosen3`, `admin.prodi`, `admin2`) | Mahasiswa lain (`mhs02`–`mhs10`) |
| 3 | **Moderator menolak / meminta revisi karya `mhs01`** | `moderation_result` | **Khusus `mhs01` saja** (pengaju karya) | Mahasiswa lain (`mhs02`–`mhs10`) |
| 4 | **Moderator menyetujui karya `mhs01`** | `moderation_result` + `new_post` | `mhs01` menerima hasil persetujuan; **semua akun aktif lain** menerima notifikasi terbit | — |
| 5 | **`mhs02` berkomentar di postingan `admin.prodi`** | `new_comment` | **Khusus penulis postingan** (`admin.prodi`) | Mahasiswa lain (`mhs01`, `mhs03`–`mhs10`) |
| 6 | **Admin menindaklanjuti laporan dari `mhs01`** | `report_resolved` | **Khusus pelapor** (`mhs01`) | Pengguna lain |

---

## 4. Langkah Demo Cepat di Depan Dosen (2 Jendela Browser)
1. Buka **2 jendela browser berbeda** (misalnya Chrome biasa dan Chrome *Incognito*):
   - Jendela 1: login sebagai **`mhs01@mhs.ulm.ac.id`**
   - Jendela 2: login sebagai **`mhs02@mhs.ulm.ac.id`**
2. **Uji Notifikasi Khusus Pengguna Tertentu**:
   - Dari Jendela 1 (`mhs01`), klik **+ Ajukan** untuk mengirim 1 karya baru.
   - Cek Jendela 2 (`mhs02`): ikon lonceng 🔔 **tidak bertambah** (karena masih menunggu moderasi).
   - Login sebagai **`dosen1@ulm.ac.id`** → buka **Moderasi** → klik **Tolak** dengan alasan ≥ 10 karakter.
   - Cek Jendela 1 (`mhs01`): lonceng 🔔 **muncul notifikasi penolakan** beserta alasannya. Cek Jendela 2 (`mhs02`): **tidak menerima** notifikasi tersebut.
3. **Uji Notifikasi Broadcast ke Semua Mahasiswa**:
   - Login sebagai **`admin.prodi@ulm.ac.id`** → klik **+ Terbitkan** untuk membuat pengumuman baru.
   - Refresh Jendela 1 (`mhs01`) dan Jendela 2 (`mhs02`): **keduanya menerima** notifikasi pengumuman baru secara bersamaan.

## 5. Bukti Pengujian Otomatis
Jalankan perintah berikut untuk memverifikasi seluruh **50 automated tests (351 assertions)** termasuk `TC-17`:
```powershell
php artisan test --testdox
```
