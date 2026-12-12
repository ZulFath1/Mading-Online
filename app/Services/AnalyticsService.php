<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Enums\ReportStatus;
use App\Enums\RoleEnum;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostRead;
use App\Models\Report;
use App\Models\User;
use Carbon\Carbon;

class AnalyticsService
{
    public function getDashboardData(?string $from = null, ?string $to = null): array
    {
        $startDate = $this->safeParseDate($from, now()->subDays(30))->startOfDay();
        $endDate = $this->safeParseDate($to, now())->endOfDay();

        if ($startDate->greaterThan($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        // KPI 1 (T2): % Mahasiswa aktif login dalam 30 hari terakhir
        $totalActiveStudents = User::where('role_id', RoleEnum::Mahasiswa->value)
            ->where('is_active', true)
            ->count();

        $loggedInStudents = User::where('role_id', RoleEnum::Mahasiswa->value)
            ->where('is_active', true)
            ->whereNotNull('last_login_at')
            ->where('last_login_at', '>=', now()->subDays(30))
            ->count();

        $adoptionRate = $totalActiveStudents > 0
            ? round(($loggedInStudents / $totalActiveStudents) * 100, 1)
            : 0.0;

        // KPI 2 (T4): Rata-rata postingan terbit per minggu dalam rentang
        $publishedCount = Post::whereIn('status', [PostStatus::Published->value, PostStatus::Archived->value])
            ->whereBetween('published_at', [$startDate, $endDate])
            ->count();

        $weeks = max(1, round($startDate->diffInDays($endDate) / 7, 1));
        $postsPerWeek = round($publishedCount / $weeks, 1);

        // KPI 3 (T3): Median waktu sejak terbit hingga dibaca (menit)
        $medianReadMinutes = $this->calculateMedianReadMinutes($startDate, $endDate);

        // KPI 4: Jumlah laporan terbuka & antrean moderasi
        $openReports = Report::where('status', ReportStatus::Open->value)->count();
        $pendingModerations = Post::where('status', PostStatus::Pending->value)->count();

        // Grafik Distribusi per Kategori
        $categoryStats = Category::query()
            ->withCount(['posts' => fn ($q) => $q->publiclyVisible()->whereBetween('published_at', [$startDate, $endDate])])
            ->orderBy('name')
            ->get()
            ->map(fn (Category $cat) => [
                'name' => $cat->name,
                'color' => $cat->color,
                'count' => $cat->posts_count,
            ])
            ->values()
            ->all();

        // Grafik Tren Postingan 4 Minggu Terakhir
        $weeklyTrend = [];
        for ($i = 3; $i >= 0; $i--) {
            $wStart = now()->subWeeks($i)->startOfWeek();
            $wEnd = now()->subWeeks($i)->endOfWeek();
            $weeklyTrend[] = [
                'label' => $wStart->format('d M'),
                'posts' => Post::publiclyVisible()->whereBetween('published_at', [$wStart, $wEnd])->count(),
                'logins' => User::where('role_id', RoleEnum::Mahasiswa->value)
                    ->whereBetween('last_login_at', [$wStart, $wEnd])
                    ->count(),
            ];
        }

        return [
            'range' => [
                'from' => $startDate->toDateString(),
                'to' => $endDate->toDateString(),
            ],
            'kpi' => [
                'adoption_rate' => $adoptionRate,
                'logged_in_students' => $loggedInStudents,
                'total_active_students' => $totalActiveStudents,
                'posts_per_week' => $postsPerWeek,
                'published_count' => $publishedCount,
                'median_read_minutes' => $medianReadMinutes,
                'open_reports' => $openReports,
                'pending_moderations' => $pendingModerations,
            ],
            'category_stats' => $categoryStats,
            'weekly_trend' => $weeklyTrend,
        ];
    }

    public function calculateMedianReadMinutes(Carbon $startDate, Carbon $endDate): ?float
    {
        $reads = PostRead::query()
            ->join('posts', 'posts.id', '=', 'post_reads.post_id')
            ->whereNotNull('posts.published_at')
            ->whereBetween('posts.published_at', [$startDate, $endDate])
            ->select(['posts.published_at', 'post_reads.read_at'])
            ->get();

        if ($reads->isEmpty()) {
            return null;
        }

        $durations = $reads->map(function ($row) {
            $pub = Carbon::parse($row->published_at);
            $read = Carbon::parse($row->read_at);

            return max(0, $pub->diffInMinutes($read, false));
        })->sort()->values();

        $count = $durations->count();
        $mid = intdiv($count, 2);

        if ($count % 2 === 1) {
            return round((float) $durations[$mid], 1);
        }

        return round(((float) $durations[$mid - 1] + (float) $durations[$mid]) / 2, 1);
    }

    /**
     * @return array<int, array<int, string|int|float>>
     */
    public function getExportRows(?string $from = null, ?string $to = null): array
    {
        $startDate = $this->safeParseDate($from, now()->subDays(30))->startOfDay();
        $endDate = $this->safeParseDate($to, now())->endOfDay();

        if ($startDate->greaterThan($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $posts = Post::query()
            ->with(['user', 'category', 'semester'])
            ->withCount(['likes', 'comments', 'reads'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderByDesc('created_at')
            ->get();

        $rows = [
            ['ID', 'Judul', 'Kategori', 'Jenis', 'Status', 'Penulis', 'Semester', 'Tanggal Terbit', 'Views', 'Pembaca Unik', 'Like', 'Komentar'],
        ];

        foreach ($posts as $post) {
            $rows[] = [
                $post->id,
                $post->title,
                $post->category?->name ?? '-',
                $post->type->label(),
                $post->status->label(),
                $post->user?->name ?? '-',
                $post->semester?->name ?? '-',
                $post->published_at?->format('Y-m-d H:i') ?? '-',
                $post->views_count,
                $post->reads_count,
                $post->likes_count,
                $post->comments_count,
            ];
        }

        return $rows;
    }

    private function safeParseDate(?string $value, Carbon $fallback): Carbon
    {
        if (! $value || trim($value) === '') {
            return $fallback->copy();
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return $fallback->copy();
        }
    }
}
