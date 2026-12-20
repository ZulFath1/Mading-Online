<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Post;
use App\Models\Semester;
use App\Models\Tag;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PostService
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Prosedur inti SubmitPost (BAB VIII .docx — RB-02, RB-03, RB-05, RB-06, RB-08).
     *
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, string>  $tagNames
     */
    public function submitPost(User $user, array $data, array $files = [], array $tagNames = []): Post
    {
        $wantsPin = $user->isModerator() && ! empty($data['is_pinned']);
        if ($wantsPin) {
            $activePins = Post::where('is_pinned', true)
                ->where('status', PostStatus::Published->value)
                ->count();

            if ($activePins >= 3) {
                throw ValidationException::withMessages([
                    'is_pinned' => 'Maksimal 3 postingan tersemat secara bersamaan di beranda (RB-08). Lepas salah satu sematan terlebih dahulu.',
                ]);
            }
        }

        $semester = Semester::active();
        if (! $semester) {
            $semester = Semester::create([
                'code' => now()->format('Y').'-1',
                'name' => 'Semester Aktif '.now()->format('Y'),
                'start_date' => now()->startOfMonth(),
                'end_date' => now()->addMonths(5),
                'is_active' => true,
                'is_archived' => false,
            ]);
        }

        $submitAction = $data['submit_action'] ?? ($user->isModerator() ? 'publish' : 'submit');

        if ($submitAction === 'draft') {
            $status = PostStatus::Draft;
        } elseif ($user->isMahasiswa()) {
            $status = PostStatus::Pending; // RB-02
        } else {
            $status = PostStatus::Published; // RB-03
        }

        $post = DB::transaction(function () use ($user, $data, $files, $tagNames, $semester, $status, $wantsPin) {
            $baseSlug = Str::slug($data['title']) ?: 'postingan';
            $slug = $baseSlug.'-'.Str::lower(Str::random(6));

            $post = Post::create([
                'user_id' => $user->id,
                'category_id' => (int) $data['category_id'],
                'semester_id' => $semester->id,
                'title' => trim($data['title']),
                'slug' => $slug,
                'body' => HtmlSanitizer::clean($data['body']),
                'type' => $data['type'],
                'status' => $status,
                'is_important' => $user->isModerator() && ! empty($data['is_important']),
                'is_pinned' => $wantsPin && $status === PostStatus::Published,
                'published_at' => $status === PostStatus::Published ? now() : null,
                'expired_at' => $wantsPin && ! empty($data['expired_at']) ? $data['expired_at'] : null,
            ]);

            $this->syncTags($post, $tagNames);
            $this->storeAttachments($post, $files);

            ActivityLog::record('post.created', $user, $post, [
                'status' => $status->value,
                'title' => $post->title,
            ]);

            return $post;
        });

        // Pemicuan event notifikasi di luar transaksi
        if ($status === PostStatus::Pending) {
            $this->notificationService->onPostSubmitted($post);
        } elseif ($status === PostStatus::Published) {
            $this->notificationService->onPostPublished($post);
            Cache::forget('home_feed_pinned');
        }

        return $post;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, string>  $tagNames
     */
    public function updatePost(User $user, Post $post, array $data, array $files = [], array $tagNames = []): Post
    {
        $wantsPin = $user->isModerator() && ! empty($data['is_pinned']);
        if ($wantsPin && ! $post->is_pinned) {
            $activePins = Post::where('is_pinned', true)
                ->where('status', PostStatus::Published->value)
                ->whereKeyNot($post->id)
                ->count();

            if ($activePins >= 3) {
                throw ValidationException::withMessages([
                    'is_pinned' => 'Maksimal 3 postingan tersemat secara bersamaan di beranda (RB-08).',
                ]);
            }
        }

        $submitAction = $data['submit_action'] ?? null;
        $newStatus = $post->status;

        if ($submitAction === 'draft') {
            $newStatus = PostStatus::Draft;
        } elseif ($submitAction === 'submit' && $user->isMahasiswa()) {
            $newStatus = PostStatus::Pending;
        } elseif ($submitAction === 'publish' && $user->isModerator()) {
            $newStatus = PostStatus::Published;
        }

        $wasPublished = $post->status === PostStatus::Published;

        DB::transaction(function () use ($user, $post, $data, $files, $tagNames, $newStatus, $wantsPin) {
            $post->update([
                'category_id' => (int) $data['category_id'],
                'title' => trim($data['title']),
                'body' => HtmlSanitizer::clean($data['body']),
                'type' => $data['type'],
                'status' => $newStatus,
                'is_important' => $user->isModerator() && ! empty($data['is_important']),
                'is_pinned' => $wantsPin && $newStatus === PostStatus::Published,
                'published_at' => $newStatus === PostStatus::Published ? ($post->published_at ?? now()) : null,
                'expired_at' => $wantsPin && ! empty($data['expired_at']) ? $data['expired_at'] : null,
            ]);

            $this->syncTags($post, $tagNames);
            if (! empty($files)) {
                $this->storeAttachments($post, $files);
            }

            ActivityLog::record('post.updated', $user, $post, ['status' => $newStatus->value]);
        });

        if ($newStatus === PostStatus::Pending && ! $wasPublished) {
            $this->notificationService->onPostSubmitted($post);
        } elseif ($newStatus === PostStatus::Published && ! $wasPublished) {
            $this->notificationService->onPostPublished($post);
        }

        Cache::forget('home_feed_pinned');

        return $post->fresh();
    }

    /**
     * @param  array<int, string>  $tagNames
     */
    private function syncTags(Post $post, array $tagNames): void
    {
        $tagIds = [];
        foreach (array_slice($tagNames, 0, 5) as $rawName) {
            $clean = Str::limit(trim($rawName), 40, '');
            if ($clean === '') {
                continue;
            }
            $slug = Str::slug($clean);
            if ($slug === '') {
                continue;
            }
            $tag = Tag::firstOrCreate(['slug' => $slug], ['name' => $clean]);
            $tagIds[] = $tag->id;
        }
        $post->tags()->sync($tagIds);
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storeAttachments(Post $post, array $files): void
    {
        // The update above already holds the post row until this transaction ends.
        if ($files !== [] && $post->attachments()->count() + count($files) > 5) {
            throw ValidationException::withMessages([
                'attachments' => 'Maksimal 5 lampiran termasuk berkas lama. Perubahan belum disimpan.',
            ]);
        }

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $storedPath = $file->store('attachments/'.$post->id, 'local');

            Attachment::create([
                'post_id' => $post->id,
                'original_name' => Str::limit($file->getClientOriginalName(), 180, ''),
                'file_path' => $storedPath,
                'disk' => 'local',
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size_bytes' => $file->getSize() ?: 0,
                'alt_text' => $post->title,
                'is_compressed' => false,
                'created_at' => now(),
            ]);
        }
    }
}
