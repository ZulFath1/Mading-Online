<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(
        private readonly SearchService $searchService
    ) {}

    public function index(Request $request): View
    {
        $q = $request->string('q')->toString();
        $kategori = $request->string('kategori')->toString() ?: null;
        $dari = $request->string('dari')->toString() ?: null;
        $sampai = $request->string('sampai')->toString() ?: null;

        $posts = $this->searchService->search($q, $kategori, $dari, $sampai, 10);

        return view('search.index', [
            'posts' => $posts,
            'categories' => Category::orderBy('name')->get(),
            'filters' => [
                'q' => $q,
                'kategori' => $kategori,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
        ]);
    }

    /**
     * Instant Live Search Autocomplete (mendukung mulai dari 1 karakter).
     * Mengutamakan kecocokan awalan judul, lalu awalan kata, lalu isi/tag.
     */
    public function suggest(Request $request): JsonResponse
    {
        $term = trim($request->string('q')->toString());

        if ($term === '') {
            return response()->json(['items' => []]);
        }

        $lower = mb_strtolower($term);
        $like = '%'.$term.'%';

        $candidates = Post::query()
            ->publiclyVisible()
            ->with(['category', 'user', 'tags'])
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('body', 'like', $like)
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', $like))
                    ->orWhereHas('tags', fn ($tq) => $tq->where('name', 'like', $like));
            })
            ->latest('published_at')
            ->limit(25)
            ->get();

        // Peringkat relevansi: awalan judul > awalan kata pada judul > tag/judul mengandung > isi mengandung
        $ranked = $candidates->sortBy(function (Post $post) use ($lower) {
            $title = mb_strtolower($post->title);
            if (str_starts_with($title, $lower)) {
                return 0;
            }
            if (preg_match('/\b'.preg_quote($lower, '/').'/u', $title)) {
                return 1;
            }
            if (str_contains($title, $lower)) {
                return 2;
            }
            if ($post->tags->contains(fn ($t) => str_starts_with(mb_strtolower($t->name), $lower))) {
                return 3;
            }

            return 4;
        })->take(6)->values();

        $items = $ranked->map(fn (Post $post) => [
            'id' => $post->id,
            'title' => $post->title,
            'url' => route('posts.show', $post, false),
            'category' => $post->category?->name ?? 'Umum',
            'category_color' => $post->category?->color ?? '#64748B',
            'date' => ($post->published_at ?? $post->created_at)->diffForHumans(),
            'is_official' => $post->isOfficial(),
            'is_pinned' => $post->is_pinned,
        ]);

        return response()->json(['items' => $items]);
    }
}
