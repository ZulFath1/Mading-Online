@extends('layouts.app')

@section('title', 'Laporan Konten')

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Penanganan Laporan Konten (FR-07 / FR-09)</h1>
            <p class="text-xs text-slate-500">Konten yang menerima 3 laporan berbeda disembunyikan otomatis sampai admin memutuskan (RB-10).</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-blue-600 hover:underline">← Dashboard</a>
    </div>

    <div class="space-y-3">
        @forelse($reports as $report)
            <div class="rounded-2xl bg-white border border-slate-200 p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-bold text-slate-900">Pelapor: {{ $report->reporter?->name }}</span>
                        <span class="text-slate-400">• {{ $report->created_at->diffForHumans() }}</span>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $report->status === \App\Enums\ReportStatus::Open ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                        {{ $report->status->label() }}
                    </span>
                </div>

                <div class="text-sm text-slate-700">
                    <strong>Alasan:</strong> {{ $report->reason }}
                </div>

                @if($report->status === \App\Enums\ReportStatus::Open)
                    <form action="{{ route('admin.reports.resolve', $report) }}" method="POST" class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="handled_note" placeholder="Catatan penanganan (opsional)"
                               class="flex-1 min-w-[200px] rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                        <button type="submit" name="decision" value="dismiss" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Tolak Laporan
                        </button>
                        <button type="submit" name="decision" value="hide" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">
                            Sembunyikan Konten
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="rounded-xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
                Belum ada laporan konten.
            </div>
        @endforelse
    </div>

    {{ $reports->links() }}
</div>
@endsection
