<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    public function store(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('view', $post);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        $comment = Comment::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ]);

        $comment->load(['user', 'post']);
        $this->notificationService->onNewComment($comment);

        return back()->with('status', 'Komentar berhasil ditambahkan.');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return back()->with('status', 'Komentar berhasil dihapus.');
    }
}
