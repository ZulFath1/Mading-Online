@extends('layouts.app')

@section('title', 'Pencarian Informasi')

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <form action="{{ route('search.index') }}" method="GET" class="rounded-2xl bg-white border border-slate-200 p-5 shadow-xs space-y-4">
        <h1 class="text-lg font-bold text-slate-900">Cari &amp; Filter Informasi Mading</h1>
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Kata Kunci</label>
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Judul, isi, atau tag (mis. magang, UAS)..."
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Kategori</label>
                <select name="kategori" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->slug }}" @selected($filters['kategori'] === $cat->slug)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Cari
                </button>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ $filters['dari'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ $filters['sampai'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
            </div>
        </div>
    </form>

    <div class="text-xs text-slate-500">
        Menampilkan <strong>{{ $posts->total() }}</strong> hasil yang relevan (mencakup postingan terbit &amp; arsip).
    </div>

    <div class="space-y-3">
        @forelse($posts as $post)
            @include('partials.post-card', ['post' => $post])
        @empty
            <div class="rounded-xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
                Tidak ada postingan yang cocok dengan kriteria pencarian Anda.
            </div>
        @endforelse
    </div>

    {{ $posts->links() }}
</div>
@endsection
