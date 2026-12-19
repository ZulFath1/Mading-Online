<?php

namespace App\Policies;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function view(User $user, Post $post): bool
    {
        if (in_array($post->status, [PostStatus::Published, PostStatus::Archived], true)) {
            return true;
        }

        if ($post->user_id === $user->id) {
            return true;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isDosen() && $post->status === PostStatus::Pending;
    }

    public function update(User $user, Post $post): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($post->user_id !== $user->id) {
            return false;
        }

        if ($user->isDosen()) {
            // Dosen tidak boleh mengedit/menerbitkan ulang postingan yang disembunyikan admin atau sudah diarsipkan
            return ! in_array($post->status, [PostStatus::Hidden, PostStatus::Archived], true);
        }

        // Mahasiswa hanya boleh mengubah postingan miliknya yang masih draft atau ditolak
        return in_array($post->status, [PostStatus::Draft, PostStatus::Rejected], true);
    }

    public function delete(User $user, Post $post): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($post->user_id !== $user->id) {
            return false;
        }

        if ($user->isDosen()) {
            return ! in_array($post->status, [PostStatus::Hidden, PostStatus::Archived], true);
        }

        return $post->status === PostStatus::Draft;
    }

    public function moderate(User $user, Post $post): bool
    {
        return $user->isModerator();
    }
}
