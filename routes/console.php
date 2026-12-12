<?php

use App\Services\ArchiveService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('mading:daily-maintenance', function (ArchiveService $archiveService) {
    $result = $archiveService->dailyMaintenance();
    $this->info('DailyMaintenance selesai: '.json_encode($result));
})->purpose('Menjalankan pelepasan sematan kedaluwarsa (RB-08), arsip otomatis semester (RB-09), dan pemangkasan notifikasi lama.');

Schedule::command('mading:daily-maintenance')->dailyAt('00:05');
