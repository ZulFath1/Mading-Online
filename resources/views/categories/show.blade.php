@extends('layouts.app')

@section('title', $category->name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-7">
    <aside class="lg:col-span-3 hidden lg:block">
        <div class="sticky top-22">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 px-3 mb-2">Kategori</div>
            <nav class="space-y-0.5">
                <a href="{{ route('home') }}" class="block rounded-xl px-3 py-2 text-sm text-slate-600 hover:bg-white hover:text-slate-900 transition">Semua</a>
                @foreach($categories as $cat)
                    <a href="{{ route('categories.show', $cat->slug) }}"
                       class="flex items-center justify-between rounded-xl px-3 py-2 text-sm transition {{ $cat->id === $category->id ? 'bg-slate-900 text-white font-medium' : 'text-slate-600 hover:bg-white hover:text-slate-900' }}">
                        <span class="flex items-center gap-2.5 truncate">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $cat->color }}"></span>
                            <span class="truncate">{{ $cat->name }}</span>
                        </span>
                        <span class="text-[11px] font-semibold opacity-70 tabular-nums">{{ $cat->posts_count }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </aside>

    <section class="lg:col-span-9 space-y-4">
        <div class="flex items-center gap-3">
            <span class="w-3 h-3 rounded-full" style="background-color: {{ $category->color }}"></span>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">{{ $category->name }}</h1>
        </div>

        <div class="space-y-3">
            @forelse($posts as $post)
                @include('partials.post-card', ['post' => $post])
            @empty
                <div class="rounded-2xl bg-white border border-slate-200/80 p-12 text-center text-sm text-slate-400">
                    Belum ada informasi pada kategori ini.
                </div>
            @endforelse
        </div>

        {{ $posts->links() }}
    </section>
</div>
@endsection
