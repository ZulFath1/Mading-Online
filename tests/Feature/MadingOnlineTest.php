<?php

namespace Tests\Feature;

use App\Enums\ModerationAction;
use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\RoleEnum;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Post;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use App\Services\ArchiveService;
use App\Services\ModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
            'password' => Hash::make('password123'),
        ]);

        $this->dosen = User::factory()->dosen()->create([
            'email' => 'dosen@ulm.ac.id',
            'password' => Hash::make('password123'),
        ]);

        $this->mahasiswa = User::factory()->create([
            'email' => 'mhs@mhs.ulm.ac.id',
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_tc01_login_domain_kampus_akun_nonaktif_dan_throttle(): void
    {
        // Domain non-kampus ditolak (RB-01)
        $this->post('/login', [
            'email' => 'orang@gmail.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        // Akun nonaktif ditolak
        User::factory()->inactive()->create([
            'email' => 'nonaktif@mhs.ulm.ac.id',
            'password' => Hash::make('password123'),
        ]);
        $this->post('/login', [
            'email' => 'nonaktif@mhs.ulm.ac.id',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        // Login valid berhasil & mencatat last_login_at
        $this->post('/login', [
            'email' => 'mhs@mhs.ulm.ac.id',
            'password' => 'password123',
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
}
