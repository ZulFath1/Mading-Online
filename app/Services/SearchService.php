<?php

namespace App\Services;

use App\Models\Post;
use App\Support\CampusTime;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SearchService
{
    public function search(
        ?string $keyword = null,
        ?string $categorySlug = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = Post::query()
            ->publiclyVisible()
            ->with(['user', 'category', 'tags', 'semester'])
            ->withCount(['likes', 'comments', 'attachments']);

        $term = trim((string) $keyword);

        if ($term !== '') {
            if (DB::getDriverName() === 'mysql') {
                $booleanTerm = collect(preg_split('/\s+/', $term) ?: [])
                    ->filter()
                    ->map(fn (string $word) => '+'.preg_replace('/[^\pL\pN_-]/u', '', $word).'*')
                    ->implode(' ');

                $query->whereRaw('MATCH(title, body) AGAINST(? IN BOOLEAN MODE)', [$booleanTerm])
                    ->orderByRaw('is_pinned DESC, MATCH(title, body) AGAINST(? IN BOOLEAN MODE) DESC, published_at DESC', [$booleanTerm]);
            } else {
                $like = '%'.$term.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('title', 'like', $like)
                        ->orWhere('body', 'like', $like)
                        ->orWhereHas('tags', fn ($tq) => $tq->where('name', 'like', $like));
                })->orderByDesc('is_pinned')->orderByDesc('published_at');
            }
        } else {
            $query->orderByDesc('is_pinned')->orderByDesc('published_at');
        }

        if ($categorySlug) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($start = CampusTime::day($dateFrom)) {
            $query->where('published_at', '>=', $start->utc());
        }

        if ($end = CampusTime::day($dateTo)) {
            $query->where('published_at', '<', $end->addDay()->utc());
        }

        return $query->paginate($perPage)->withQueryString();
    }
}
