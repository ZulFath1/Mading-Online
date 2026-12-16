<?php

namespace App\Http\Controllers;

use App\Enums\ModerationAction;
use App\Enums\PostStatus;
use App\Http\Requests\ModeratePostRequest;
use App\Models\Post;
use App\Services\ModerationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ModerationController extends Controller
{
    public function __construct(
        private readonly ModerationService $moderationService
    ) {}

    public function index(Request $request): View
    {
        $queue = Post::query()
            ->where('status', PostStatus::Pending->value)
            ->with(['user', 'category', 'tags', 'attachments'])
            ->oldest('created_at')
            ->get();

        $selectedId = $request->integer('selected');
        $selectedPost = $selectedId
            ? $queue->firstWhere('id', $selectedId)
            : $queue->first();

        return view('moderation.index', [
            'queue' => $queue,
            'selectedPost' => $selectedPost,
        ]);
    }

    public function decide(ModeratePostRequest $request, Post $post): RedirectResponse
    {
        Gate::authorize('moderate', $post);

        try {
            $action = ModerationAction::from($request->validated('action'));
            $this->moderationService->decide(
                $request->user(),
                $post,
                $action,
                $request->validated('note')
            );
        } catch (DomainException $e) {
            return redirect()->route('moderation.index')->withErrors(['moderation' => $e->getMessage()]);
        }

        return redirect()->route('moderation.index')
            ->with('status', 'Keputusan moderasi berhasil disimpan dan penulis telah diberi notifikasi.');
    }
}
