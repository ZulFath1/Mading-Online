<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\RoleEnum;
use App\Models\Category;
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

class StressSpamAndUiResilienceTest extends TestCase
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
            'email' => 'admin.stress@ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);

        $this->dosen = User::factory()->dosen()->create([
            'email' => 'dosen.stress@ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);

        $this->mahasiswa = User::factory()->create([
            'email' => 'mhs.stress@mhs.ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);
    }

    public function test_stress_01_login_brute_force_spam_blocked_with_429(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'email' => 'mhs.stress@mhs.ulm.ac.id',
                'password' => 'salah-'.$i,
            ])->assertStatus(302);
        }

        // Percobaan ke-6 dalam 1 menit wajib ditahan dengan HTTP 429
        $this->post('/login', [
            'email' => 'mhs.stress@mhs.ulm.ac.id',
            'password' => 'salah-6',
        ])->assertStatus(429);
    }

    public function test_stress_02_post_creation_spam_blocked_with_429(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->actingAs($this->mahasiswa)->post('/posts', [
                'title' => 'Spam Postingan Ke-'.$i,
                'body' => 'Konten uji rate limiter pembuatan postingan nomor '.$i,
                'category_id' => $this->category->id,
                'type' => PostType::Karya->value,
                'submit_action' => 'submit',
            ])->assertStatus(302);
        }

        // Percobaan ke-11 dalam 1 menit diblokir HTTP 429
        $this->actingAs($this->mahasiswa)->post('/posts', [
            'title' => 'Spam Postingan Ke-11',
            'body' => 'Konten spam ke-11 harus ditolak rate limiter.',
            'category_id' => $this->category->id,
            'type' => PostType::Karya->value,
            'submit_action' => 'submit',
        ])->assertStatus(429);
    }

    public function test_stress_03_comment_and_like_spam_blocked_with_429(): void
    {
        $post = $this->createPublishedPost('Postingan Target Spam Interaksi');

        for ($i = 1; $i <= 10; $i++) {
            $this->actingAs($this->mahasiswa)->post(route('posts.comments.store', $post), [
                'body' => 'Komentar spam ke-'.$i,
            ])->assertStatus(302);
        }

        $this->actingAs($this->mahasiswa)->post(route('posts.comments.store', $post), [
            'body' => 'Komentar spam ke-11',
        ])->assertStatus(429);

        for ($i = 1; $i <= 30; $i++) {
            $this->actingAs($this->mahasiswa)->post(route('posts.like', $post))->assertStatus(302);
        }

        $this->actingAs($this->mahasiswa)->post(route('posts.like', $post))->assertStatus(429);
    }

    public function test_stress_04_ui_breaking_unbroken_strings_and_unicode_render_cleanly(): void
    {
        $unbrokenTitle = str_repeat('W', 150);
        $unbrokenBody = str_repeat('X', 600).' 🚀🔥🎓 '.str_repeat('Y', 400);
        $unbrokenComment = str_repeat('Z', 1000);

        $this->actingAs($this->dosen)->post('/posts', [
            'title' => $unbrokenTitle,
            'body' => $unbrokenBody,
            'category_id' => $this->category->id,
            'type' => PostType::Pengumuman->value,
            'submit_action' => 'publish',
        ])->assertStatus(302);

        $post = Post::firstOrFail();

        $this->actingAs($this->mahasiswa)->post(route('posts.comments.store', $post), [
            'body' => $unbrokenComment,
        ])->assertStatus(302);

        $this->actingAs($this->mahasiswa)->get('/')
            ->assertOk()
            ->assertSee('break-anywhere')
            ->assertSee($unbrokenTitle);

        $this->actingAs($this->mahasiswa)->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('break-anywhere')
            ->assertSee($unbrokenComment);
    }

    public function test_stress_05_css_overlay_injection_and_broken_html_sanitized(): void
    {
        $maliciousHtml = '<div style="position:fixed;inset:0;z-index:99999;background:red"><b><i><table><tr><td>HACKED'
            .'<img src="x" onerror="alert(1)"><svg onload="alert(2)"></svg>'
            .'<iframe src="https://evil.test"></iframe>';

        $this->actingAs($this->dosen)->post('/posts', [
            'title' => 'Uji HTML Rusak & CSS Overlay',
            'body' => $maliciousHtml,
            'category_id' => $this->category->id,
            'type' => PostType::Pengumuman->value,
            'submit_action' => 'publish',
        ])->assertStatus(302);

        $post = Post::firstOrFail();

        $this->assertStringNotContainsString('position:fixed', $post->body);
        $this->assertStringNotContainsString('<iframe', $post->body);
        $this->assertStringNotContainsString('<svg', $post->body);
        $this->assertStringNotContainsString('onerror', $post->body);
        $this->assertStringNotContainsString('<table', $post->body);
        $this->assertStringContainsString('HACKED', $post->body);

        $this->actingAs($this->mahasiswa)->get(route('posts.show', $post))->assertOk();
    }

    public function test_stress_06_fuzzed_query_strings_and_invalid_dates_never_500(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/dashboard?from=not-a-date&to=9999-99-99')
            ->assertOk();

        $this->actingAs($this->admin)
            ->get('/admin/export?from=2027-12-31&to=2025-01-01')
            ->assertOk();

        $this->actingAs($this->mahasiswa)
            ->get('/cari?q=%3Cscript%3Ealert(1)%3C/script%3E&dari=invalid-date&sampai=xyz')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($this->mahasiswa)
            ->get('/?tab=<script>&page=-999')
            ->assertOk();

        $this->actingAs($this->dosen)
            ->get('/moderasi?selected=99999999')
            ->assertOk();
    }

    public function test_stress_07_rb08_max_3_pinned_posts_enforced(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($this->admin)->post('/posts', [
                'title' => 'Pin Aktif Ke-'.$i,
                'body' => 'Konten pengumuman tersemat nomor '.$i,
                'category_id' => $this->category->id,
                'type' => PostType::Pengumuman->value,
                'is_pinned' => true,
                'submit_action' => 'publish',
            ])->assertStatus(302);
        }

        // Sematan ke-4 wajib ditolak (RB-08)
        $this->actingAs($this->admin)->post('/posts', [
            'title' => 'Pin Aktif Ke-4 Harus Ditolak',
            'body' => 'Konten pengumuman tersemat keempat yang melebihi kuota.',
            'category_id' => $this->category->id,
            'type' => PostType::Pengumuman->value,
            'is_pinned' => true,
            'submit_action' => 'publish',
        ])->assertSessionHasErrors('is_pinned');

        $this->assertSame(3, Post::where('is_pinned', true)->count());
    }

    public function test_stress_08_rb05_20_tags_capped_at_5_and_rb06_6_files_rejected(): void
    {
        Storage::fake('local');

        $twentyTags = 'a, b, c, d, e, f, g, h, i, j, a, b, , , k, l, m, n, o, p';
        $this->actingAs($this->mahasiswa)->post('/posts', [
            'title' => 'Uji 20 Tag Sekaligus',
            'body' => 'Memastikan sistem memotong tag pada batas maksimal 5 (RB-05).',
            'category_id' => $this->category->id,
            'type' => PostType::Karya->value,
            'tags' => $twentyTags,
            'submit_action' => 'submit',
        ])->assertStatus(302);

        $post = Post::firstOrFail();
        $this->assertCount(5, $post->tags);

        // 6 berkas PDF (> batas 5 lampiran RB-06) wajib ditolak
        $sixFiles = [];
        for ($i = 1; $i <= 6; $i++) {
            $sixFiles[] = UploadedFile::fake()->create("doc{$i}.pdf", 100, 'application/pdf');
        }

        $this->actingAs($this->mahasiswa)->post('/posts', [
            'title' => 'Uji 6 Lampiran',
            'body' => 'Memastikan unggahan lebih dari 5 berkas ditolak (RB-06).',
            'category_id' => $this->category->id,
            'type' => PostType::Karya->value,
            'attachments' => $sixFiles,
        ])->assertSessionHasErrors('attachments');
    }

    public function test_stress_09_burst_50_requests_under_nfr01_latency(): void
    {
        // Seed 60 postingan untuk simulasi beban feed & pencarian
        $samplePost = null;
        for ($i = 1; $i <= 60; $i++) {
            $p = $this->createPublishedPost('Pengumuman Beban Uji #'.$i);
            if ($i === 1) {
                $samplePost = $p;
            }
        }

        $start = microtime(true);

        for ($i = 0; $i < 50; $i++) {
            $endpoint = match ($i % 4) {
                0 => '/',
                1 => '/cari?q=Beban',
                2 => route('posts.show', $samplePost, false),
                default => '/admin/dashboard',
            };

            $this->actingAs($this->admin)->get($endpoint)->assertOk();
        }

        $elapsedMs = (microtime(true) - $start) * 1000;
        $avgMs = $elapsedMs / 50;

        // NFR-01 target <= 3000 ms per permintaan
        $this->assertLessThan(3000, $avgMs, "Rata-rata waktu respons terlalu lambat: {$avgMs} ms");
    }

    private function createPublishedPost(string $title): Post
    {
        return Post::create([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'body' => '<p>Isi pengumuman untuk pengujian beban dan konsistensi sistem.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now()->subMinutes(5),
        ]);
    }
}
