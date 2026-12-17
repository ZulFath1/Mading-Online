<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $reports = Report::with(['reporter', 'handler', 'reportable'])
            ->latest()
            ->paginate(15);

        return view('admin.reports', ['reports' => $reports]);
    }

    public function resolve(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['hide', 'dismiss'])],
            'handled_note' => ['nullable', 'string', 'max:500'],
        ]);

        $status = $validated['decision'] === 'hide'
            ? ReportStatus::ResolvedHidden
            : ReportStatus::Dismissed;

        $report->update([
            'status' => $status,
            'handled_by' => $request->user()->id,
            'handled_note' => $validated['handled_note'] ?? null,
            'handled_at' => now(),
        ]);

        if ($validated['decision'] === 'hide') {
            $target = $report->reportable;
            if ($target instanceof Post) {
                $target->update(['status' => PostStatus::Hidden, 'is_pinned' => false]);
            } elseif ($target instanceof Comment) {
                $target->update(['is_hidden' => true]);
            }
        }

        AppNotification::create([
            'id' => (string) Str::uuid(),
            'user_id' => $report->reporter_id,
            'type' => 'report_resolved',
            'title' => 'Tindak Lanjut Laporan Konten',
            'body' => 'Laporan Anda telah ditangani Admin Prodi dengan status: '.$status->label().'.',
            'url' => route('notifications.index', [], false),
            'read_at' => null,
            'created_at' => now(),
        ]);

        ActivityLog::record('admin.report_resolved', $request->user(), $report, [
            'decision' => $validated['decision'],
        ]);

        return back()->with('status', 'Laporan konten berhasil ditindaklanjuti.');
    }
}
