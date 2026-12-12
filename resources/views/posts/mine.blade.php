@extends('layouts.app')

@section('title', 'Postingan Saya')

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Postingan Saya</h1>
            <p class="text-xs text-slate-500">Pantau status draf, antrean moderasi, dan riwayat postingan Anda.</p>
        </div>
        <a href="{{ route('posts.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-blue-700">
            ＋ Buat Postingan
        </a>
    </div>

    <div class="space-y-3">
        @forelse($posts as $post)
            @include('partials.post-card', ['post' => $post])
        @empty
            <div class="rounded-xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
                Anda belum memiliki postingan.
            </div>
        @endforelse
    </div>

    {{ $posts->links() }}
</div>
@endsection
