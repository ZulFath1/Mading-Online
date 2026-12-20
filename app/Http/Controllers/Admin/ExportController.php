<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analyticsService
    ) {}

    public function csv(Request $request): StreamedResponse
    {
        $from = $request->string('from')->toString() ?: null;
        $to = $request->string('to')->toString() ?: null;

        $rows = $this->analyticsService->getExportRows($from, $to);

        ActivityLog::record('admin.export_csv', $request->user(), null, [
            'from' => $from,
            'to' => $to,
            'row_count' => count($rows) - 1,
        ]);

        $filename = 'laporan-mading-ti-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            // UTF-8 BOM agar Excel langsung membaca karakter Indonesia dengan benar
            fwrite($handle, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                $safeRow = array_map(function ($cell) {
                    if (is_string($cell) && preg_match('/^[=+\-@\t\r]/', $cell)) {
                        return "'".$cell;
                    }

                    return $cell;
                }, $row);
                fputcsv($handle, $safeRow, escape: '');
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
