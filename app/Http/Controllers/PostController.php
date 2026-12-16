<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Http\Requests\StorePostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostRead;
use App\Models\Semester;
use App\Models\Tag;
use App\Services\PostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(
        private readonly PostService $postService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->string('tab', 'terbaru')->toString();
        $categorySlug = $request->string('kategori')->toString() ?: null;

        $selectedCategory = $categorySlug
            ? Category::where('slug', $categorySlug)->first()
            : null;

        $showPinnedSeparately = ! $selectedCategory && $tab !== 'belum-dibaca';

        $pinnedPosts = $showPinnedSeparately
            ? Post::query()
                ->published()
                ->where('is_pinned', true)
                ->with(['user', 'category', 'tags'])
                ->withCount(['likes', 'comments', 'attachments'])
                ->latest('published_at')
                ->limit(3)
                ->get()
            : collect();

        $feedQuery = Post::query()
            ->published()
            ->when($selectedCategory, fn ($q) => $q->where('category_id', $selectedCategory->id))
            ->when($showPinnedSeparately, fn ($q) => $q->where('is_pinned', false))
            ->with(['user', 'category', 'tags'])
            ->withCount(['likes', 'comments', 'attachments']);

        if ($tab === 'terpopuler') {
            $feedQuery->orderByDesc('likes_count')->orderByDesc('views_count');
        } elseif ($tab === 'belum-dibaca') {
            $readIds = PostRead::where('user_id', $user->id)->pluck('post_id');
            $feedQuery->whereNotIn('id', $readIds)
                ->orderByDesc('is_pinned')
                ->latest('published_at');
        } else {
            $feedQuery->latest('published_at');
        }

        $posts = $feedQuery->paginate(10)->withQueryString();

        if ($request->header('X-Mading-Partial') === '1') {
            return view('partials.feed-list', [
                'pinnedPosts' => $pinnedPosts,
                'posts' => $posts,
                'selectedCategory' => $selectedCategory,
                'tab' => $tab,
            ]);
        }

        return view('home', [
            'pinnedPosts' => $pinnedPosts,
            'posts' => $posts,
            'tab' => $tab,
            'selectedCategory' => $selectedCategory,
            'categories' => $this->sidebarCategories(),
            'popularTags' => Tag::withCount('posts')->orderByDesc('posts_count')->limit(10)->get(),
            'archivedSemesters' => Semester::where('is_archived', true)->orderByDesc('end_date')->get(),
        ]);
    }

    public function myPosts(Request $request): View
    {
        $posts = Post::query()
            ->where('user_id', $request->user()->id)
            ->with(['category', 'moderations.moderator'])
            ->withCount(['likes', 'comments', 'attachments'])
            ->latest()
            ->paginate(10);

        return view('posts.mine', [
            'posts' => $posts,
            'categories' => $this->sidebarCategories(),
        ]);
    }

    public function create(): View
    {
        return view('posts.create', [
            'categories' => Category::orderBy('name')->get(),
            'post' => null,
        ]);
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        $post = $this->postService->submitPost(
            $request->user(),
            $request->validated(),
            $request->file('attachments', []),
            $request->parsedTags()
        );

        $message = match ($post->status) {
            PostStatus::Published => 'Pengumuman berhasil diterbitkan dan notifikasi telah dikirim.',
            PostStatus::Pending => 'Postingan berhasil diajukan dan sedang menunggu moderasi dosen/admin.',
            default => 'Postingan berhasil disimpan sebagai draf.',
        };

        return redirect()->route('posts.show', $post)->with('status', $message);
    }

    public function show(Request $request, Post $post): View
    {
        Gate::authorize('view', $post);

        $user = $request->user();

        if (in_array($post->status, [PostStatus::Published, PostStatus::Archived], true)) {
            $post->increment('views_count');
            PostRead::firstOrCreate(
                ['user_id' => $user->id, 'post_id' => $post->id],
                ['read_at' => now()]
            );
        }

        $post->load([
            'user',
            'category',
            'semester',
            'tags',
            'attachments',
            'comments.user',
            'moderations.moderator',
        ])->loadCount(['likes', 'comments']);

        $alreadyLiked = $post->isLikedBy($user);

        return view('posts.show', [
            'post' => $post,
            'alreadyLiked' => $alreadyLiked,
        ]);
    }

    public function edit(Post $post): View
    {
        Gate::authorize('update', $post);

        $post->load(['tags', 'attachments']);

        return view('posts.create', [
            'categories' => Category::orderBy('name')->get(),
            'post' => $post,
        ]);
    }

    public function update(StorePostRequest $request, Post $post): RedirectResponse
    {
        Gate::authorize('update', $post);

        $updated = $this->postService->updatePost(
            $request->user(),
            $post,
            $request->validated(),
            $request->file('attachments', []),
            $request->parsedTags()
        );

        return redirect()->route('posts.show', $updated)->with('status', 'Postingan berhasil diperbarui.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        $post->delete();

        return redirect()->route('home')->with('status', 'Postingan berhasil dihapus.');
    }

    private function sidebarCategories()
    {
        return Category::withCount(['posts' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();
    }
}
