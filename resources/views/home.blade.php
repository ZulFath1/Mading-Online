@extends('layouts.app')

@section('title', 'Beranda Mading Online')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left Sidebar: 6 Kategori Resmi -->
    <aside class="lg:col-span-3 space-y-4">
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Kategori Informasi</h2>
            <nav class="space-y-1">
                <a href="{{ route('home') }}"
                   class="flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('home') ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-50' }}">
                    <span>Semua Informasi</span>
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('categories.show', $cat->slug) }}"
                       class="flex items-center justify-between rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                        <span class="flex items-center gap-2 truncate">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $cat->color }}"></span>
                            <span class="truncate">{{ $cat->name }}</span>
                        </span>
                        <span class="text-xs rounded-full bg-slate-100 text-slate-600 px-2 py-0.5 font-semibold">
                            {{ $cat->posts_count }}
                        </span>
                    </a>
                @endforeach
            </nav>
        </div>
    </aside>

    <!-- Main Feed -->
    <section class="lg:col-span-6 space-y-4">
        @if($pinnedPosts->isNotEmpty())
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-orange-600">📌 Pengumuman Tersemat</h2>
                    <span class="text-[11px] text-slate-400">Maks. 3 tersemat (RB-08)</span>
                </div>
                @foreach($pinnedPosts as $post)
                    @include('partials.post-card', ['post' => $post])
                @endforeach
            </div>
        @endif

        <!-- Quick Filter Tabs -->
        <div class="flex items-center justify-between border-b border-slate-200 pt-2">
            <div class="flex gap-4 text-sm font-semibold">
                <a href="{{ route('home', ['tab' => 'terbaru']) }}"
                   class="pb-2.5 border-b-2 {{ $tab === 'terbaru' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    Terbaru
                </a>
                <a href="{{ route('home', ['tab' => 'terpopuler']) }}"
                   class="pb-2.5 border-b-2 {{ $tab === 'terpopuler' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    Terpopuler
                </a>
                <a href="{{ route('home', ['tab' => 'belum-dibaca']) }}"
                   class="pb-2.5 border-b-2 {{ $tab === 'belum-dibaca' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    Belum Dibaca
                </a>
            </div>
        </div>

        <div class="space-y-3">
            @forelse($posts as $post)
                @include('partials.post-card', ['post' => $post])
            @empty
                <div class="rounded-xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada postingan pada tab ini.
                </div>
            @endforelse
        </div>

        <div class="pt-2">
            {{ $posts->links() }}
        </div>
    </section>

    <!-- Right Rail: Tag Populer & Arsip Semester -->
    <aside class="lg:col-span-3 space-y-4">
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Tag Populer</h2>
            <div class="flex flex-wrap gap-1.5">
                @foreach($popularTags as $tag)
                    <a href="{{ route('search.index', ['q' => $tag->name]) }}"
                       class="text-xs rounded-lg bg-slate-100 hover:bg-blue-50 hover:text-blue-700 text-slate-700 px-2.5 py-1">
                        #{{ $tag->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Arsip Semester</h2>
            <ul class="space-y-1.5 text-sm">
                @forelse($archivedSemesters as $sem)
                    <li>
                        <a href="{{ route('archive.show', $sem->code) }}" class="text-blue-600 hover:underline flex items-center justify-between">
                            <span>🗂️ {{ $sem->name }}</span>
                        </a>
                    </li>
                @empty
                    <li class="text-xs text-slate-500">Belum ada arsip semester.</li>
                @endforelse
            </ul>
            <a href="{{ route('archive.index') }}" class="inline-block mt-3 text-xs font-semibold text-blue-600 hover:underline">
                Lihat semua semester →
            </a>
        </div>
    </aside>
</div>
@endsection
