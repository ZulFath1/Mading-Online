<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Post;
use App\Models\Semester;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ArchiveService
{
    /**
     * Prosedur DailyMaintenance() (BAB VIII .docx — RB-08, RB-09):
     * 1) Lepas sematan yang telah kedaluwarsa.
     * 2) Arsipkan otomatis postingan pada semester yang telah berakhir.
     * 3) Pangkas notifikasi yang sudah dibaca > 180 hari.
     *
     * @return array{unpinned: int, archived_posts: int, archived_semesters: int, pruned_notifications: int}
     */
    public function dailyMaintenance(): array
    {
        $unpinned = Post::where('is_pinned', true)
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', now())
            ->update(['is_pinned' => false]);

        $archivedPosts = 0;
        $archivedSemesters = 0;

        $endedSemesters = Semester::where('is_archived', false)
            ->whereDate('end_date', '<', today(\App\Support\CampusTime::ZONE))
            ->get();

        foreach ($endedSemesters as $semester) {
            DB::transaction(function () use ($semester, &$archivedPosts, &$archivedSemesters): void {
                $count = Post::where('semester_id', $semester->id)
                    ->where('status', PostStatus::Published->value)
                    ->update([
                        'status' => PostStatus::Archived->value,
                        'is_pinned' => false,
                    ]);

                $semester->update([
                    'is_archived' => true,
                    'is_active' => false,
                ]);

                $nextSemester = Semester::where('is_archived', false)
                    ->whereDate('start_date', '>=', $semester->end_date)
                    ->orderBy('start_date')
                    ->first();

                if ($nextSemester) {
                    $nextSemester->update(['is_active' => true]);
                }

                $archivedPosts += $count;
                $archivedSemesters++;
            });
        }

        $prunedNotifications = AppNotification::whereNotNull('read_at')
            ->where('created_at', '<', now()->subDays(180))
            ->delete();

        if ($unpinned > 0 || $archivedPosts > 0) {
            Cache::forget('home_feed_pinned');
        }

        ActivityLog::record('system.daily_maintenance', null, null, [
            'unpinned' => $unpinned,
            'archived_posts' => $archivedPosts,
            'archived_semesters' => $archivedSemesters,
            'pruned_notifications' => $prunedNotifications,
        ]);

        return [
            'unpinned' => $unpinned,
            'archived_posts' => $archivedPosts,
            'archived_semesters' => $archivedSemesters,
            'pruned_notifications' => $prunedNotifications,
        ];
    }
}
