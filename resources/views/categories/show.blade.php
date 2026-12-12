@extends('layouts.app')

@section('title', 'Kategori: '.$category->name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <aside class="lg:col-span-3">
        <div class="rounded-xl bg-white border border-slate-200 p-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Kategori</h2>
            <nav class="space-y-1">
                <a href="{{ route('home') }}" class="block rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Semua Informasi</a>
                @foreach($categories as $cat)
                    <a href="{{ route('categories.show', $cat->slug) }}"
                       class="flex items-center justify-between rounded-lg px-3 py-2 text-sm {{ $cat->id === $category->id ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                        <span>{{ $cat->name }}</span>
                        <span class="text-xs rounded-full bg-slate-100 px-2 py-0.5">{{ $cat->posts_count }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </aside>

    <section class="lg:col-span-9 space-y-4">
        <div class="rounded-xl bg-white border border-slate-200 p-5">
            <div class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold text-white mb-2" style="background-color: {{ $category->color }}">
                {{ $category->name }}
            </div>
            <p class="text-sm text-slate-600">{{ $category->description }}</p>
        </div>

        <div class="space-y-3">
            @forelse($posts as $post)
                @include('partials.post-card', ['post' => $post])
            @empty
                <div class="rounded-xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada postingan pada kategori ini.
                </div>
            @endforelse
        </div>

        {{ $posts->links() }}
    </section>
</div>
@endsection
