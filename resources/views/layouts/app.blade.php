<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mading Online') — Prodi TI FT ULM</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col pb-16 sm:pb-0">
    @php
        $authUser = auth()->user();
        $unreadCount = $authUser
            ? \App\Models\AppNotification::where('user_id', $authUser->id)->whereNull('read_at')->count()
            : 0;
        $pendingModCount = ($authUser && $authUser->isModerator())
            ? \App\Models\Post::where('status', \App\Enums\PostStatus::Pending->value)->count()
            : 0;
    @endphp

    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-30 bg-white border-b border-slate-200 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                    <div class="w-9 h-9 rounded-xl bg-blue-600 text-white font-bold flex items-center justify-center shadow-xs">
                        MI
                    </div>
                    <div class="leading-tight hidden sm:block">
                        <div class="font-bold text-slate-900 text-sm">Mading Online</div>
                        <div class="text-xs text-slate-500">Prodi TI FT ULM</div>
                    </div>
                </a>

                @auth
                <form action="{{ route('search.index') }}" method="GET" class="hidden md:flex items-center flex-1 max-w-md ml-4">
                    <div class="relative w-full">
                        <input
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Cari pengumuman, magang, karya..."
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 pl-3.5 pr-10 py-1.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-100"
                        >
                        <button type="submit" aria-label="Cari" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-600 p-1">
                            🔍
                        </button>
                    </div>
                </form>
                @endauth
            </div>

            @auth
            <nav class="flex items-center gap-1.5 sm:gap-2">
                <a href="{{ route('posts.create') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-blue-700 transition">
                    <span>＋</span>
                    <span class="hidden sm:inline">{{ $authUser->isModerator() ? 'Terbitkan' : 'Ajukan Karya' }}</span>
                </a>

                @if($authUser->isModerator())
                <a href="{{ route('moderation.index') }}"
                   class="relative inline-flex items-center gap-1 rounded-lg px-2.5 py-2 text-xs sm:text-sm font-medium {{ request()->routeIs('moderation.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>Moderasi</span>
                    @if($pendingModCount > 0)
                        <span class="inline-flex items-center justify-center rounded-full bg-amber-500 text-white text-[11px] font-bold px-1.5 py-0.5 min-w-[20px]">
                            {{ $pendingModCount }}
                        </span>
                    @endif
                </a>
                @endif

                @if($authUser->isAdmin())
                <a href="{{ route('admin.dashboard') }}"
                   class="hidden sm:inline-flex items-center rounded-lg px-2.5 py-2 text-xs sm:text-sm font-medium {{ request()->routeIs('admin.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' }}">
                    Dashboard
                </a>
                @endif

                <a href="{{ route('notifications.index') }}"
                   class="relative inline-flex items-center justify-center w-10 h-10 rounded-lg text-slate-600 hover:bg-slate-100"
                   aria-label="Notifikasi">
                    <span>🔔</span>
                    @if($unreadCount > 0)
                        <span class="absolute top-1 right-1 inline-flex items-center justify-center rounded-full bg-rose-600 text-white text-[10px] font-bold px-1 min-w-[18px] h-[18px]">
                            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                        </span>
                    @endif
                </a>

                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" type="button"
                            class="flex items-center gap-2 rounded-lg border border-slate-200 px-2.5 py-1.5 text-left hover:bg-slate-50">
                        <div class="w-7 h-7 rounded-full bg-blue-100 text-blue-700 font-bold text-xs flex items-center justify-center">
                            {{ strtoupper(substr($authUser->name, 0, 1)) }}
                        </div>
                        <div class="hidden lg:block leading-tight">
                            <div class="text-xs font-semibold text-slate-800 max-w-[120px] truncate">{{ $authUser->name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $authUser->roleLabel() }}</div>
                        </div>
                    </button>

                    <div x-show="open" @click.outside="open = false" x-cloak
                         class="absolute right-0 mt-2 w-52 rounded-xl bg-white shadow-lg border border-slate-200 py-1.5 z-50">
                        <div class="px-3.5 py-2 border-b border-slate-100">
                            <div class="text-xs font-semibold text-slate-900 truncate">{{ $authUser->name }}</div>
                            <div class="text-[11px] text-slate-500 truncate">{{ $authUser->email }}</div>
                        </div>
                        <a href="{{ route('posts.mine') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">Postingan Saya</a>
                        <a href="{{ route('archive.index') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">Arsip Semester</a>
                        @if($authUser->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">Dashboard Admin</a>
                            <a href="{{ route('admin.users.index') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">Kelola Pengguna</a>
                            <a href="{{ route('admin.reports.index') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">Laporan Konten</a>
                        @endif
                        <form action="{{ route('logout') }}" method="POST" class="border-t border-slate-100 mt-1 pt-1">
                            @csrf
                            <button type="submit" class="w-full text-left px-3.5 py-2 text-sm text-rose-600 hover:bg-rose-50 font-medium">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </nav>
            @endauth
        </div>
    </header>

    <!-- Flash Alerts -->
    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4">
        @if(session('status'))
            <div class="mb-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 font-medium">
                ✅ {{ session('status') }}
            </div>
        @endif

        @if(session('info'))
            <div class="mb-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                ℹ️ {{ session('info') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <div class="font-semibold mb-1">Terdapat kesalahan pada isian:</div>
                <ul class="list-disc ml-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-4">
        @yield('content')
    </main>

    <!-- Mobile Bottom Navigation (NFR-06 Mobile-First, touch target >= 44px) -->
    @auth
    <nav class="sm:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 z-30 grid grid-cols-4 h-14">
        <a href="{{ route('home') }}" class="flex flex-col items-center justify-center text-[11px] {{ request()->routeIs('home') ? 'text-blue-600 font-semibold' : 'text-slate-500' }}">
            <span>🏠</span><span>Beranda</span>
        </a>
        <a href="{{ route('search.index') }}" class="flex flex-col items-center justify-center text-[11px] {{ request()->routeIs('search.*') ? 'text-blue-600 font-semibold' : 'text-slate-500' }}">
            <span>🔍</span><span>Cari</span>
        </a>
        <a href="{{ route('archive.index') }}" class="flex flex-col items-center justify-center text-[11px] {{ request()->routeIs('archive.*') ? 'text-blue-600 font-semibold' : 'text-slate-500' }}">
            <span>🗂️</span><span>Arsip</span>
        </a>
        <a href="{{ route('posts.mine') }}" class="flex flex-col items-center justify-center text-[11px] {{ request()->routeIs('posts.mine') ? 'text-blue-600 font-semibold' : 'text-slate-500' }}">
            <span>📝</span><span>Milik Saya</span>
        </a>
    </nav>
    @endauth
</body>
</html>
