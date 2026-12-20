@extends('layouts.app')

@section('title', 'Pencarian')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <form action="{{ route('search.index') }}" method="GET" class="rounded-2xl bg-white border border-slate-200/80 p-5 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari judul, isi, atau tag..."
                   class="sm:col-span-6 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
            <select name="kategori" class="sm:col-span-4 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->slug }}" @selected($filters['kategori'] === $cat->slug)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="sm:col-span-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-600 transition">
                Cari
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 pt-1">
            <span>Rentang:</span>
            <input type="date" name="dari" aria-label="Tanggal terbit awal (WITA)" value="{{ $filters['dari'] }}" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs">
            <span>–</span>
            <input type="date" name="sampai" aria-label="Tanggal terbit akhir (WITA)" value="{{ $filters['sampai'] }}" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs">
            <span class="ml-auto font-medium text-slate-400">{{ $posts->total() }} hasil</span>
        </div>
    </form>

    <div class="space-y-3">
        @forelse($posts as $post)
            @include('partials.post-card', ['post' => $post])
        @empty
            <div class="rounded-2xl bg-white border border-slate-200/80 p-12 text-center text-sm text-slate-400">
                Tidak ada hasil yang cocok.
            </div>
        @endforelse
    </div>

    {{ $posts->links() }}
</div>
@endsection
