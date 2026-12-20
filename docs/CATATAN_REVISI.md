# Catatan revisi setelah 19 Desember 2026

Perubahan dibuat pada salinan sumber dari paket UAS yang menyebut commit `ee8eb41`. Riwayat lama serta hasil uji laporan tetap berlaku untuk versi yang diuji saat itu. Nomor D-08 dan D-09 di bawah mengikuti daftar cacat di laporan. Perbaikan memerlukan uji ulang di mesin demo sebelum dinyatakan selesai.

## Cakupan pengujian

Sembilan pemeriksaan Node lulus pada Node 24.24.0. Pemeriksaan ini memanggil fungsi JavaScript dari template dengan data contoh, memeriksa aturan CSS yang dikirim, dan menyimulasikan urutan respons. Pemeriksaan tersebut tidak menjalankan Laravel atau menilai tampilan peramban secara langsung.

Terdapat 49 metode PHPUnit. Satu metode contoh kosong diganti dengan tiga uji unit dan tiga uji fitur baru ditambahkan. PHP, Composer dan peramban lengkap belum tersedia di lingkungan penyusunan revisi. Hasil PHPUnit, Pint, pemasangan bersih, pemulihan dan uji tampilan masih menunggu verifikasi. Sesi manual anggota tim perlu dicatat sebagai uji internal. UAT memerlukan pengguna atau pemangku kepentingan yang relevan.

## Daftar uji ulang

| Area | Langkah | Hasil yang diharapkan |
| --- | --- | --- |
| Navigasi | Buka beranda pada 360, 639, 640, 700, 767, 768 dan 1024 px untuk tiga peran | Menu Cari atau kolom pencarian selalu tersedia. Konten terakhir dapat digulir melewati menu bawah. |
| Pencarian | Ketik kata kunci, pilih saran dengan panah, tekan Escape lalu hapus teks | Saran lama tidak muncul kembali. Enter tanpa pilihan membuka hasil pencarian. |
| Beranda | Ganti tab dan kategori dengan cepat. Putuskan koneksi lalu coba lagi | Daftar sesuai filter terakhir. Saat gagal, pesan menggantikan daftar lama. |
| D-08 | Buka kartu UAS dan cuplikan dari laporan admin | Tanda ampersand tampil satu kali. Kata dari dua paragraf tidak menyatu. |
| Lampiran | Pilih 5 lalu 6 berkas. Tambahkan 2 pada postingan dengan 4 berkas lama | Enam berkas ditolak dengan pesan. Empat berkas lama tetap utuh. Perubahan judul juga dibatalkan bila server menolak. |
| D-09 | Periksa publikasi 19 Desember pukul 16.00 UTC dengan filter 20 Desember WITA | Muncul pada 20 Desember pukul 00.00 WITA, termasuk di CSV. |
| D-10 | Sunting teks biasa dua baris lalu buka kembali. Ulangi untuk isi berformat | Pembungkus paragraf otomatis hilang saat mengedit teks biasa. Mode sumber HTML tetap digunakan untuk konten berformat agar tautan dan penekanan tidak hilang. |
| Moderasi | Pilih satu pengajuan pada ponsel, kembali ke antrean dan uji persetujuan | Tautan menuju detail dan kembali ke daftar berfungsi. Penulis menerima notifikasi. |
| Akses | Gunakan Tab untuk unggahan. Buka dialog laporan lalu tekan Escape | Fokus terlihat, masuk ke dialog, lalu kembali ke pemicu saat ditutup. |
| Analitik | Masuk dua kali minggu ini dan sekali minggu lalu dengan mahasiswa yang sama pada data uji | Masing-masing minggu menghitung satu mahasiswa. Total publikasi terfilter sesuai jumlah baris CSV tanpa tajuk. |

Di setiap uji, simpan tanggal, versi, perangkat, hasil aktual, status, bukti dan inisial penguji. Gunakan data dummy dan sembunyikan identitas, kata sandi, token dan log privat. D-11, SSO, pengiriman email kampus dan verifikasi MySQL masih terbuka.
