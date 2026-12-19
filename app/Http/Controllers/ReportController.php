<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Enums\ReportStatus;
use App\Http\Requests\StoreReportRequest;
use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request): RedirectResponse
    {
        $user = $request->user();
        $typeMap = [
            'post' => Post::class,
            'comment' => Comment::class,
        ];

        $modelClass = $typeMap[$request->validated('reportable_type')];
        $target = $modelClass::findOrFail($request->validated('reportable_id'));

        // Hanya konten yang sudah tampil publik yang dapat dilaporkan
        if ($target instanceof Post && ! in_array($target->status, [PostStatus::Published, PostStatus::Archived], true)) {
            abort(403, 'Postingan yang belum terbit tidak dapat dilaporkan.');
        }

        if ($target instanceof Comment) {
            $parentPost = $target->post;
            if ($target->is_hidden || ! $parentPost || ! in_array($parentPost->status, [PostStatus::Published, PostStatus::Archived], true)) {
                abort(403, 'Komentar pada konten yang belum terbit tidak dapat dilaporkan.');
            }
        }

        $duplicate = Report::where('reporter_id', $user->id)
            ->where('reportable_type', $modelClass)
            ->where('reportable_id', $target->id)
            ->exists();

        if ($duplicate) {
            return back()->withErrors([
                'report' => 'Anda sudah pernah melaporkan konten ini sebelumnya (RB-07).',
            ]);
        }

        $report = Report::create([
            'reporter_id' => $user->id,
            'reportable_type' => $modelClass,
            'reportable_id' => $target->id,
            'reason' => trim($request->validated('reason')),
            'status' => ReportStatus::Open,
        ]);

        // RB-10: Jika memperoleh 3 laporan berbeda, sembunyikan otomatis sampai admin memutuskan
        $distinctReports = Report::where('reportable_type', $modelClass)
            ->where('reportable_id', $target->id)
            ->where('status', ReportStatus::Open->value)
            ->count();

        if ($distinctReports >= 3) {
            if ($target instanceof Post && $target->status === PostStatus::Published) {
                $target->update(['status' => PostStatus::Hidden, 'is_pinned' => false]);
                ActivityLog::record('post.auto_hidden_rb10', null, $target, ['reports_count' => $distinctReports]);
            } elseif ($target instanceof Comment && ! $target->is_hidden) {
                $target->update(['is_hidden' => true]);
                ActivityLog::record('comment.auto_hidden_rb10', null, $target, ['reports_count' => $distinctReports]);
            }
        }

        ActivityLog::record('report.created', $user, $report);

        return back()->with('status', 'Laporan Anda telah dikirim ke Admin Prodi untuk ditinjau.');
    }
}
