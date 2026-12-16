@extends('layouts.app')

@section('title', 'Laporan Konten')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Laporan Konten</h1>
            <p class="text-xs text-slate-400 mt-0.5">Tinjau postingan atau komentar yang dilaporkan pengguna.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900 transition">← Dashboard</a>
    </div>

    <div class="space-y-3">
        @forelse($reports as $report)
            <div class="rounded-2xl bg-white border border-slate-200/80 p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-semibold text-slate-900">{{ $report->reporter?->name }}</span>
                        <span class="text-slate-400">• {{ $report->created_at->diffForHumans() }}</span>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $report->status === \App\Enums\ReportStatus::Open ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600' }}">
                        {{ $report->status->label() }}
                    </span>
                </div>

                <p class="text-sm text-slate-700 break-anywhere">{{ $report->reason }}</p>

                @if($report->status === \App\Enums\ReportStatus::Open)
                    <form action="{{ route('admin.reports.resolve', $report) }}" method="POST" class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="handled_note" placeholder="Catatan penanganan (opsional)"
                               class="flex-1 min-w-[200px] rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-1.5 text-xs focus:border-blue-500 focus:bg-white focus:outline-none">
                        <button type="submit" name="decision" value="dismiss" class="cursor-pointer rounded-xl border border-slate-200 px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                            Tolak
                        </button>
                        <button type="submit" name="decision" value="hide" class="cursor-pointer rounded-xl bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 transition">
                            Sembunyikan Konten
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="rounded-2xl bg-white border border-slate-200/80 p-12 text-center text-sm text-slate-400">
                Tidak ada laporan konten.
            </div>
        @endforelse
    </div>

    {{ $reports->links() }}
</div>
@endsection
