@extends('layouts.app')

@section('title', 'Semester & Arsip')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Semester &amp; Pemeliharaan</h1>
            <p class="text-xs text-slate-400 mt-0.5">Arsip otomatis &amp; pelepasan sematan kedaluwarsa.</p>
        </div>
        <div class="flex items-center gap-3">
            <form action="{{ route('admin.semesters.maintenance') }}" method="POST">
                @csrf
                <button type="submit" class="cursor-pointer rounded-xl bg-amber-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-amber-600 transition">
                    Jalankan Maintenance
                </button>
            </form>
            <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900 transition">← Dashboard</a>
        </div>
    </div>

    <form action="{{ route('admin.semesters.store') }}" method="POST"
          class="rounded-2xl bg-white border border-slate-200/80 p-5 grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Kode</label>
            <input type="text" name="code" required placeholder="2026-2" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Nama Semester</label>
            <input type="text" name="name" required placeholder="Genap 2026/2027" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Mulai</label>
            <input type="date" name="start_date" required class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Berakhir</label>
            <input type="date" name="end_date" required class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs">
        </div>
        <button type="submit" class="cursor-pointer rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-600 transition">
            + Tambah
        </button>
    </form>

    <div class="rounded-2xl bg-white border border-slate-200/80 divide-y divide-slate-100">
        @foreach($semesters as $sem)
            <div class="p-4 flex items-center justify-between text-xs">
                <div>
                    <div class="font-semibold text-slate-900 text-sm">{{ $sem->name }} <span class="text-slate-400 font-normal">({{ $sem->code }})</span></div>
                    <div class="text-slate-400 mt-0.5">{{ $sem->start_date->format('d M Y') }} – {{ $sem->end_date->format('d M Y') }} • {{ $sem->posts_count }} postingan</div>
                </div>
                <div class="flex gap-1.5">
                    @if($sem->is_active)
                        <span class="rounded-full bg-emerald-50 text-emerald-700 px-2.5 py-0.5 font-semibold">Aktif</span>
                    @endif
                    @if($sem->is_archived)
                        <span class="rounded-full bg-slate-100 text-slate-600 px-2.5 py-0.5 font-semibold">Arsip</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
