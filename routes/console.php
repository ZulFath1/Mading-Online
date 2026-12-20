<?php

use App\Enums\PostStatus;
use App\Models\ActivityLog;
use App\Models\Post;
use App\Models\User;
use App\Services\ArchiveService;
use App\Support\CampusTime;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('mading:daily-maintenance', function (ArchiveService $archiveService) {
    $result = $archiveService->dailyMaintenance();
    $this->info('DailyMaintenance selesai: '.json_encode($result));
})->purpose('Menjalankan pelepasan sematan kedaluwarsa (RB-08), arsip otomatis semester (RB-09), dan pemangkasan notifikasi lama.');

Artisan::command('mading:send-daily-digest', function () {
    $posts = Post::query()
        ->where('status', PostStatus::Published->value)
        ->where('is_important', false)
        ->where('published_at', '>=', now()->subDay())
        ->latest('published_at')
        ->limit(15)
        ->get(['id', 'title']);

    if ($posts->isEmpty()) {
        $this->info('Tidak ada pengumuman reguler baru dalam 24 jam terakhir.');

        return;
    }

    $summaryLines = $posts->map(fn (Post $p, int $i) => ($i + 1).'. '.$p->title.' — '.route('posts.show', $p))->implode("\n");
    $sent = 0;

    User::where('is_active', true)
        ->where('email_digest', true)
        ->select(['id', 'name', 'email'])
        ->chunkById(100, function ($users) use ($summaryLines, &$sent): void {
            foreach ($users as $user) {
                try {
                    Mail::raw(
                        "Halo {$user->name},\n\nBerikut ringkasan informasi terbaru Mading Online Prodi TI FT ULM (24 jam terakhir):\n\n{$summaryLines}",
                        function ($message) use ($user): void {
                            $message->to($user->email)->subject('[Mading TI ULM] Ringkasan Informasi Harian');
                        }
                    );
                    $sent++;
                } catch (Throwable $e) {
                    Log::warning('Gagal kirim daily digest', ['email' => $user->email, 'error' => $e->getMessage()]);
                }
            }
        });

    ActivityLog::record('system.daily_digest_sent', null, null, ['posts' => $posts->count(), 'recipients' => $sent]);
    $this->info("Daily digest terkirim ke {$sent} pengguna ({$posts->count()} postingan).");
})->purpose('Mengirim kompilasi ringkasan email harian (daily digest) pukul 07.00 bagi pengguna aktif.');

Schedule::command('mading:daily-maintenance')->timezone(CampusTime::ZONE)->dailyAt('00:05');
Schedule::command('mading:send-daily-digest')->timezone(CampusTime::ZONE)->dailyAt('07:00');
