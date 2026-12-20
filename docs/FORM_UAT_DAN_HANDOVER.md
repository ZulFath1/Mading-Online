# Instrumen UAT, Kuesioner SUS & Lembar Handover Proyek
## Aplikasi Mading Online — Kelompok 3 MPTI TI FT ULM

---

## A. Instrumen User Acceptance Test (UAT) — 8 Partisipan
**Status awal** — Belum dilaksanakan. Formulir ini disiapkan untuk 5 mahasiswa, 2 dosen dan 1 admin. Gunakan satu salinan per peserta. Catat kode anonim, peran, tanggal, perangkat, versi aplikasi, tugas yang dikerjakan, bantuan dan tindak lanjut.

Ambang awal kelompok adalah 90% percobaan tugas berhasil, penerbitan paling lama tiga menit dan SUS minimal 70. T1 menggunakan ambang 95% kasus UAT dan nol bug kritis. SC-5 memerlukan survei kepuasan terpisah dengan minimal 30 responden, nilai minimal 4 dari 5 dan persetujuan serah terima. Catat ukuran dan penyebut masing-masing.

### Checklist 5 Skenario Tugas UAT
| Kode | Peran Uji | Skenario Tugas | Target | Hasil (Lulus/Gagal) | Waktu (dtk) | Catatan Masukan |
| :-: | :--- | :--- | :--- | :---: | :---: | :--- |
| **UAT-01** | Mahasiswa | Masuk dengan akun demo, lalu cari informasi **magang** menggunakan pencarian & filter kategori | ≤ 3 klik, hasil relevan | `[ ]` | `[ ]` | `[ ]` |
| **UAT-02** | Mahasiswa | Buka halaman **Arsip Semester** dan tampilkan pengumuman Semester Genap 2025/2026 | Terbuka tanpa error | `[ ]` | `[ ]` | `[ ]` |
| **UAT-03** | Mahasiswa | Ajukan 1 postingan karya lengkap dengan kategori, tag, dan lampiran gambar ≤ 2 MB | Status `Menunggu Moderasi` | `[ ]` | `[ ]` | `[ ]` |
| **UAT-04** | Dosen | Buka **Antrean Moderasi**, uji tolak tanpa alasan (harus ditolak validasi), lalu setujui postingan | Status berubah `Terbit` & log tercatat | `[ ]` | `[ ]` | `[ ]` |
| **UAT-05** | Admin Prodi | Terbitkan pengumuman resmi tersemat, lalu buka **Dashboard KPI** & unduh laporan **CSV** | ≤ 3 menit, CSV valid | `[ ]` | `[ ]` | `[ ]` |

---

## B. Kuesioner System Usability Scale (SUS — Skala 1 Sangat Tidak Setuju s.d. 5 Sangat Setuju)
1. Saya merasa akan sering menggunakan aplikasi Mading Online ini. `[1] [2] [3] [4] [5]`
2. Saya merasa aplikasi ini terlalu rumit tanpa alasan yang jelas. `[1] [2] [3] [4] [5]`
3. Saya merasa aplikasi ini mudah digunakan. `[1] [2] [3] [4] [5]`
4. Saya merasa membutuhkan bantuan teknis untuk dapat menggunakan aplikasi ini. `[1] [2] [3] [4] [5]`
5. Saya merasa berbagai fitur dalam aplikasi ini terintegrasi dengan baik. `[1] [2] [3] [4] [5]`
6. Saya merasa terlalu banyak ketidakkonsistenan dalam aplikasi ini. `[1] [2] [3] [4] [5]`
7. Saya yakin kebanyakan orang akan cepat belajar menggunakan aplikasi ini. `[1] [2] [3] [4] [5]`
8. Saya merasa aplikasi ini sangat merepotkan untuk digunakan. `[1] [2] [3] [4] [5]`
9. Saya merasa sangat percaya diri saat menggunakan aplikasi ini. `[1] [2] [3] [4] [5]`
10. Saya perlu mempelajari banyak hal sebelum dapat mulai menggunakan aplikasi ini. `[1] [2] [3] [4] [5]`

> **Rumus Skor SUS**: Untuk nomor ganjil (1,3,5,7,9) hitung `(Skor - 1)`; untuk nomor genap (2,4,6,8,10) hitung `(5 - Skor)`; jumlahkan ke-10 nilai lalu kalikan **2,5** (rentang 0–100; target **≥ 70**).

---

## C. Lembar Persetujuan Penerimaan & Handover Proyek (Project Closure Sign-Off)

| Item Paket Handover | Lokasi / Artefak | Status |
| :--- | :--- | :---: |
| Sumber dan versi | Catat commit yang diuji dan isi paket | Menunggu pemeriksaan |
| Konfigurasi | .env.example dan petunjuk instalasi | Menunggu pemeriksaan |
| Dokumentasi | Panduan pengguna dan dokumentasi teknis | Menunggu pemeriksaan |
| Pengujian | Lampirkan hasil aktual dari versi yang diserahkan | Belum diverifikasi |
| Sisa pekerjaan | Catatan revisi, pemilik isu, tenggat dan status | Menunggu keputusan |

**Diserahkan oleh (Ketua Kelompok 3):** _______________________  **Tanggal:** ____ Desember 2026
**Diterima / Dinilai oleh (Dosen Pengampu / Stakeholder):** _______________________  **Tanggal:** ____ Desember 2026
