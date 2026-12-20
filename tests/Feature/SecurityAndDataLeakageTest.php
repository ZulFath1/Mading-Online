<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\RoleEnum;
use App\Models\AppNotification;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityAndDataLeakageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dosen;

    private User $mhs1;

    private User $mhs2;

    private Category $category;

    private Semester $semester;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (RoleEnum::cases() as $r) {
            Role::create(['id' => $r->value, 'name' => $r->slug(), 'label' => $r->label()]);
        }

        $this->category = Category::create([
            'name' => 'Akademik',
            'slug' => 'akademik',
            'color' => '#2563EB',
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
            'nim_nip' => '19850101SECRET01',
            'email' => 'admin.sec@ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);

        $this->dosen = User::factory()->dosen()->create([
            'nim_nip' => '19880412SECRET02',
            'email' => 'dosen.sec@ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);

        $this->mhs1 = User::factory()->create([
            'nim_nip' => '2410817SECRET101',
            'email' => 'mhs1.sec@mhs.ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);

        $this->mhs2 = User::factory()->create([
            'nim_nip' => '2410817SECRET202',
            'email' => 'mhs2.sec@mhs.ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);
    }

    public function test_sec_01_sql_injection_payloads_cannot_bypass_auth_or_leak_drafts(): void
    {
        Post::create([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'DRAF_RAHASIA_INTERNAL_PRODI',
            'slug' => 'draf-rahasia-internal',
            'body' => '<p>Konten rahasia belum terbit.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Draft,
        ]);

        // SQLi pada login ditolak
        $this->post('/login', [
            'email' => "' OR '1'='1'--@ulm.ac.id",
            'password' => "' OR '1'='1",
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // SQLi pada pencarian tidak membocorkan postingan draft
        $this->actingAs($this->mhs1)
            ->get("/cari?q=' OR 1=1 --")
            ->assertOk()
            ->assertDontSee('DRAF_RAHASIA_INTERNAL_PRODI');

        // SQLi pada slug kategori & kode arsip mengembalikan 404 bersih (bukan 500)
        $this->actingAs($this->mhs1)->get("/kategori/' OR 1=1--")->assertNotFound();
        $this->actingAs($this->mhs1)->get("/arsip/' OR 1=1--")->assertNotFound();
    }

    public function test_sec_02_idor_on_draft_posts_attachments_comments_and_notifications_blocked(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('attachments/secret/rahasia.pdf', '%PDF-1.4 secret');

        $draftPost = Post::create([
            'user_id' => $this->mhs1->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Draf Pribadi Mhs 1',
            'slug' => 'draf-pribadi-mhs-1',
            'body' => '<p>Belum boleh dilihat mahasiswa lain.</p>',
            'type' => PostType::Karya,
            'status' => PostStatus::Draft,
        ]);

        $attachment = Attachment::create([
            'post_id' => $draftPost->id,
            'original_name' => 'rahasia.pdf',
            'file_path' => 'attachments/secret/rahasia.pdf',
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
        ]);

        // Mhs 2 tidak boleh lihat draf Mhs 1 (HTTP 403)
        $this->actingAs($this->mhs2)->get(route('posts.show', $draftPost))->assertForbidden();

        // Mhs 2 tidak boleh unduh lampiran draf Mhs 1 meskipun memiliki signed URL (HTTP 403)
        $this->actingAs($this->mhs2)->get($attachment->signedUrl())->assertForbidden();

        // Bahkan pemilik draf tidak boleh unduh lampiran non-terbit TANPA signed URL valid (STRIDE Info Disclosure)
        $this->actingAs($this->mhs1)->get(route('attachments.download', $attachment))->assertForbidden();

        // Mhs 2 tidak boleh menghapus komentar milik Mhs 1
        $pubPost = Post::create([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Pengumuman Umum',
            'slug' => 'pengumuman-umum-sec',
            'body' => '<p>Konten publik.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        $comment = Comment::create([
            'post_id' => $pubPost->id,
            'user_id' => $this->mhs1->id,
            'body' => 'Komentar resmi Mhs 1',
        ]);

        $this->actingAs($this->mhs2)->delete(route('comments.destroy', $comment))->assertForbidden();

        // Mhs 2 tidak boleh membaca/mengubah notifikasi milik Mhs 1 (HTTP 404)
        $notif = AppNotification::create([
            'id' => (string) Str::uuid(),
            'user_id' => $this->mhs1->id,
            'type' => 'moderation_result',
            'title' => 'Notifikasi Privat Mhs 1',
            'body' => 'Pesan privat',
            'url' => '/',
            'created_at' => now(),
        ]);

        $this->actingAs($this->mhs2)->patch(route('notifications.read', $notif->id))->assertNotFound();
    }

    public function test_sec_03_mass_assignment_and_privilege_escalation_in_post_creation_blocked(): void
    {
        $this->actingAs($this->mhs1)->post('/posts', [
            'title' => 'Percobaan Escalation Mahasiswa',
            'body' => 'Mahasiswa mencoba memaksa status published, pin, important, dan user_id admin.',
            'category_id' => $this->category->id,
            'type' => PostType::Pengumuman->value,
            'submit_action' => 'publish', // dipaksa publish
            'status' => 'published',
            'is_pinned' => 1,
            'is_important' => 1,
            'user_id' => $this->admin->id,
            'views_count' => 99999,
        ])->assertStatus(302);

        $post = Post::firstOrFail();

        // Semua field sensitif wajib ditolak / ditimpa sesuai peran Mahasiswa (RB-02)
        $this->assertSame($this->mhs1->id, $post->user_id);
        $this->assertEquals(PostStatus::Pending, $post->status);
        $this->assertFalse($post->is_pinned);
        $this->assertFalse($post->is_important);
        $this->assertSame(0, $post->views_count);
    }

    public function test_sec_04_vertical_privilege_escalation_for_dosen_and_guest_blocked(): void
    {
        // Guest wajib dialihkan ke /login untuk semua rute terproteksi
        foreach (['/', '/posts/create', '/cari', '/arsip', '/notifikasi', '/moderasi', '/admin/dashboard', '/admin/export'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }

        // Dosen (bukan Admin) wajib ditolak HTTP 403 pada seluruh rute /admin/*
        foreach (['/admin/dashboard', '/admin/export', '/admin/users', '/admin/categories', '/admin/semesters', '/admin/reports'] as $uri) {
            $this->actingAs($this->dosen)->get($uri)->assertForbidden();
        }
    }

    public function test_sec_05_uu_pdp_data_leakage_nim_nip_and_password_never_exposed(): void
    {
        $post = Post::create([
            'user_id' => $this->mhs1->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Karya Mahasiswa Uji Privasi UU PDP',
            'slug' => 'karya-uji-privasi',
            'body' => '<p>Konten karya publik mahasiswa.</p>',
            'type' => PostType::Karya,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        // Serialisasi array/JSON User tidak boleh membocorkan nim_nip, password, remember_token
        $serialized = $this->mhs1->toArray();
        $this->assertArrayNotHasKey('nim_nip', $serialized);
        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertArrayNotHasKey('remember_token', $serialized);

        // Halaman HTML publik tidak boleh menampilkan NIM/NIP maupun hash password
        foreach (['/', route('posts.show', $post, false), '/cari?q=Privasi', '/arsip/2026-1'] as $uri) {
            $this->actingAs($this->mhs2)
                ->get($uri)
                ->assertOk()
                ->assertDontSee('2410817SECRET101')
                ->assertDontSee('19850101SECRET01')
                ->assertDontSee('$2y$');
        }
    }

    public function test_sec_06_csv_formula_injection_neutralized_on_export(): void
    {
        Post::create([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => "=CMD|' /C calc'!A0",
            'slug' => 'csv-formula-injection',
            'body' => '<p>Uji CWE-1236 CSV injection.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        $csv = $this->actingAs($this->admin)->get('/admin/export')->streamedContent();

        // Sel yang diawali '=' harus dinetralkan dengan awalan tanda kutip tunggal (')
        $this->assertStringContainsString("'=CMD|", $csv);
    }

    public function test_sec_07_mime_spoofing_php_disguised_as_jpg_rejected(): void
    {
        Storage::fake('local');

        $tmpPath = storage_path('framework/testing/webshell_spoof.jpg');
        @mkdir(dirname($tmpPath), 0777, true);
        file_put_contents($tmpPath, '<?php system($_GET["cmd"]); ?>');

        try {
            $spoofedPhp = new UploadedFile($tmpPath, 'webshell.jpg', 'image/jpeg', null, true);

            $this->actingAs($this->mhs1)->post('/posts', [
                'title' => 'Uji Upload Webshell Menyamar JPG',
                'body' => 'Menguji penolakan MIME palsu saat ekstensi .jpg berisi skrip PHP.',
                'category_id' => $this->category->id,
                'type' => PostType::Karya->value,
                'attachments' => [$spoofedPhp],
            ])->assertSessionHasErrors('attachments.0');
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_sec_08_owasp_security_headers_present(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_sec_09_session_fixation_prevented_on_login_and_invalidated_on_logout(): void
    {
        $this->get('/login');
        $sessionBefore = session()->getId();

        $this->post('/login', [
            'email' => 'mhs1.sec@mhs.ulm.ac.id',
            'password' => $this->testPassword,
        ])->assertRedirect('/');

        $sessionAfterLogin = session()->getId();
        $this->assertNotSame($sessionBefore, $sessionAfterLogin);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNotSame($sessionAfterLogin, session()->getId());
    }

    public function test_sec_10_open_redirect_on_notification_blocked(): void
    {
        $evilNotif = AppNotification::create([
            'id' => (string) Str::uuid(),
            'user_id' => $this->mhs1->id,
            'type' => 'test',
            'title' => 'Uji Open Redirect',
            'body' => 'Tautan phishing eksternal',
            'url' => 'https://phishing.evil.test/steal',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->mhs1)
            ->from('/notifikasi')
            ->patch(route('notifications.read', $evilNotif->id));

        $response->assertRedirect('/notifikasi');
        $this->assertStringNotContainsString('phishing.evil.test', (string) $response->headers->get('Location'));
    }
}
