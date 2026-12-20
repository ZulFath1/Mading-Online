<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\ReportStatus;
use App\Enums\RoleEnum;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BugfixRegressionTest extends TestCase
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
            'email' => 'admin.bug@ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);

        $this->dosen = User::factory()->dosen()->create([
            'email' => 'dosen.bug@ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);

        $this->mahasiswa = User::factory()->create([
            'email' => 'mhs.bug@mhs.ulm.ac.id',
            'password' => Hash::make($this->testPassword),
        ]);
    }

    public function test_bug01_dosen_cannot_edit_or_republish_post_hidden_by_admin(): void
    {
        $hiddenPost = Post::create([
            'user_id' => $this->dosen->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Postingan Dosen Disembunyikan Admin',
            'slug' => 'post-dosen-hidden',
            'body' => '<p>Konten disembunyikan admin.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Hidden,
        ]);

        $this->actingAs($this->dosen)->get(route('posts.edit', $hiddenPost))->assertForbidden();

        $this->actingAs($this->dosen)->put(route('posts.update', $hiddenPost), [
            'title' => 'Coba Terbitkan Ulang',
            'body' => 'Mencoba menerbitkan ulang postingan yang disembunyikan admin.',
            'category_id' => $this->category->id,
            'type' => PostType::Pengumuman->value,
            'submit_action' => 'publish',
        ])->assertForbidden();

        $this->assertEquals(PostStatus::Hidden, $hiddenPost->fresh()->status);
    }

    public function test_bug02_auto_hidden_content_restored_when_all_reports_dismissed_by_admin(): void
    {
        $post = Post::create([
            'user_id' => $this->dosen->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Postingan Tersembunyi Otomatis RB-10',
            'slug' => 'post-auto-hidden-rb10',
            'body' => '<p>Konten valid yang dilaporkan palsu.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        $reporters = [
            $this->mahasiswa,
            User::factory()->create(),
            User::factory()->create(),
        ];

        foreach ($reporters as $rep) {
            $this->actingAs($rep)->post('/reports', [
                'reportable_type' => 'post',
                'reportable_id' => $post->id,
                'reason' => 'Laporan palsu uji pemulihan.',
            ]);
        }

        $this->assertEquals(PostStatus::Hidden, $post->fresh()->status);

        // Admin menolak semua laporan -> postingan otomatis kembali tampil (Published)
        foreach (Report::where('reportable_id', $post->id)->get() as $report) {
            $this->actingAs($this->admin)->patch(route('admin.reports.resolve', $report), [
                'decision' => 'dismiss',
                'handled_note' => 'Laporan tidak terbukti.',
            ])->assertRedirect();
        }

        $this->assertEquals(PostStatus::Published, $post->fresh()->status);
    }

    public function test_bug03_important_email_sent_to_all_users_beyond_60_per_chunk(): void
    {
        // Buat 70 mahasiswa tambahan (total > 60 penerima aktif)
        User::factory()->count(70)->create(['is_active' => true]);

        $sentCount = 0;
        Mail::shouldReceive('raw')
            ->andReturnUsing(function () use (&$sentCount): void {
                $sentCount++;
            });

        $post = Post::create([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Pengumuman Darurat Seluruh Sivitas',
            'slug' => 'pengumuman-darurat-70',
            'body' => '<p>Wajib terkirim ke semua penerima aktif.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'is_important' => true,
            'published_at' => now(),
        ]);

        app(NotificationService::class)->onPostPublished($post);

        // Total aktif selain admin: 1 dosen + 1 mahasiswa awal + 70 mahasiswa baru = 72
        $this->assertSame(72, $sentCount);
    }

    public function test_bug04_admin_reports_page_displays_reported_post_and_comment_content(): void
    {
        $post = Post::create([
            'user_id' => $this->dosen->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Judul Postingan Yang Dilaporkan',
            'slug' => 'judul-post-dilaporkan',
            'body' => '<p>Isi postingan untuk pratinjau laporan admin.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        $comment = Comment::create([
            'post_id' => $post->id,
            'user_id' => $this->mahasiswa->id,
            'body' => 'Teks komentar yang dilaporkan oleh pengguna.',
        ]);

        Report::create([
            'reporter_id' => $this->mahasiswa->id,
            'reportable_type' => Post::class,
            'reportable_id' => $post->id,
            'reason' => 'Alasan laporan postingan.',
            'status' => ReportStatus::Open,
        ]);

        Report::create([
            'reporter_id' => $this->dosen->id,
            'reportable_type' => Comment::class,
            'reportable_id' => $comment->id,
            'reason' => 'Alasan laporan komentar.',
            'status' => ReportStatus::Open,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Judul Postingan Yang Dilaporkan')
            ->assertSee('Teks komentar yang dilaporkan oleh pengguna.');
    }

    public function test_bug05_unpublished_posts_cannot_be_liked_or_reported_by_id(): void
    {
        $draftPost = Post::create([
            'user_id' => $this->mahasiswa->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Draf Belum Terbit',
            'slug' => 'draf-belum-terbit',
            'body' => '<p>Belum terbit.</p>',
            'type' => PostType::Karya,
            'status' => PostStatus::Pending,
        ]);

        $this->actingAs($this->mahasiswa)
            ->post(route('posts.like', $draftPost))
            ->assertForbidden();

        $this->actingAs($this->mahasiswa)
            ->post('/reports', [
                'reportable_type' => 'post',
                'reportable_id' => $draftPost->id,
                'reason' => 'Mencoba melaporkan postingan pending.',
            ])
            ->assertForbidden();
    }

    public function test_bug06_editing_post_preserves_html_text_formatting(): void
    {
        $post = Post::create([
            'user_id' => $this->dosen->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Postingan Berformat HTML',
            'slug' => 'post-berformat-html',
            'body' => '<p>Teks <strong>tebal</strong> dan <em>miring</em>.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        $this->actingAs($this->dosen)
            ->get(route('posts.edit', $post))
            ->assertOk()
            ->assertSee('&lt;strong&gt;tebal&lt;/strong&gt;', false);
    }

    public function test_bug07_deleting_post_also_deletes_physical_attachment_files(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('attachments/99/dokumen.pdf', '%PDF-1.4 content');

        $post = Post::create([
            'user_id' => $this->dosen->id,
            'category_id' => $this->category->id,
            'semester_id' => $this->semester->id,
            'title' => 'Postingan Dengan File Fisik',
            'slug' => 'post-dengan-file-fisik',
            'body' => '<p>Akan dihapus beserta lampirannya.</p>',
            'type' => PostType::Pengumuman,
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        Attachment::create([
            'post_id' => $post->id,
            'original_name' => 'dokumen.pdf',
            'file_path' => 'attachments/99/dokumen.pdf',
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'size_bytes' => 16,
        ]);

        Storage::disk('local')->assertExists('attachments/99/dokumen.pdf');

        $this->actingAs($this->dosen)->delete(route('posts.destroy', $post))->assertRedirect(route('home'));

        Storage::disk('local')->assertMissing('attachments/99/dokumen.pdf');
    }
}
