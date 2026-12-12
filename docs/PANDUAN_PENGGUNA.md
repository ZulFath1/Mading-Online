# Panduan Pengguna (User Guide)
## Aplikasi Mading Online — Program Studi Teknologi Informasi FT ULM

Dokumen ini merupakan panduan operasional bagi tiga peran pengguna utama (**Mahasiswa**, **Dosen Moderator**, dan **Admin Prodi**) dalam menggunakan Aplikasi Mading Online versi MVP (`v1.0.0-uas`).

---

## 1. Masuk ke Aplikasi (Login)
1. Buka alamat aplikasi di peramban (`http://127.0.0.1:8000` pada mode demo lokal).
2. Pilih tombol **"Masuk dengan Akun Kampus (SSO ULM)"** atau gunakan formulir **Login Lokal (Fallback)** dengan email berdomain resmi `@ulm.ac.id` / `@mhs.ulm.ac.id` (`RB-01`).
3. Masukkan kata sandi dan klik **Masuk**.
   - *Catatan Keamanan*: Akun nonaktif otomatis ditolak, dan 5 kali percobaan gagal dalam 1 menit akan memicu jeda keamanan 60 detik (`HTTP 429`).

---

## 2. Panduan untuk Mahasiswa
1. **Menjelajah Beranda & Pengumuman Tersemat**:
   - Pengumuman terpenting ditandai garis oranye (**Disematkan**) di bagian teratas.
   - Gunakan tab **Terbaru**, **Terpopuler**, atau **Belum Dibaca**, serta sidebar **6 Kategori Resmi** di sisi kiri.
2. **Mencari Informasi & Membuka Arsip Semester**:
   - Ketik kata kunci (misalnya `magang` atau `UAS`) pada kolom pencarian di bilah atas, lalu saring berdasarkan kategori atau rentang tanggal.
   - Buka menu **Arsip Semester** untuk melihat pengumuman semester-semester sebelumnya yang telah diarsipkan otomatis (`RB-09`).
3. **Berinteraksi (Suka, Komentar, Laporkan)**:
   - Buka detail postingan untuk mengunduh lampiran, memberi tanda **Suka** (klik ulang untuk membatalkan), menulis **Komentar** pertanyaan, atau mengklik **Laporkan Konten** jika menemukan pelanggaran (`RB-07`).
4. **Mengajukan Postingan Karya / Kegiatan Himpunan**:
   - Klik tombol **＋ Ajukan Karya** di pojok kanan atas.
   - Isi **Judul** (maks. 150 karakter), pilih **1 Kategori**, **Jenis Postingan**, **Isi**, **Tag** (maks. 5), dan unggah **Lampiran** opsional (maks. 5 berkas: gambar JPG/PNG/WebP ≤ 2 MB, PDF ≤ 5 MB — `RB-06`).
   - Klik **Simpan Draf** untuk menyimpan sementara, atau **Ajukan ke Moderator** agar masuk antrean peninjauan (`RB-02`). Pantau statusnya pada menu **Postingan Saya**.
5. **Memeriksa Notifikasi**:
   - Klik ikon lonceng **🔔** untuk melihat pengumuman resmi baru, hasil moderasi, dan balasan komentar.

---

## 3. Panduan untuk Dosen (Moderator)
Selain seluruh hak akses mahasiswa, Dosen memiliki dua kewenangan tambahan:
1. **Menerbitkan Pengumuman Resmi Langsung**:
   - Klik **＋ Terbitkan**, isi formulir pengumuman, centang **Tandai Penting** bila perlu memicu email segera, dan/atau **Sematkan di atas beranda** beserta tanggal berakhirnya (maks. 3 sematan aktif bersamaan — `RB-08`).
   - Klik **Terbitkan Sekarang** — pengumuman langsung tampil tanpa moderasi (`RB-03`).
2. **Memoderasi Pengajuan Mahasiswa**:
   - Buka menu **Moderasi** di bilah navigasi atas (lencana angka menunjukkan jumlah antrean menunggu).
   - Pada tampilan **Master-Detail**, pilih pengajuan di panel kiri untuk memeriksa isi, panel pengecekan otomatis, dan lampiran di panel kanan.
   - Pilih **✓ Setujui & Terbitkan**, **↺ Minta Revisi**, atau **✕ Tolak**. Untuk keputusan Tolak/Revisi, wajib mengisi alasan minimal **10 karakter** (`RB-04`).

---

## 4. Panduan untuk Admin Prodi
Selain seluruh hak akses Dosen, Admin Prodi mengelola operasional sistem melalui menu **Dashboard**:
1. **Dashboard Analitik & Ekspor CSV (`/admin/dashboard`)**:
   - Pantau 4 KPI utama: **Adopsi Mahasiswa 30 Hari (T2)**, **Postingan/Minggu (T4)**, **Median Waktu Baca (T3)**, dan **Laporan & Moderasi Terbuka**, lengkap dengan grafik tren & kategori.
   - Saring rentang tanggal dan klik **⬇ Ekspor CSV** untuk mengunduh laporan siap buka di Microsoft Excel.
2. **Kelola Pengguna & Peran (`/admin/users`)**: Tambah pengguna baru, ubah peran (`Admin Prodi`, `Dosen`, `Mahasiswa`), atau aktifkan/nonaktifkan akun (tercatat di `activity_logs`).
3. **Kelola Kategori (`/admin/categories`)** & **Kelola Semester (`/admin/semesters`)**: Tambah kategori/semester baru atau jalankan tombol **▶ Jalankan DailyMaintenance Sekarang** untuk menguji pelepasan sematan & pengarsipan otomatis.
4. **Penanganan Laporan Konten (`/admin/reports`)**: Tinjau konten yang dilaporkan pengguna (atau yang disembunyikan otomatis setelah 3 laporan unik — `RB-10`), lalu putuskan **Sembunyikan Konten** atau **Tolak Laporan**.
