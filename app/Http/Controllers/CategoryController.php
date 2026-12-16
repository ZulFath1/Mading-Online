<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(string $slug): View
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        $posts = Post::query()
            ->published()
            ->where('category_id', $category->id)
            ->with(['user', 'category', 'tags'])
            ->withCount(['likes', 'comments', 'attachments'])
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->paginate(10);

        $categories = Category::withCount(['posts' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();

        return view('categories.show', [
            'category' => $category,
            'posts' => $posts,
            'categories' => $categories,
        ]);
    }
}
