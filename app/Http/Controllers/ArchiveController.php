<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\Semester;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    public function index(): View
    {
        $semesters = Semester::withCount([
            'posts' => fn ($q) => $q->whereIn('status', [PostStatus::Archived->value, PostStatus::Published->value]),
        ])->orderByDesc('end_date')->get();

        return view('archive.index', [
            'semesters' => $semesters,
            'selectedSemester' => null,
            'posts' => null,
        ]);
    }

    public function show(string $code): View
    {
        $semesters = Semester::withCount([
            'posts' => fn ($q) => $q->whereIn('status', [PostStatus::Archived->value, PostStatus::Published->value]),
        ])->orderByDesc('end_date')->get();

        $semester = Semester::where('code', $code)->firstOrFail();

        $posts = Post::query()
            ->where('semester_id', $semester->id)
            ->publiclyVisible()
            ->with(['user', 'category', 'tags'])
            ->withCount(['likes', 'comments', 'attachments'])
            ->latest('published_at')
            ->paginate(10);

        return view('archive.index', [
            'semesters' => $semesters,
            'selectedSemester' => $semester,
            'posts' => $posts,
        ]);
    }
}
