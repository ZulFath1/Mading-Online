# Dokumentasi teknis Mading Online

## Lingkungan

Laravel 13 memakai Blade, Alpine.js, Tailwind CSS dan Chart.js. Demo menggunakan SQLite, sesi serta cache database, penyimpanan lampiran lokal dan mailer log. Symfony Console 8.2.1 pada lockfile memerlukan PHP minimal 8.4.1. Gunakan Composer 2 dan aktifkan ekstensi yang diminta, termasuk SQLite/PDO, DOM, mbstring dan fileinfo.

Ikuti [langkah instalasi](../README.md) di salinan baru. Pastikan konfigurasi menunjuk ke database uji. Jangan menimpa kunci atau database yang telah digunakan. Perintah `migrate:fresh` menghapus seluruh tabel. Server demo cukup mendengarkan alamat loopback.

## Peta komponen

| Lokasi | Tanggung jawab |
| --- | --- |
| `routes/web.php` dan `app/Http` | Rute, pembatasan akses, validasi permintaan dan respons |
| `app/Policies` dan `app/Models` | Kebijakan akses, status dan relasi |
| `app/Services/PostService.php` dan `ModerationService.php` | Pengajuan, perubahan, lampiran, moderasi dan riwayat |
| `app/Services/NotificationService.php` | Notifikasi aplikasi dan email untuk pengumuman penting |
| `app/Services/AnalyticsService.php` | Pengukuran aktivitas dan data ekspor |
| `app/Support/CampusTime.php` | Konversi antara hari kalender di Makassar dan waktu UTC |
| `resources/views` dan `public/build` | Template Blade dan aset terkompilasi |

## Pemeliharaan dan pengukuran

Jalankan `php artisan schedule:list` untuk melihat jadwal. Jika perlu, jalankan `php artisan schedule:work` di terminal terpisah. Pemeliharaan harian dimulai pukul 00.05 WITA dan ringkasan email pukul 07.00 WITA. Sematan dilepas saat pemeliharaan berjalan. Pengiriman email penting masih sinkron.

Waktu di database tetap UTC. Input batas sematan memakai WITA. Rentang tanggal publikasi, hasil pencarian, grafik kategori dan ekspor menggunakan kalender WITA. CSV mencakup postingan berstatus terbit atau arsip berdasarkan waktu terbit. Gunakan data uji saat mengekspor. CSV memuat nama penulis.

Tren mingguan menghitung mahasiswa unik yang berhasil masuk, mulai Senin WITA, berdasarkan catatan aktivitas yang tersedia. Angka ini bisa berbeda dari kartu 30 hari yang memakai waktu login terakhir. Seeder memberi contoh nilai login terakhir. Minggu tanpa catatan login tidak dapat direkonstruksi dari contoh tersebut. Status antrean merupakan kondisi saat halaman dibuka.

## Verifikasi dan build

Jalankan pemeriksaan pada salinan kerja dengan konfigurasi uji. Pastikan `phpunit.xml` tetap memakai SQLite `:memory:`. Bersihkan cache konfigurasi lokal sebelum pengujian. Jangan mengarahkan proses uji ke database operasional.

```powershell
composer validate --no-check-publish
php artisan config:clear
php artisan test --testdox
node --test tests/ui/demo.test.mjs
php vendor/laravel/pint/builds/pint --preset=psr12 --test
```

Simpan keluaran, versi PHP, commit dan tanggal setelah menyaring data sensitif. Pemeriksaan Pint dengan preset Laravel mengukur aturan berbeda. Klaim PSR-12 memerlukan hasil dari preset di atas.

Untuk membangun ulang aset, gunakan Node.js yang kompatibel dengan versi Vite pada lockfile, lalu jalankan `npm ci` dan `npm run build`. Pastikan berkas yang ditunjuk oleh `public/build/manifest.json` tersedia. Periksa perubahan dependensi di Git sebelum commit.

## Pencadangan dan pemulihan

1. Hentikan proses yang menulis data. Simpan salinan terpisah database SQLite beserta berkas pendampingnya, direktori penyimpanan lampiran privat, versi kode, konfigurasi dan kunci lokal. Batasi akses ke salinan ini.
2. Uji pemulihan pada folder terpisah. Gunakan versi kode dan dependensi yang sesuai dengan salinan data. Pulihkan konfigurasi asli di perangkat yang diizinkan.
3. Jalankan `php artisan config:clear`, lalu periksa status migrasi, akses akun uji, tampilan lampiran dan satu alur penerbitan. Bandingkan jumlah postingan serta lampiran dengan salinan awal sebelum beralih.
4. Simpan versi sebelumnya sampai hasil pemulihan terverifikasi. Prosedur ini masih perlu diuji di mesin demo.
