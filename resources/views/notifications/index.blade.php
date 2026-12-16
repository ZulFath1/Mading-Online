@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Notifikasi</h1>
        <form action="{{ route('notifications.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                Tandai semua dibaca
            </button>
        </form>
    </div>

    <div class="space-y-2">
        @forelse($notifications as $notif)
            <div class="rounded-2xl bg-white border {{ $notif->isUnread() ? 'border-blue-200/90 shadow-xs' : 'border-slate-200/70 opacity-75' }} p-4 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        @if($notif->isUnread())
                            <span class="w-2 h-2 rounded-full bg-blue-600 shrink-0"></span>
                        @endif
                        <span class="text-sm font-semibold text-slate-900 truncate">{{ $notif->title }}</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1 break-anywhere">{{ $notif->body }}</p>
                    <div class="text-[11px] text-slate-400 mt-1">{{ $notif->created_at->diffForHumans() }}</div>
                </div>

                <form action="{{ route('notifications.read', $notif->id) }}" method="POST" class="shrink-0">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-900 hover:text-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition">
                        Buka
                    </button>
                </form>
            </div>
        @empty
            <div class="rounded-2xl bg-white border border-slate-200/80 p-10 text-center text-sm text-slate-400">
                Belum ada notifikasi.
            </div>
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
@endsection
