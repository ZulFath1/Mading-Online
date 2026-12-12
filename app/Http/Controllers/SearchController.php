<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\SearchService;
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
}
