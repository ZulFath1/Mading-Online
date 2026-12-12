@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-7">
    <!-- Left Sidebar: Categories -->
    <aside class="lg:col-span-3 hidden lg:block">
        <div class="sticky top-22 space-y-5">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 px-3 mb-2">Kategori</div>
                <nav class="space-y-0.5">
                    <a href="{{ route('home') }}"
                       class="flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition {{ request()->routeIs('home') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-white hover:text-slate-900' }}">
                        <span>Semua</span>
                    </a>
                    @foreach($categories as $cat)
                        <a href="{{ route('categories.show', $cat->slug) }}"
                           class="flex items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-600 hover:bg-white hover:text-slate-900 transition">
                            <span class="flex items-center gap-2.5 truncate">
                                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $cat->color }}"></span>
                                <span class="truncate">{{ $cat->name }}</span>
                            </span>
                            <span class="text-[11px] font-semibold text-slate-400 tabular-nums">{{ $cat->posts_count }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>
    </aside>

    <!-- Center Editorial Feed -->
    <section class="lg:col-span-6 space-y-5">
        <!-- Mobile Horizontal Category Pills -->
        <div class="flex lg:hidden items-center gap-2 overflow-x-auto no-scrollbar pb-1 -mx-1 px-1">
            <a href="{{ route('home') }}" class="shrink-0 rounded-full bg-slate-900 text-white px-3.5 py-1.5 text-xs font-medium">Semua</a>
            @foreach($categories as $cat)
                <a href="{{ route('categories.show', $cat->slug) }}"
                   class="shrink-0 inline-flex items-center gap-1.5 rounded-full bg-white border border-slate-200 px-3.5 py-1.5 text-xs font-medium text-slate-700">
                    <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $cat->color }}"></span>
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>

        <!-- Pinned Section -->
        @if($pinnedPosts->isNotEmpty())
            <div class="space-y-3">
                <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-amber-600 px-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>Disematkan</span>
                </div>
                @foreach($pinnedPosts as $post)
                    @include('partials.post-card', ['post' => $post])
                @endforeach
            </div>
        @endif

        <!-- Segmented Tab Switcher -->
        <div class="flex items-center justify-between pt-1">
            <div class="inline-flex rounded-xl bg-slate-200/70 p-1 text-xs font-semibold">
                <a href="{{ route('home', ['tab' => 'terbaru']) }}"
                   class="rounded-lg px-3.5 py-1.5 transition {{ $tab === 'terbaru' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                    Terbaru
                </a>
                <a href="{{ route('home', ['tab' => 'terpopuler']) }}"
                   class="rounded-lg px-3.5 py-1.5 transition {{ $tab === 'terpopuler' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                    Populer
                </a>
                <a href="{{ route('home', ['tab' => 'belum-dibaca']) }}"
                   class="rounded-lg px-3.5 py-1.5 transition {{ $tab === 'belum-dibaca' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                    Belum Dibaca
                </a>
            </div>
        </div>

        <!-- Feed List -->
        <div class="space-y-3">
            @forelse($posts as $post)
                @include('partials.post-card', ['post' => $post])
            @empty
                <div class="rounded-2xl bg-white border border-slate-200/80 p-12 text-center">
                    <p class="text-sm font-medium text-slate-500">Belum ada informasi di sini.</p>
                </div>
            @endforelse
        </div>

        <div class="pt-2">
            {{ $posts->links() }}
        </div>
    </section>

    <!-- Right Rail: Compact Tags & Archive -->
    <aside class="lg:col-span-3 space-y-5">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <h2 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-3">Topik Populer</h2>
            <div class="flex flex-wrap gap-1.5">
                @foreach($popularTags as $tag)
                    <a href="{{ route('search.index', ['q' => $tag->name]) }}"
                       class="text-xs rounded-lg bg-slate-100/80 hover:bg-slate-900 hover:text-white text-slate-600 px-2.5 py-1 transition">
                        #{{ $tag->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Arsip</h2>
                <a href="{{ route('archive.index') }}" class="text-[11px] font-semibold text-blue-600 hover:underline">Semua</a>
            </div>
            <div class="space-y-1">
                @forelse($archivedSemesters as $sem)
                    <a href="{{ route('archive.show', $sem->code) }}"
                       class="flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                        <span>{{ $sem->name }}</span>
                        <span class="text-slate-400">→</span>
                    </a>
                @empty
                    <p class="text-xs text-slate-400">Belum ada arsip.</p>
                @endforelse
            </div>
        </div>
    </aside>
</div>
@endsection
