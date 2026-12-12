@extends('layouts.app')

@section('title', 'Kelola Semester & Arsip')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Kelola Semester &amp; Arsip Otomatis (FR-04)</h1>
            <p class="text-xs text-slate-500">Penjadwal harian (00:05) melepas sematan kedaluwarsa &amp; mengarsipkan semester berakhir.</p>
        </div>
        <div class="flex items-center gap-2">
            <form action="{{ route('admin.semesters.maintenance') }}" method="POST">
                @csrf
                <button type="submit" class="rounded-lg bg-amber-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-amber-600">
                    ▶ Jalankan DailyMaintenance Sekarang
                </button>
            </form>
            <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-blue-600 hover:underline">← Dashboard</a>
        </div>
    </div>

    <form action="{{ route('admin.semesters.store') }}" method="POST" class="rounded-2xl bg-white border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Kode (mis. 2026-2)</label>
            <input type="text" name="code" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Semester</label>
            <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Mulai</label>
            <input type="date" name="start_date" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Berakhir</label>
            <input type="date" name="end_date" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        </div>
        <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">
            ＋ Tambah
        </button>
    </form>

    <div class="rounded-2xl bg-white border border-slate-200 divide-y divide-slate-100">
        @foreach($semesters as $sem)
            <div class="p-4 flex items-center justify-between text-xs">
                <div>
                    <div class="font-bold text-slate-900 text-sm">{{ $sem->name }} ({{ $sem->code }})</div>
                    <div class="text-slate-500">{{ $sem->start_date->format('d M Y') }} – {{ $sem->end_date->format('d M Y') }} • {{ $sem->posts_count }} postingan</div>
                </div>
                <div class="flex gap-2">
                    @if($sem->is_active)
                        <span class="rounded-full bg-emerald-100 text-emerald-800 px-2.5 py-0.5 font-semibold">Aktif</span>
                    @endif
                    @if($sem->is_archived)
                        <span class="rounded-full bg-blue-100 text-blue-800 px-2.5 py-0.5 font-semibold">Diarsipkan</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
