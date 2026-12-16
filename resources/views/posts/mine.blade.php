@extends('layouts.app')

@section('title', 'Postingan Saya')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Postingan Saya</h1>
            <p class="text-xs text-slate-400 mt-0.5">Draf, antrean moderasi, dan riwayat terbit.</p>
        </div>
        <a href="{{ route('posts.create') }}" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-600 transition">
            + Buat Baru
        </a>
    </div>

    <div class="space-y-3">
        @forelse($posts as $post)
            @include('partials.post-card', ['post' => $post])
        @empty
            <div class="rounded-2xl bg-white border border-slate-200/80 p-12 text-center text-sm text-slate-400">
                Belum ada postingan.
            </div>
        @endforelse
    </div>

    {{ $posts->links() }}
</div>
@endsection
