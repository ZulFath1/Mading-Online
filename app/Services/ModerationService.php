<?php

namespace App\Services;

use App\Enums\ModerationAction;
use App\Enums\PostStatus;
use App\Models\ActivityLog;
use App\Models\Moderation;
use App\Models\Post;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ModerationService
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Prosedur inti Moderate() dengan Row-Level Locking (SELECT ... FOR UPDATE)
     * untuk mencegah race condition saat dua moderator membuka antrean yang sama.
     */
    public function decide(User $moderator, Post $post, ModerationAction $action, ?string $note = null): Post
    {
        $cleanNote = $note !== null ? trim($note) : null;

        if (in_array($action, [ModerationAction::Reject, ModerationAction::Revise], true)) {
            if (mb_strlen((string) $cleanNote) < 10) {
                throw ValidationException::withMessages([
                    'note' => 'Alasan penolakan atau revisi wajib minimal 10 karakter (RB-04).',
                ]);
            }
        }

        $updatedPost = DB::transaction(function () use ($moderator, $post, $action, $cleanNote) {
            $lockedPost = Post::whereKey($post->id)->lockForUpdate()->firstOrFail();

            if ($lockedPost->status !== PostStatus::Pending) {
                throw new DomainException('Postingan ini sudah diproses oleh moderator lain.');
            }

            $newStatus = match ($action) {
                ModerationAction::Approve => PostStatus::Published,
                ModerationAction::Reject => PostStatus::Rejected,
                ModerationAction::Revise => PostStatus::Draft,
            };

            $lockedPost->update([
                'status' => $newStatus,
                'published_at' => $action === ModerationAction::Approve ? now() : null,
            ]);

            Moderation::create([
                'post_id' => $lockedPost->id,
                'moderator_id' => $moderator->id,
                'action' => $action,
                'note' => $cleanNote,
                'created_at' => now(),
            ]);

            ActivityLog::record('post.moderated', $moderator, $lockedPost, [
                'action' => $action->value,
                'new_status' => $newStatus->value,
            ]);

            return $lockedPost;
        });

        $this->notificationService->onPostModerated($updatedPost, $action, $cleanNote);

        if ($action === ModerationAction::Approve) {
            $this->notificationService->onPostPublished($updatedPost);
            Cache::forget('home_feed_pinned');
        }

        return $updatedPost;
    }
}
