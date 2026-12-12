@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Notifikasi</h1>
            <p class="text-xs text-slate-500">Pemberitahuan pengumuman baru, hasil moderasi, dan komentar.</p>
        </div>
        <form action="{{ route('notifications.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Tandai Semua Dibaca
            </button>
        </form>
    </div>

    <div class="space-y-2.5">
        @forelse($notifications as $notif)
            <div class="rounded-xl bg-white border {{ $notif->isUnread() ? 'border-blue-200 border-l-4 border-l-blue-600' : 'border-slate-200 opacity-80' }} p-4 flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold text-slate-900">{{ $notif->title }}</span>
                        @if($notif->isUnread())
                            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600 mt-1 break-anywhere">{{ $notif->body }}</p>
                    <div class="text-[11px] text-slate-400 mt-1.5">{{ $notif->created_at->diffForHumans() }}</div>
                </div>

                <form action="{{ route('notifications.read', $notif->id) }}" method="POST" class="shrink-0">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                        Buka
                    </button>
                </form>
            </div>
        @empty
            <div class="rounded-xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
                Belum ada notifikasi.
            </div>
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
@endsection
