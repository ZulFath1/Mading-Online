@extends('layouts.app')

@section('title', 'Arsip Semester')

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <div class="rounded-2xl bg-white border border-slate-200 p-6">
        <h1 class="text-xl font-bold text-slate-900 mb-1">Arsip Informasi per Semester</h1>
        <p class="text-xs text-slate-500 mb-4">Seluruh pengumuman dan karya secara otomatis diarsipkan pada akhir periode semester (RB-09).</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            @foreach($semesters as $sem)
                <a href="{{ route('archive.show', $sem->code) }}"
                   class="rounded-xl border p-4 transition {{ $selectedSemester && $selectedSemester->id === $sem->id ? 'border-blue-500 bg-blue-50/60' : 'border-slate-200 hover:border-blue-300' }}">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-bold text-sm text-slate-900">{{ $sem->name }}</span>
                        <span class="text-[11px] rounded-full px-2 py-0.5 font-semibold {{ $sem->is_archived ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700' }}">
                            {{ $sem->is_archived ? 'Arsip' : 'Aktif' }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500">Kode: {{ $sem->code }} • {{ $sem->posts_count }} postingan</div>
                </a>
            @endforeach
        </div>
    </div>

    @if($selectedSemester && $posts)
        <div class="space-y-3">
            <h2 class="text-sm font-bold text-slate-700">Postingan Semester {{ $selectedSemester->name }}</h2>
            @forelse($posts as $post)
                @include('partials.post-card', ['post' => $post])
            @empty
                <div class="rounded-xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Tidak ada postingan pada semester ini.
                </div>
            @endforelse
            {{ $posts->links() }}
        </div>
    @endif
</div>
@endsection
