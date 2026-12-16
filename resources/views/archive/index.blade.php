@extends('layouts.app')

@section('title', 'Arsip Semester')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Arsip Semester</h1>
        <p class="text-xs text-slate-400 mt-0.5">Pilih periode untuk melihat riwayat informasi.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
        @foreach($semesters as $sem)
            <a href="{{ route('archive.show', $sem->code) }}"
               class="rounded-2xl border p-4 transition-all {{ $selectedSemester && $selectedSemester->id === $sem->id ? 'border-slate-900 bg-white ring-1 ring-slate-900 shadow-sm' : 'border-slate-200/80 bg-white hover:border-slate-300' }}">
                <div class="flex items-center justify-between mb-1">
                    <span class="font-bold text-sm text-slate-900">{{ $sem->name }}</span>
                    <span class="text-[10px] rounded-full px-2 py-0.5 font-semibold {{ $sem->is_archived ? 'bg-slate-100 text-slate-600' : 'bg-emerald-50 text-emerald-700' }}">
                        {{ $sem->is_archived ? 'Arsip' : 'Aktif' }}
                    </span>
                </div>
                <div class="text-xs text-slate-400">{{ $sem->posts_count }} postingan</div>
            </a>
        @endforeach
    </div>

    @if($selectedSemester && $posts)
        <div class="space-y-3 pt-2">
            @forelse($posts as $post)
                @include('partials.post-card', ['post' => $post])
            @empty
                <div class="rounded-2xl bg-white border border-slate-200/80 p-10 text-center text-sm text-slate-400">
                    Belum ada postingan pada semester ini.
                </div>
            @endforelse
            {{ $posts->links() }}
        </div>
    @endif
</div>
@endsection
