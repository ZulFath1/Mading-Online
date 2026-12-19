<?php

namespace App\Services;

use App\Enums\ModerationAction;
use App\Enums\RoleEnum;
use App\Models\AppNotification;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NotificationService
{
    /**
     * Prosedur OnPostPublished() (BAB VIII .docx):
     * - Chunking 200 penerima aktif untuk notifikasi in-app.
     * - Pengiriman email segera hanya untuk pengumuman penting (is_important = true).
     */
    public function onPostPublished(Post $post): void
    {
        $now = now();
        $title = $post->is_important ? 'Pengumuman Penting Baru' : 'Informasi Baru di Mading Online';
        $body = Str::limit($post->title, 200);
        $url = route('posts.show', $post, false);

        User::query()
            ->where('is_active', true)
            ->where('id', '!=', $post->user_id)
            ->select(['id', 'email', 'name'])
            ->chunkById(200, function ($users) use ($title, $body, $url, $now, $post): void {
                $rows = [];
                foreach ($users as $user) {
                    $rows[] = [
                        'id' => (string) Str::uuid(),
                        'user_id' => $user->id,
                        'type' => $post->is_important ? 'important_announcement' : 'new_post',
                        'title' => $title,
                        'body' => $body,
                        'url' => $url,
                        'read_at' => null,
                        'created_at' => $now,
                    ];
                }

                if (! empty($rows)) {
                    AppNotification::insert($rows);
                }

                // Email adapter (Mailpit/Mailtrap/Log di demo lokal — CR-02) ke seluruh penerima dalam chunk
                if ($post->is_important) {
                    foreach ($users as $user) {
                        try {
                            Mail::raw(
                                "Halo {$user->name},\n\nTerdapat pengumuman penting baru di Mading Online Prodi TI FT ULM:\n\"{$post->title}\"\n\nBuka selengkapnya di: ".url($url),
                                function ($message) use ($user, $post): void {
                                    $message->to($user->email)
                                        ->subject('[Mading TI ULM - Penting] '.$post->title);
                                }
                            );
                        } catch (\Throwable $e) {
                            Log::warning('Gagal mengirim email pengumuman penting (fallback dicatat)', [
                                'email' => $user->email,
                                'post_id' => $post->id,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }
            });
    }

    public function onPostSubmitted(Post $post): void
    {
        $moderators = User::where('is_active', true)
            ->whereIn('role_id', [RoleEnum::Admin->value, RoleEnum::Dosen->value])
            ->get(['id']);

        $now = now();
        $rows = [];
        foreach ($moderators as $mod) {
            $rows[] = [
                'id' => (string) Str::uuid(),
                'user_id' => $mod->id,
                'type' => 'moderation_pending',
                'title' => 'Pengajuan Postingan Baru',
                'body' => Str::limit($post->title, 200).' menunggu moderasi.',
                'url' => route('moderation.index', [], false),
                'read_at' => null,
                'created_at' => $now,
            ];
        }

        if (! empty($rows)) {
            AppNotification::insert($rows);
        }
    }

    public function onPostModerated(Post $post, ModerationAction $action, ?string $note = null): void
    {
        $title = match ($action) {
            ModerationAction::Approve => 'Postingan Anda Disetujui',
            ModerationAction::Reject => 'Postingan Anda Ditolak',
            ModerationAction::Revise => 'Postingan Anda Memerlukan Revisi',
        };

        $body = $note
            ? Str::limit("\"{$post->title}\" — Catatan: {$note}", 240)
            : Str::limit("\"{$post->title}\" telah disetujui dan diterbitkan.", 240);

        AppNotification::create([
            'id' => (string) Str::uuid(),
            'user_id' => $post->user_id,
            'type' => 'moderation_result',
            'title' => $title,
            'body' => $body,
            'url' => route('posts.show', $post, false),
            'read_at' => null,
            'created_at' => now(),
        ]);
    }

    public function onNewComment(Comment $comment): void
    {
        $post = $comment->post;
        if (! $post || $post->user_id === $comment->user_id) {
            return;
        }

        $commenterName = $comment->user?->name ?? 'Pengguna';

        AppNotification::create([
            'id' => (string) Str::uuid(),
            'user_id' => $post->user_id,
            'type' => 'new_comment',
            'title' => 'Komentar Baru pada Postingan Anda',
            'body' => Str::limit("{$commenterName} berkomentar pada \"{$post->title}\"", 240),
            'url' => route('posts.show', $post, false).'#comments',
            'read_at' => null,
            'created_at' => now(),
        ]);
    }
}
