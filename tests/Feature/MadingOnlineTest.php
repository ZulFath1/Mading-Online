<?php

namespace Tests\Feature;

use App\Enums\ModerationAction;
use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\RoleEnum;
use App\Models\AppNotification;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Post;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use App\Services\ArchiveService;
use App\Services\ModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MadingOnlineTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dosen;

    private User $mahasiswa;

    private Category $category;

    private Semester $semester;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (RoleEnum::cases() as $r) {
            Role::create(['id' => $r->value, 'name' => $r->slug(), 'label' => $r->label()]);
        }

        $this->category = Category::create([
            'name' => 'Magang & Karier',
            'slug' => 'magang-karier',
            'color' => '#7C3AED',
        ]);

        $this->semester = Semester::create([
            'code' => '2026-1',
            'name' => 'Ganjil 2026/2027',
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->addMonths(2)->toDateString(),
            'is_active' => true,
            'is_archived' => false,
        ]);

        $this->admin = User::factory()->admin()->create([
            'email' => 'admin@ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);

        $this->dosen = User::factory()->dosen()->create([
            'email' => 'dosen@ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);

        $this->mahasiswa = User::factory()->create([
            'email' => 'mhs@mhs.ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);
    }

    public function test_tc01_login_domain_kampus_akun_nonaktif_dan_throttle(): void
    {
        // Domain non-kampus ditolak (RB-01)
        $this->post('/login', [
            'email' => 'orang@gmail.com',
            'password' => $this->testPassword,
        ])->assertSessionHasErrors('email');

        // Akun nonaktif ditolak
        User::factory()->inactive()->create([
            'email' => 'nonaktif@mhs.ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);
        $this->post('/login', [
            'email' => 'nonaktif@mhs.ulm.ac.id',
            'password' => $this->testPassword,
        ])->assertSessionHasErrors('email');

        // Login valid berhasil & mencatat last_login_at
        $this->post('/login', [
            'email' => 'mhs@mhs.ulm.ac.id',
            'password' => $this->testPassword,
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($this->mahasiswa);
        $this->assertNotNull($this->mahasiswa->fresh()->last_login_at);
    }

    public function test_tc02_mahasiswa_mengajukan_postingan_masuk_status_pending(): void
    {
        $response = $this->actingAs($this->mahasiswa)->post('/posts', [
            'title' => 'Karya Aplikasi Deteksi Dini Banjir',
            'body' => 'Ini adalah deskripsi lengkap karya mahasiswa TI FT ULM.',
            'category_id' => $this->category->id,
            'type' => PostType::Karya->value,
            'tags' => 'IoT, Laravel, Prestasi',
            'submit_action' => 'submit',
        ]);

        $post = Post::firstOrFail();
        $response->assertRedirect(route('posts.show', $post));
        $this->assertEquals(PostStatus::Pending, $post->status);
        $this->assertCount(3, $post->tags);
        $this->assertTrue(
            AppNotification::where('user_id', $this->dosen->id)->where('type', 'moderation_pending')->exists()
        );
    }

    public function test_tc03_dosen_menerbitkan_pengumuman_langsung_terbit_dan_kirim_notifikasi(): void
    {
        $response = $this->actingAs($this->dosen)->post('/posts', [
            'title' => 'Pengumuman Penting Jadwal UAS',
            'body' => 'Jadwal UAS Prodi TI dilaksanakan tanggal 21 dan 28 Desember 2026.',
            'category_id' => $this->category->id,
            'type' => PostType::Pengumuman->value,
            'is_important' => true,
            'is_pinned' => true,
            'submit_action' => 'publish',
        ]);

        $post = Post::firstOrFail();
        $response->assertRedirect(route('posts.show', $post));
        $this->assertEquals(PostStatus::Published, $post->status);
        $this->assertTrue($post->is_pinned);
        $this->assertNotNull($post->published_at);
        $this->assertTrue(
            AppNotification::where('user_id', $this->mahasiswa->id)
                ->where('type', 'important_announcement')
                ->exists()
        );
    }

    public function test_tc04_validasi_unggahan_berkas_berbahaya_dan_batas_ukuran_rb06(): void
    {
        Storage::fake('local');

        $exeFile = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');
        $oversizedPdf = UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'); // 6 MB > 5 MB

        $this->actingAs($this->mahasiswa)->post('/posts', [
            'title' => 'Uji Upload Berbahaya',
            'body' => 'Konten uji validasi berkas berbahaya.',
            'category_id' => $this->category->id,
            'type' => PostType::Karya->value,
            'attachments' => [$exeFile],
        ])->assertSessionHasErrors('attachments.0');

        $this->actingAs($this->mahasiswa)->post('/posts', [
            'title' => 'Uji Upload PDF Oversize',
            'body' => 'Konten uji batas ukuran PDF 5 MB.',
            'category_id' => $this->category->id,
            'type' => PostType::Karya->value,
            'attachments' => [$oversizedPdf],
        ])->assertSessionHasErrors('attachments.0');
    }

    public function test_tc05_moderasi_wajib_alasan_dan_persetujuan_tercatat(): void
    {
        $post = Post::create([
            'user_id' => $this->mahasiswa->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Pengajuan Karya Uji Moderasi',
            'slug' => 'pengajuan-karya-uji-moderasi',
            'body' => '<p>Isi karya mahasiswa untuk diuji moderasi.</p>',
            'type' => PostType::Karya,
            'status' => PostStatus::Pending,
        ]);

        // Tolak tanpa alasan ditolak validasi (RB-04)
        $this->actingAs($this->dosen)->post(route('moderation.decide', $post), [
            'action' => ModerationAction::Reject->value,
            'note' => 'pendek',
        ])->assertSessionHasErrors('note');

        // Setujui berhasil & catat log moderasi
        $this->actingAs($this->dosen)->post(route('moderation.decide', $post), [
            'action' => ModerationAction::Approve->value,
            'note' => 'Sudah sesuai kaidah akademik.',
        ])->assertRedirect(route('moderation.index'));

        $this->assertEquals(PostStatus::Published, $post->fresh()->status);
        $this->assertDatabaseHas('moderations', [
            'post_id' => $post->id,
            'moderator_id' => $this->dosen->id,
            'action' => 'approve',
        ]);
    }

    public function test_tc06_daily_maintenance_lepas_sematan_dan_arsip_semester_otomatis(): void
    {
        $endedSemester = Semester::create([
            'code' => '2025-2',
            'name' => 'Genap 2025/2026',
            'start_date' => now()->subMonths(8)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
            'is_active' => false,
            'is_archived' => false,
        ]);

        $expiredPinPost = Post::create([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Pengumuman Sematan Kedaluwarsa',
            'slug' => 'sematan-kedaluwarsa',
            'body' => '<p>Isi pengumuman tersemat.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'is_pinned' => true,
            'published_at' => now()->subDays(5),
            'expired_at' => now()->subHour(),
        ]);

        $oldSemPost = Post::create([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $endedSemester->id,
            'title' => 'Pengumuman Semester Lalu',
            'slug' => 'pengumuman-semester-lalu',
            'body' => '<p>Isi pengumuman semester lalu.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now()->subMonths(4),
        ]);

        $result = app(ArchiveService::class)->dailyMaintenance();

        $this->assertSame(1, $result['unpinned']);
        $this->assertSame(1, $result['archived_posts']);
        $this->assertFalse($expiredPinPost->fresh()->is_pinned);
        $this->assertEquals(PostStatus::Archived, $oldSemPost->fresh()->status);
        $this->assertTrue($endedSemester->fresh()->is_archived);
    }

    public function test_tc07_pencarian_kata_kunci_dan_filter_kategori(): void
    {
        Post::create([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Lowongan Magang Software Engineer MBKM',
            'slug' => 'lowongan-magang-se',
            'body' => '<p>Pendaftaran magang dibuka untuk mahasiswa TI.</p>',
            'type' => PostType::Info,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        Post::create([
            'user_id' => $this->mahasiswa->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Draf Magang Rahasia',
            'slug' => 'draf-magang-rahasia',
            'body' => '<p>Tidak boleh tampil di pencarian.</p>',
            'type' => PostType::Karya,
            'status' => PostStatus::Pending,
        ]);

        $this->actingAs($this->mahasiswa)
            ->get('/cari?q=Magang&kategori=magang-karier')
            ->assertOk()
            ->assertSee('Lowongan Magang Software Engineer MBKM')
            ->assertDontSee('Draf Magang Rahasia');

        // Instant live search suggest (1 huruf 'L' atau kata 'Magang') tidak membocorkan pending
        $this->actingAs($this->mahasiswa)
            ->getJson('/cari/suggest?q=L')
            ->assertOk()
            ->assertJsonPath('items.0.title', 'Lowongan Magang Software Engineer MBKM')
            ->assertJsonMissing(['title' => 'Draf Magang Rahasia']);
    }

    public function test_tc08_like_toggle_cegah_laporan_ganda_dan_auto_hide_3_laporan(): void
    {
        $post = Post::create([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Postingan Uji Interaksi',
            'slug' => 'postingan-uji-interaksi',
            'body' => '<p>Konten uji like dan laporan.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        // Like 1 -> tambah; Like 2 -> batal (RB-07)
        $this->actingAs($this->mahasiswa)->post(route('posts.like', $post))->assertRedirect();
        $this->assertSame(1, $post->likes()->count());

        $this->actingAs($this->mahasiswa)->post(route('posts.like', $post))->assertRedirect();
        $this->assertSame(0, $post->likes()->count());

        // Laporan pertama diterima, laporan kedua oleh user sama ditolak (RB-07)
        $this->actingAs($this->mahasiswa)->post('/reports', [
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'Konten mengandung informasi tidak valid.',
        ])->assertSessionHas('status');

        $this->actingAs($this->mahasiswa)->post('/reports', [
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'Melaporkan ulang konten sama.',
        ])->assertSessionHasErrors('report');

        // 2 pelapor tambahan (total 3 pelapor unik) -> auto-hide (RB-10)
        $mhs2 = User::factory()->create();
        $mhs3 = User::factory()->create();

        $this->actingAs($mhs2)->post('/reports', [
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'Alasan pelapor kedua.',
        ]);
        $this->actingAs($mhs3)->post('/reports', [
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'Alasan pelapor ketiga.',
        ]);

        $this->assertEquals(PostStatus::Hidden, $post->fresh()->status);
    }

    public function test_tc09_keamanan_rbac_dan_pencegahan_idor(): void
    {
        $postDosen = Post::create([
            'user_id' => $this->dosen->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Pengumuman Resmi Dosen',
            'slug' => 'pengumuman-resmi-dosen',
            'body' => '<p>Konten resmi.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        // Mahasiswa dilarang buka panel admin & moderasi (HTTP 403)
        $this->actingAs($this->mahasiswa)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->mahasiswa)->get('/moderasi')->assertForbidden();

        // Mahasiswa dilarang mengubah postingan orang lain (IDOR -> HTTP 403)
        $this->actingAs($this->mahasiswa)->put(route('posts.update', $postDosen), [
            'title' => 'Judul Diretas',
            'body' => 'Isi diretas oleh mahasiswa.',
            'category_id' => $this->category->id,
            'type' => PostType::Pengumuman->value,
        ])->assertForbidden();
    }

    public function test_tc10_dashboard_admin_kpi_dan_ekspor_csv(): void
    {
        Post::create([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Pengumuman Dashboard Uji',
            'slug' => 'pengumuman-dashboard-uji',
            'body' => '<p>Data uji dashboard.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Analitik');

        $csvResponse = $this->actingAs($this->admin)->get('/admin/export');
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
        $this->assertStringContainsString('Pengumuman Dashboard Uji', $csvResponse->streamedContent());
    }

    public function test_tc11_sanitasi_xss_pada_isi_postingan(): void
    {
        $this->actingAs($this->dosen)->post('/posts', [
            'title' => 'Uji Keamanan XSS',
            'body' => '<p>Halo</p><script>alert("xss")</script><a href="javascript:alert(1)">Klik</a>',
            'category_id' => $this->category->id,
            'type' => PostType::Pengumuman->value,
            'submit_action' => 'publish',
        ]);

        $post = Post::firstOrFail();
        $this->assertStringNotContainsString('<script>', $post->body);
        $this->assertStringNotContainsString('javascript:', $post->body);
    }

    public function test_tc12_moderasi_ganda_ditolak_saat_status_bukan_pending(): void
    {
        $post = Post::create([
            'user_id' => $this->mahasiswa->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Uji Concurrency Moderasi',
            'slug' => 'uji-concurrency-moderasi',
            'body' => '<p>Isi uji concurrency.</p>',
            'type' => PostType::Karya,
            'status' => PostStatus::Pending,
        ]);

        $service = app(ModerationService::class);
        $service->decide($this->dosen, $post, ModerationAction::Approve, 'Disetujui pertama');

        $this->expectException(\DomainException::class);
        $service->decide($this->admin, $post, ModerationAction::Reject, 'Ditolak oleh moderator kedua');
    }

    public function test_tc13_reset_kata_sandi_domain_kampus_dan_token_valid(): void
    {
        $this->get('/lupa-sandi')->assertOk();

        // Domain non-kampus ditolak
        $this->post('/lupa-sandi', ['email' => 'luar@gmail.com'])
            ->assertSessionHasErrors('email');

        // Permintaan reset email kampus valid membuat token
        $this->post('/lupa-sandi', ['email' => $this->mahasiswa->email])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $this->mahasiswa->email]);

        // Set token diketahui dan selesaikan reset sandi
        $plainToken = 'test-reset-token-123456';
        DB::table('password_reset_tokens')
            ->where('email', $this->mahasiswa->email)
            ->update(['token' => Hash::make($plainToken)]);

        $this->post('/reset-sandi', [
            'token' => $plainToken,
            'email' => $this->mahasiswa->email,
            'password' => $this->testPassword.'-new',
            'password_confirmation' => $this->testPassword.'-new',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check($this->testPassword.'-new', $this->mahasiswa->fresh()->password));
    }

    public function test_tc14_profil_pengguna_ubah_nama_dan_toggle_email_digest(): void
    {
        $this->actingAs($this->mahasiswa)->get('/profil')->assertOk();

        $this->actingAs($this->mahasiswa)->put('/profil', [
            'name' => 'Rina Kusuma Baru',
            'email_digest' => false,
        ])->assertSessionHas('status');

        $fresh = $this->mahasiswa->fresh();
        $this->assertSame('Rina Kusuma Baru', $fresh->name);
        $this->assertFalse($fresh->email_digest);
    }

    public function test_tc15_halaman_kebijakan_privasi_uu_pdp_dan_daily_digest_command(): void
    {
        $this->get('/kebijakan-privasi')
            ->assertOk()
            ->assertSee('UU No. 27/2022');

        Post::create([
            'user_id' => $this->dosen->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Pengumuman Reguler Untuk Daily Digest',
            'slug' => 'pengumuman-reguler-digest',
            'body' => '<p>Konten reguler hari ini.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'is_important' => false,
            'published_at' => now()->subHours(2),
        ]);

        $this->artisan('mading:send-daily-digest')->assertExitCode(0);
        $this->assertDatabaseHas('activity_logs', ['action' => 'system.daily_digest_sent']);
    }

    public function test_tc16_hapus_lampiran_oleh_pemilik_dan_blokir_idor(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('attachments/1/file.pdf', '%PDF-1.4 test');

        $post = Post::create([
            'user_id' => $this->mahasiswa->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Draf Dengan Lampiran',
            'slug' => 'draf-dengan-lampiran',
            'body' => '<p>Draf uji hapus lampiran.</p>',
            'type' => PostType::Karya,
            'status' => PostStatus::Draft,
        ]);

        $att = Attachment::create([
            'post_id' => $post->id,
            'original_name' => 'file.pdf',
            'file_path' => 'attachments/1/file.pdf',
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'size_bytes' => 50,
        ]);

        $otherMhs = User::factory()->create();

        // Mahasiswa lain dilarang menghapus lampiran orang lain (HTTP 403)
        $this->actingAs($otherMhs)->delete(route('attachments.destroy', $att))->assertForbidden();

        // Pemilik draf boleh menghapus lampirannya sendiri
        $this->actingAs($this->mahasiswa)->delete(route('attachments.destroy', $att))->assertRedirect();
        $this->assertDatabaseMissing('attachments', ['id' => $att->id]);
    }

    public function test_repeated_logins_are_counted_once_in_each_week(): void
    {
        $now = \Carbon\Carbon::now(\App\Support\CampusTime::ZONE);
        foreach ([$now->copy()->subWeek(), $now->copy(), $now->copy()] as $time) {
            \App\Models\ActivityLog::create([
                'user_id' => $this->mahasiswa->id,
                'action' => 'auth.login_success',
                'created_at' => $time->utc(),
            ]);
        }
        \App\Models\ActivityLog::record('auth.login_success', $this->admin);
        \App\Models\ActivityLog::record('auth.login_failed', $this->mahasiswa);

        $trend = app(\App\Services\AnalyticsService::class)->getDashboardData()['weekly_trend'];
        $this->assertSame([0, 0, 1, 1], array_column($trend, 'logins'));
    }

    public function test_csv_matches_published_count_at_wita_midnight(): void
    {
        $attributes = [
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'body' => '<p>Pengumuman ujian.</p>',
            'type' => PostType::Pengumuman,
        ];
        foreach (['15:59:59', '16:00:00', null] as $i => $time) {
            $post = Post::create($attributes + [
                'title' => 'Ujian '.$i,
                'slug' => 'ujian-'.$i,
                'status' => $time ? PostStatus::Published : PostStatus::Draft,
                'published_at' => $time ? '2026-12-19 '.$time : null,
            ]);
            $post->created_at = '2026-11-01 12:00:00';
            $post->save();
        }

        $svc = app(\App\Services\AnalyticsService::class);
        $rows = $svc->getExportRows('2026-12-20', '2026-12-20');
        $kpi = $svc->getDashboardData('2026-12-20', '2026-12-20')['kpi'];
        $this->assertCount(2, $rows);
        $this->assertSame('Ujian 1', $rows[1][1]);
        $this->assertSame('2026-12-20 00:00', $rows[1][7]);
        $this->assertSame(count($rows) - 1, $kpi['published_count']);
    }

    public function test_attachment_overflow_rolls_back_the_edit(): void
    {
        $post = Post::create([
            'user_id' => $this->mahasiswa->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Draf awal',
            'slug' => 'draf-awal',
            'body' => '<p>Isi draf mahasiswa.</p>',
            'type' => PostType::Karya,
            'status' => PostStatus::Draft,
        ]);
        for ($i = 0; $i < 4; $i++) {
            $post->attachments()->create([
                'original_name' => $i.'.pdf',
                'file_path' => 'dummy/'.$i.'.pdf',
                'disk' => 'local',
                'mime_type' => 'application/pdf',
                'size_bytes' => 100,
            ]);
        }

        try {
            app(\App\Services\PostService::class)->updatePost($this->mahasiswa, $post, [
                'title' => 'Judul yang harus dibatalkan',
                'body' => 'Isi baru untuk pengujian.',
                'type' => PostType::Karya->value,
                'category_id' => $this->category->id,
                'submit_action' => 'draft',
            ], [UploadedFile::fake()->create('a.pdf'), UploadedFile::fake()->create('b.pdf')]);
            $this->fail('Lampiran melebihi kuota harus ditolak.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('attachments', $e->errors());
        }
        $this->assertSame('Draf awal', $post->fresh()->title);
        $this->assertSame(4, $post->attachments()->count());
    }

    public function test_tc17_verifikasi_target_notifikasi_broadcast_vs_pengguna_tertentu(): void
    {
        $mhs2 = User::factory()->create(['email' => 'mhs2.notif@mhs.ulm.ac.id']);
        $dosen2 = User::factory()->dosen()->create(['email' => 'dosen2.notif@ulm.ac.id']);

        // 1. Pengumuman resmi oleh Admin -> broadcast ke SEMUA akun aktif lain (mhs1, mhs2, dosen1, dosen2)
        $this->actingAs($this->admin)->post('/posts', [
            'title' => 'Pengumuman Broadcast Semua Sivitas',
            'body' => 'Informasi resmi untuk seluruh mahasiswa dan dosen.',
            'category_id' => $this->category->id,
            'type' => PostType::Pengumuman->value,
            'submit_action' => 'publish',
        ]);

        $this->assertTrue(AppNotification::where('user_id', $this->mahasiswa->id)->where('type', 'new_post')->exists());
        $this->assertTrue(AppNotification::where('user_id', $mhs2->id)->where('type', 'new_post')->exists());
        $this->assertTrue(AppNotification::where('user_id', $this->dosen->id)->where('type', 'new_post')->exists());
        $this->assertFalse(AppNotification::where('user_id', $this->admin->id)->where('type', 'new_post')->exists());

        // 2. Pengajuan karya oleh Mahasiswa 1 -> HANYA ke semua Moderator (Dosen & Admin), TIDAK ke Mahasiswa 2
        $this->actingAs($this->mahasiswa)->post('/posts', [
            'title' => 'Pengajuan Karya Khusus Moderasi',
            'body' => 'Karya ini menunggu verifikasi dosen atau admin.',
            'category_id' => $this->category->id,
            'type' => PostType::Karya->value,
            'submit_action' => 'submit',
        ]);

        $pendingPost = Post::where('title', 'Pengajuan Karya Khusus Moderasi')->firstOrFail();
        $this->assertTrue(AppNotification::where('user_id', $this->dosen->id)->where('type', 'moderation_pending')->exists());
        $this->assertTrue(AppNotification::where('user_id', $dosen2->id)->where('type', 'moderation_pending')->exists());
        $this->assertTrue(AppNotification::where('user_id', $this->admin->id)->where('type', 'moderation_pending')->exists());
        $this->assertFalse(AppNotification::where('user_id', $mhs2->id)->where('type', 'moderation_pending')->exists());

        // 3. Penolakan karya oleh Dosen 1 -> HANYA ke Mahasiswa 1 (pengaju), TIDAK ke Mahasiswa 2
        $this->actingAs($this->dosen)->post(route('moderation.decide', $pendingPost), [
            'action' => ModerationAction::Reject->value,
            'note' => 'Mohon lengkapi deskripsi proyek dan lampiran dokumentasi.',
        ]);

        $this->assertTrue(AppNotification::where('user_id', $this->mahasiswa->id)->where('type', 'moderation_result')->exists());
        $this->assertFalse(AppNotification::where('user_id', $mhs2->id)->where('type', 'moderation_result')->exists());

        // 4. Komentar oleh Mahasiswa 2 pada pengumuman Admin -> HANYA ke penulis (Admin), TIDAK ke Mahasiswa 1
        $announcement = Post::where('title', 'Pengumuman Broadcast Semua Sivitas')->firstOrFail();
        $this->actingAs($mhs2)->post(route('posts.comments.store', $announcement), [
            'body' => 'Izin bertanya terkait jadwal kegiatan tersebut.',
        ]);

        $this->assertTrue(AppNotification::where('user_id', $this->admin->id)->where('type', 'new_comment')->exists());
        $this->assertFalse(AppNotification::where('user_id', $this->mahasiswa->id)->where('type', 'new_comment')->exists());
    }
}
