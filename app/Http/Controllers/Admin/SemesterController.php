<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Services\ArchiveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function index(): View
    {
        return view('admin.semesters', [
            'semesters' => Semester::withCount('posts')->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:semesters,code'],
            'name' => ['required', 'string', 'max:80'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['is_active'])) {
            Semester::where('is_active', true)->update(['is_active' => false]);
        }

        Semester::create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'is_active' => ! empty($validated['is_active']),
            'is_archived' => false,
        ]);

        return back()->with('status', 'Periode semester berhasil ditambahkan.');
    }

    public function runMaintenance(ArchiveService $archiveService): RedirectResponse
    {
        $res = $archiveService->dailyMaintenance();

        return back()->with(
            'status',
            "DailyMaintenance selesai: {$res['unpinned']} sematan dilepas, {$res['archived_posts']} postingan diarsipkan."
        );
    }
}
