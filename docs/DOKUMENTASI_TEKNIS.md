# Dokumentasi Teknis (Technical Documentation)
## Aplikasi Mading Online — Prodi TI FT ULM (`v1.0.0-uas`)

## 1. Arsitektur & Stack Aktual
- **Pola Arsitektur**: Monolit Modular Berlapis (5-Layer: Presentation → Application → Domain/Service → Data Access → Infrastructure).
- **Backend**: PHP 8.5.6, Laravel `v13.46.0` (diperbarui dari Laravel 11 melalui `CR-04` karena EOL security advisory Composer), PSR-12 terverifikasi oleh Laravel Pint (`v1.32.3`).
- **Frontend**: Blade Templates, Tailwind CSS v4, Alpine.js, Chart.js, Vite 8 (bundel lokal *offline-ready*).
- **Basis Data**: 15 tabel relasional 3NF + 6 indeks performa (`idx_posts_status_published`, `idx_posts_category_status`, `idx_posts_semester`, `ft_posts_title_body` pada MySQL, `idx_notifications_user_read`, `idx_post_reads_post`). Mendukung **SQLite** (uji/demo cepat) dan **MySQL 8.0** (produksi/staging).

## 2. Peta Komponen Utama
| Lapisan | Lokasi Direktori | Komponen Inti |
| :--- | :--- | :--- |
| **Enums** | `app/Enums/` | `RoleEnum`, `PostStatus`, `PostType`, `ModerationAction`, `ReportStatus` |
| **Middleware** | `app/Http/Middleware/` | `EnsureActiveUser`, `EnsureRole` (alias `active`, `role` di `bootstrap/app.php`) |
| **Policies** | `app/Policies/` | `PostPolicy`, `CommentPolicy`, `ReportPolicy` |
| **FormRequests** | `app/Http/Requests/` | `LoginRequest` (`RB-01`), `StorePostRequest` (`RB-05`, `RB-06`), `ModeratePostRequest` (`RB-04`), `StoreReportRequest` |
| **Services** | `app/Services/` | `PostService`, `ModerationService` (`lockForUpdate`), `NotificationService` (chunk 200), `SearchService`, `ArchiveService` (`DailyMaintenance`), `AnalyticsService` |
| **Security** | `app/Support/HtmlSanitizer.php` | DOMDocument allowlist sanitizer anti-XSS (`<script>`, `<iframe>`, `javascript:`, atribut `on*` dibuang) |
| **Scheduler** | `routes/console.php` | Command `mading:daily-maintenance` dijadwalkan harian `00:05` |

## 3. Instalasi, Build & Perintah Operasional
```powershell
# 1. Instalasi dependensi
composer install
npm.cmd install

# 2. Konfigurasi lingkungan (JANGAN commit file .env)
Copy-Item .env.example .env
php artisan key:generate

# 3. Migrasi 15 tabel + Seeder dummy (tanpa data pribadi asli)
php artisan migrate:fresh --seed

# 4. Build aset frontend offline-ready
npm.cmd run build

# 5. Menjalankan server lokal
php artisan serve
```

## 4. Pengujian & Standar Kode
- **Automated Testing (14 tests, 61 assertions)**: `php artisan test --testdox` (berkas utama: `tests/Feature/MadingOnlineTest.php`).
- **Code Style Check (PSR-12)**: `php vendor/laravel/pint/builds/pint --preset=laravel --test`.

## 5. Prosedur Backup & Rollback
- **Backup Basis Data**:
  - SQLite: salin berkas `database/database.sqlite` ke direktori backup bertanggal.
  - MySQL 8: `mysqldump -u root mading_online > backup_YYYYMMDD.sql` + arsip `storage/app/private/attachments/`.
- **Rollback Rilis**:
  ```powershell
  git checkout <tag-stabil-sebelumnya>
  php artisan migrate:rollback --step=1
  php artisan optimize:clear
  ```
