<?php

namespace Database\Seeders;

use App\Enums\ModerationAction;
use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\RoleEnum;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Moderation;
use App\Models\Post;
use App\Models\PostRead;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Roles (3 Peran Utama)
        foreach (RoleEnum::cases() as $role) {
            Role::updateOrCreate(
                ['id' => $role->value],
                ['name' => $role->slug(), 'label' => $role->label()]
            );
        }

        // 2. Seed 6 Kategori Resmi
        $categoriesData = [
            ['name' => 'Akademik', 'slug' => 'akademik', 'color' => '#2563EB', 'description' => 'Jadwal kuliah, KRS, UTS/UAS, dan pengumuman akademik resmi'],
            ['name' => 'Beasiswa', 'slug' => 'beasiswa', 'color' => '#059669', 'description' => 'Informasi beasiswa internal ULM maupun eksternal'],
            ['name' => 'Magang & Karier', 'slug' => 'magang-karier', 'color' => '#7C3AED', 'description' => 'Lowongan magang MBKM, kerja praktik, dan karier TI'],
            ['name' => 'Kegiatan Himpunan', 'slug' => 'kegiatan-himpunan', 'color' => '#EA580C', 'description' => 'Seminar, workshop, lomba, dan agenda HMTI'],
            ['name' => 'Karya Mahasiswa', 'slug' => 'karya-mahasiswa', 'color' => '#0891B2', 'description' => 'Publikasi proyek, riset, aplikasi, dan prestasi mahasiswa'],
            ['name' => 'Umum', 'slug' => 'umum', 'color' => '#475569', 'description' => 'Informasi umum sivitas akademika Prodi TI FT ULM'],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }

        // 3. Seed 2 Semester (1 Arsip + 1 Aktif)
        $semLalu = Semester::updateOrCreate(
            ['code' => '2025-2'],
            [
                'name' => 'Genap 2025/2026',
                'start_date' => '2026-02-01',
                'end_date' => '2026-07-31',
                'is_active' => false,
                'is_archived' => true,
            ]
        );

        $semAktif = Semester::updateOrCreate(
            ['code' => '2026-1'],
            [
                'name' => 'Ganjil 2026/2027',
                'start_date' => '2026-08-15',
                'end_date' => '2027-01-31',
                'is_active' => true,
                'is_archived' => false,
            ]
        );

        // 4. Seed Tags Populer
        $tagNames = ['UAS', 'Magang', 'MBKM', 'Beasiswa', 'Laravel', 'HMTI', 'Prestasi', 'Jadwal', 'Seminar'];
        $tags = [];
        foreach ($tagNames as $t) {
            $tags[$t] = Tag::updateOrCreate(['slug' => Str::slug($t)], ['name' => $t]);
        }

        // 5. Seed Pengguna Dummy (Tanpa Data Pribadi Sensitif — Aturan UAS Bagian F)
        $password = Hash::make('password123');

        $admin = User::updateOrCreate(
            ['email' => 'admin.prodi@ulm.ac.id'],
            [
                'role_id' => RoleEnum::Admin->value,
                'nim_nip' => '198501012010012001',
                'name' => 'Bu Lina (Admin Prodi TI)',
                'password' => $password,
                'is_active' => true,
                'email_digest' => true,
                'last_login_at' => now()->subHours(2),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin2@ulm.ac.id'],
            [
                'role_id' => RoleEnum::Admin->value,
                'nim_nip' => '198706152012121002',
                'name' => 'Pak Hendra (Admin Prodi TI)',
                'password' => $password,
                'is_active' => true,
                'email_digest' => true,
                'last_login_at' => now()->subHours(6),
            ]
        );

        $dosen1 = User::updateOrCreate(
            ['email' => 'dosen1@ulm.ac.id'],
            [
                'role_id' => RoleEnum::Dosen->value,
                'nim_nip' => '198804122015042002',
                'name' => 'Dr. Sari Wulandari, M.Kom.',
                'password' => $password,
                'is_active' => true,
                'email_digest' => true,
                'last_login_at' => now()->subHours(5),
            ]
        );

        $dosen2 = User::updateOrCreate(
            ['email' => 'dosen2@ulm.ac.id'],
            [
                'role_id' => RoleEnum::Dosen->value,
                'nim_nip' => '199007202018031003',
                'name' => 'Budi Santoso, S.Kom., M.T.',
                'password' => $password,
                'is_active' => true,
                'email_digest' => true,
                'last_login_at' => now()->subDay(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'dosen3@ulm.ac.id'],
            [
                'role_id' => RoleEnum::Dosen->value,
                'nim_nip' => '198911032019031004',
                'name' => 'Ir. Rahmat Hidayat, M.Kom.',
                'password' => $password,
                'is_active' => true,
                'email_digest' => true,
                'last_login_at' => now()->subDays(2),
            ]
        );

        $mahasiswaList = [];
        $namaMhs = [
            'Rina Kusuma', 'Ahmad Fauzi', 'Nadia Rahmawati', 'Dimas Pratama',
            'Siti Aisyah', 'Rizky Ramadhan', 'Putri Maulida', 'Farhan Hakim',
            'Aulia Safitri', 'Bagas Nugroho',
        ];
        foreach ($namaMhs as $idx => $nama) {
            $num = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
            $mahasiswaList[] = User::updateOrCreate(
                ['email' => "mhs{$num}@mhs.ulm.ac.id"],
                [
                    'role_id' => RoleEnum::Mahasiswa->value,
                    'nim_nip' => "24108170000{$num}",
                    'name' => $nama,
                    'password' => $password,
                    'is_active' => true,
                    'email_digest' => true,
                    // 8 dari 10 mahasiswa sudah login dalam 30 hari (80% adopsi > target T2 60%)
                    'last_login_at' => $idx < 8 ? now()->subDays($idx) : null,
                ]
            );
        }

        // Akun nonaktif untuk pengujian TC-01
        User::updateOrCreate(
            ['email' => 'nonaktif@mhs.ulm.ac.id'],
            [
                'role_id' => RoleEnum::Mahasiswa->value,
                'nim_nip' => '2410817000999',
                'name' => 'Akun Nonaktif (Uji)',
                'password' => $password,
                'is_active' => false,
                'email_digest' => false,
                'last_login_at' => null,
            ]
        );

        // 6. Seed Postingan Beragam Status
        $postsSeed = [
            [
                'user' => $admin,
                'category' => 'akademik',
                'semester' => $semAktif,
                'title' => 'Jadwal Resmi UAS Semester Ganjil 2026/2027 Prodi TI FT ULM',
                'body' => '<p>Diberitahukan kepada seluruh mahasiswa Program Studi Teknologi Informasi FT ULM bahwa Ujian Akhir Semester (UAS) dilaksanakan pada <strong>21 &amp; 28 Desember 2026</strong>.</p><p>Mahasiswa wajib membawa Kartu Ujian dan hadir 15 menit sebelum jadwal dimulai. Detail pembagian ruang dapat dilihat pada dokumen jadwal resmi program studi.</p>',
                'type' => PostType::Pengumuman,
                'status' => PostStatus::Published,
                'is_important' => true,
                'is_pinned' => true,
                'published_at' => now()->subDays(2),
                'expired_at' => now()->addDays(16),
                'tags' => ['UAS', 'Jadwal'],
            ],
            [
                'user' => $dosen1,
                'category' => 'magang-karier',
                'semester' => $semAktif,
                'title' => 'Pendaftaran Magang MBKM Software Engineer & Data Analyst 2027',
                'body' => '<p>Kesempatan magang bersertifikat selama 1 semester (konversi 20 SKS) bagi mahasiswa semester 5 ke atas. Mitra industri meliputi perusahaan teknologi nasional dan instansi pemerintah daerah.</p><p>Batas pengumpulan berkas CV dan transkrip sementara: <strong>10 Januari 2027</strong>.</p>',
                'type' => PostType::Info,
                'status' => PostStatus::Published,
                'is_important' => true,
                'is_pinned' => true,
                'published_at' => now()->subDays(1),
                'expired_at' => now()->addDays(25),
                'tags' => ['Magang', 'MBKM'],
            ],
            [
                'user' => $dosen2,
                'category' => 'akademik',
                'semester' => $semAktif,
                'title' => 'Perubahan Ruang Kuliah Manajemen Proyek TI Kelas A',
                'body' => '<p>Untuk pertemuan persiapan presentasi UAS minggu ini, kelas Manajemen Proyek TI dipindahkan dari Ruang B201 ke <strong>Lab Rekayasa Perangkat Lunak Gedung TI Lt. 2</strong> pukul 10.00 WITA.</p>',
                'type' => PostType::Pengumuman,
                'status' => PostStatus::Published,
                'is_important' => false,
                'is_pinned' => false,
                'published_at' => now()->subHours(18),
                'expired_at' => null,
                'tags' => ['Jadwal'],
            ],
            [
                'user' => $admin,
                'category' => 'beasiswa',
                'semester' => $semAktif,
                'title' => 'Pembukaan Beasiswa Unggulan Riset Mahasiswa Fakultas Teknik',
                'body' => '<p>Fakultas Teknik ULM membuka pendaftaran Beasiswa Unggulan Riset bagi mahasiswa berprestasi dengan IPK minimal 3,50 dan aktif dalam penelitian atau pengembangan perangkat lunak.</p>',
                'type' => PostType::Info,
                'status' => PostStatus::Published,
                'is_important' => false,
                'is_pinned' => false,
                'published_at' => now()->subDays(4),
                'expired_at' => null,
                'tags' => ['Beasiswa', 'Prestasi'],
            ],
            [
                'user' => $mahasiswaList[0],
                'category' => 'karya-mahasiswa',
                'semester' => $semAktif,
                'title' => 'Aplikasi Deteksi Dini Banjir Berbasis IoT Karya Tim Mahasiswa TI',
                'body' => '<p>Tim kami telah menyelesaikan prototipe sistem pemantauan ketinggian air sungai di Banjarmasin menggunakan sensor ultrasonik dan dashboard web real-time.</p><p>Karya ini berhasil meraih Juara 2 pada kompetisi inovasi teknologi tingkat regional Kalimantan.</p>',
                'type' => PostType::Karya,
                'status' => PostStatus::Published,
                'is_important' => false,
                'is_pinned' => false,
                'published_at' => now()->subDays(3),
                'expired_at' => null,
                'tags' => ['Prestasi', 'Laravel'],
            ],
            [
                'user' => $mahasiswaList[1],
                'category' => 'kegiatan-himpunan',
                'semester' => $semAktif,
                'title' => 'Workshop HMTI: Membangun Web Modern dengan Laravel & Tailwind',
                'body' => '<p>Himpunan Mahasiswa Teknologi Informasi (HMTI) mengundang seluruh mahasiswa untuk mengikuti workshop praktikal membangun aplikasi web modern. Kuota terbatas 60 peserta, tersedia e-sertifikat.</p>',
                'type' => PostType::Kegiatan,
                'status' => PostStatus::Pending, // Antrean moderasi siap demo!
                'is_important' => false,
                'is_pinned' => false,
                'published_at' => null,
                'expired_at' => null,
                'tags' => ['HMTI', 'Laravel', 'Seminar'],
            ],
            [
                'user' => $mahasiswaList[2],
                'category' => 'karya-mahasiswa',
                'semester' => $semAktif,
                'title' => 'Desain UI/UX Sistem Informasi Perpustakaan Digital Kampus',
                'body' => '<p>Mengajukan publikasi studi kasus perancangan antarmuka perpustakaan digital menggunakan pendekatan User-Centered Design dan pengujian System Usability Scale (SUS).</p>',
                'type' => PostType::Karya,
                'status' => PostStatus::Pending, // Antrean moderasi ke-2 siap demo!
                'is_important' => false,
                'is_pinned' => false,
                'published_at' => null,
                'expired_at' => null,
                'tags' => ['Prestasi'],
            ],
            [
                'user' => $admin,
                'category' => 'akademik',
                'semester' => $semLalu,
                'title' => 'Pengumuman Yudisium & Nilai Akhir Semester Genap 2025/2026',
                'body' => '<p>Arsip resmi pengumuman yudisium dan rekapitulasi nilai akhir Semester Genap 2025/2026 Program Studi Teknologi Informasi FT ULM.</p>',
                'type' => PostType::Pengumuman,
                'status' => PostStatus::Archived, // Arsip semester lalu!
                'is_important' => false,
                'is_pinned' => false,
                'published_at' => now()->subMonths(5),
                'expired_at' => null,
                'tags' => ['Jadwal'],
            ],
        ];

        $createdPosts = [];
        foreach ($postsSeed as $idx => $item) {
            $slug = Str::slug($item['title']).'-'.($idx + 1);
            $post = Post::updateOrCreate(
                ['slug' => $slug],
                [
                    'user_id' => $item['user']->id,
                    'category_id' => $categories[$item['category']]->id,
                    'semester_id' => $item['semester']->id,
                    'title' => $item['title'],
                    'body' => $item['body'],
                    'type' => $item['type'],
                    'status' => $item['status'],
                    'is_important' => $item['is_important'],
                    'is_pinned' => $item['is_pinned'],
                    'published_at' => $item['published_at'],
                    'expired_at' => $item['expired_at'],
                    'views_count' => $item['status'] === PostStatus::Published ? 25 + ($idx * 12) : 0,
                ]
            );

            $tagIds = collect($item['tags'])->map(fn ($name) => $tags[$name]->id)->all();
            $post->tags()->sync($tagIds);
            $createdPosts[] = $post;
        }

        // 7. Seed Log Moderasi untuk Karya Mahasiswa yang Sudah Terbit
        Moderation::firstOrCreate(
            ['post_id' => $createdPosts[4]->id, 'moderator_id' => $dosen1->id],
            [
                'action' => ModerationAction::Approve,
                'note' => 'Karya informatif dan telah diverifikasi pembimbing.',
                'created_at' => now()->subDays(3),
            ]
        );

        // 8. Seed Interaksi (Like, Komentar, PostRead untuk KPI Median Waktu Baca T3)
        foreach ([$createdPosts[0], $createdPosts[1], $createdPosts[4]] as $post) {
            foreach (array_slice($mahasiswaList, 0, 6) as $mIdx => $mhs) {
                Like::firstOrCreate(['user_id' => $mhs->id, 'post_id' => $post->id]);
                if ($post->published_at) {
                    PostRead::firstOrCreate(
                        ['user_id' => $mhs->id, 'post_id' => $post->id],
                        ['read_at' => $post->published_at->copy()->addMinutes(15 + ($mIdx * 8))]
                    );
                }
            }
        }

        Comment::firstOrCreate(
            ['post_id' => $createdPosts[0]->id, 'user_id' => $mahasiswaList[0]->id],
            ['body' => 'Terima kasih infonya Bu, apakah kartu ujian bisa dicetak langsung dari portal akademik?']
        );
        Comment::firstOrCreate(
            ['post_id' => $createdPosts[0]->id, 'user_id' => $admin->id],
            ['body' => 'Benar Rina, kartu ujian dicetak mandiri mulai H-3 sebelum jadwal UAS dimulai.']
        );

        // 9. Seed Notifikasi In-App
        foreach (array_slice($mahasiswaList, 0, 3) as $mhs) {
            AppNotification::firstOrCreate(
                ['user_id' => $mhs->id, 'title' => 'Pengumuman Penting Baru'],
                [
                    'id' => (string) Str::uuid(),
                    'type' => 'new_announcement',
                    'body' => 'Jadwal Resmi UAS Semester Ganjil 2026/2027 telah diterbitkan.',
                    'url' => '/posts/'.$createdPosts[0]->id,
                    'read_at' => null,
                    'created_at' => now()->subHours(2),
                ]
            );
        }

        // 10. Seed Activity Logs
        ActivityLog::firstOrCreate(
            ['user_id' => $admin->id, 'action' => 'post.published', 'subject_id' => $createdPosts[0]->id],
            [
                'subject_type' => Post::class,
                'properties' => ['title' => $createdPosts[0]->title],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Seeder/1.0',
                'created_at' => now()->subDays(2),
            ]
        );
    }
}
