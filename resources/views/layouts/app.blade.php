<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mading Online') — TI ULM</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* Match the md breakpoint of the header search, including prebuilt assets. */
        @media (width < 48rem) {
            body.has-campus-nav { padding-bottom: calc(4rem + env(safe-area-inset-bottom)); }
            .campus-nav { padding-bottom: env(safe-area-inset-bottom); height: calc(3.75rem + env(safe-area-inset-bottom)); }
        }
        @media (width >= 48rem) { .campus-nav { display: none; } }
        @media (width < 64rem) { .desktop-dashboard { display: none; } }
        dialog::backdrop { background: rgb(15 23 42 / 45%); }
        .upload-choice:focus-within { outline: 2px solid #1d4ed8; outline-offset: 3px; }
    </style>
</head>
<body class="{{ auth()->check() ? 'has-campus-nav' : '' }} bg-[#F8FAFC] text-slate-900 min-h-screen flex flex-col selection:bg-blue-100 selection:text-blue-900"
      x-data="{
          focusSearch() {
              const el = document.getElementById('global-search-input');
              if (el?.getClientRects().length) { el.focus(); el.select(); }
              else document.getElementById('mobile-search')?.click();
          }
      }"
      @keydown.window.prevent.ctrl.k="focusSearch()"
      @keydown.window.prevent.meta.k="focusSearch()">
    @php
        $authUser = auth()->user();
        $unreadCount = $authUser
            ? \App\Models\AppNotification::where('user_id', $authUser->id)->whereNull('read_at')->count()
            : 0;
        $pendingModCount = ($authUser && $authUser->isModerator())
            ? \App\Models\Post::where('status', \App\Enums\PostStatus::Pending->value)->count()
            : 0;
    @endphp

    @auth
    <!-- Minimalist Sticky Glass Header -->
    <header class="sticky top-0 z-30 bg-white/85 backdrop-blur-md border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <!-- Brand + Search -->
            <div class="flex items-center gap-5 flex-1 min-w-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0 group">
                    <div class="w-8 h-8 rounded-lg bg-slate-900 text-white font-bold text-xs flex items-center justify-center tracking-tight group-hover:bg-blue-600 transition-colors">
                        MI
                    </div>
                    <div class="leading-none hidden sm:block">
                        <span class="font-bold text-slate-900 text-sm tracking-tight block">Mading</span>
                        <span class="text-[11px] text-slate-400 font-medium">TI FT ULM</span>
                    </div>
                </a>

                <form action="{{ route('search.index') }}" method="GET"
                      x-data="{
                          q: @js(request('q', '')),
                          open: false,
                          loading: false,
                          items: [],
                          selectedIdx: -1,
                          controller: null,
                          failed: false,
                          suggestionTimer: null,
                          queueSuggestions() {
                              this.resetResults();
                              this.suggestionTimer = setTimeout(() => this.fetchSuggest(), 150);
                          },
                          resetResults() {
                              clearTimeout(this.suggestionTimer);
                              this.controller?.abort();
                              this.controller = null;
                              this.items = [];
                              this.selectedIdx = -1;
                              this.loading = this.failed = this.open = false;
                          },
                          async fetchSuggest() {
                              this.resetResults();
                              const term = this.q.trim();
                              if (!term || document.activeElement !== this.$refs.searchBox) return;
                              const controller = new AbortController();
                              this.controller = controller;
                              this.loading = this.open = true;
                              try {
                                  const res = await fetch('{{ route('search.suggest') }}?q=' + encodeURIComponent(term), {
                                      signal: controller.signal,
                                      headers: { 'Accept': 'application/json' }
                                  });
                                  if (!res.ok) throw new Error();
                                  const data = await res.json();
                                  if (!controller.signal.aborted) this.items = data.items || [];
                              } catch (e) {
                                  if (!controller.signal.aborted) this.failed = true;
                              } finally {
                                  if (!controller.signal.aborted) this.loading = false;
                              }
                          },
                          move(delta) {
                              if (!this.open || !this.items.length) return;
                              const i = this.selectedIdx;
                              this.selectedIdx = i < 0 ? (delta > 0 ? 0 : this.items.length - 1)
                                  : (i + delta + this.items.length) % this.items.length;
                              this.$nextTick(() => document.getElementById('suggestion-' + this.selectedIdx)?.scrollIntoView({block: 'nearest'}));
                          },
                          onEnter(e) {
                              if (this.open && this.selectedIdx >= 0 && this.items[this.selectedIdx]) {
                                  e.preventDefault();
                                  window.location.href = this.items[this.selectedIdx].url;
                              }
                          }
                      }"
                      @click.outside="resetResults()"
                      @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) resetResults()"
                      class="hidden md:flex items-center flex-1 max-w-md relative">
                    <div class="relative w-full group">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none group-focus-within:text-blue-600 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z"/>
                        </svg>
                        <input
                            id="global-search-input" x-ref="searchBox" aria-label="Cari informasi"
                            role="combobox" aria-autocomplete="list" aria-controls="search-options"
                            :aria-expanded="open" :aria-activedescendant="open && selectedIdx >= 0 ? 'suggestion-' + selectedIdx : null"
                            type="search"
                            name="q"
                            x-model="q"
                            autocomplete="off"
                            @input="queueSuggestions()"
                            @focus="if (q.trim()) fetchSuggest()"
                            @keydown.arrow-down.prevent="move(1)"
                            @keydown.arrow-up.prevent="move(-1)"
                            @keydown.enter="onEnter($event)"
                            @keydown.escape="resetResults()"
                            placeholder="Cari informasi..."
                            class="w-full rounded-xl border border-slate-200/90 bg-slate-100/70 pl-9 pr-14 py-1.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 transition"
                        >
                        <kbd x-show="!loading" class="hidden lg:inline-flex items-center rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-medium text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none">
                            Ctrl K
                        </kbd>
                        <svg x-show="loading" x-cloak class="w-4 h-4 text-blue-600 animate-spin absolute right-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                        </svg>
                    </div>

                    <!-- Instant Live Search Dropdown -->
                    <div x-show="open && q.trim().length > 0"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-98 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-98 -translate-y-1"
                         x-cloak
                         class="absolute top-full left-0 right-0 mt-2 rounded-2xl bg-white shadow-2xl shadow-slate-900/10 border border-slate-200/90 overflow-hidden z-50">
                        <p x-show="failed" role="status" class="px-4 py-2 text-xs text-slate-600">Saran belum tersedia. Tekan Enter untuk mencari.</p>
                        <template x-if="!loading && !failed && items.length === 0">
                            <div class="px-4 py-6 text-center text-xs text-slate-400">
                                Tidak ada mading yang cocok dengan "<span class="font-semibold text-slate-600" x-text="q"></span>"
                            </div>
                        </template>

                        <div id="search-options" role="listbox" aria-label="Saran pencarian" x-show="items.length > 0" class="p-1.5 max-h-80 overflow-y-auto">
                            <template x-for="(item, idx) in items" :key="item.id">
                                <a :href="item.url" role="option" tabindex="-1" :id="'suggestion-' + idx" :aria-selected="selectedIdx === idx"
                                   @mouseenter="selectedIdx = idx"
                                   :class="selectedIdx === idx ? 'bg-slate-100' : 'hover:bg-slate-50'"
                                   class="flex items-start justify-between gap-3 rounded-xl px-3 py-2.5 transition-colors">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 mb-0.5">
                                            <span class="w-1.5 h-1.5 rounded-full shrink-0" :style="'background-color:' + item.category_color"></span>
                                            <span class="text-[11px] font-medium text-slate-500" x-text="item.category"></span>
                                            <template x-if="item.is_official">
                                                <span class="text-[10px] font-semibold text-blue-600 bg-blue-50 rounded-full px-1.5 py-0.2">Resmi</span>
                                            </template>
                                        </div>
                                        <div class="text-xs font-semibold text-slate-900 truncate" x-text="item.title"></div>
                                    </div>
                                    <span class="text-[10px] text-slate-600 shrink-0 mt-0.5" x-text="item.date"></span>
                                </a>
                            </template>
                        </div>

                        <div class="border-t border-slate-100 bg-slate-50/80 px-3 py-2.5 flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-slate-600">↑↓ pilih • Enter buka</span>
                            <button type="submit"
                                    class="group cursor-pointer inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-blue-600 active:scale-[0.97] transition shadow-xs">
                                <span>Lihat semua hasil</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-150 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Primary Actions -->
            <nav class="flex items-center gap-1.5 sm:gap-2">
                <a href="{{ route('posts.create') }}" aria-label="{{ $authUser->isModerator() ? 'Terbitkan' : 'Ajukan' }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs sm:text-sm font-medium text-white hover:bg-blue-600 active:scale-[0.98] transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    <span class="hidden sm:inline">{{ $authUser->isModerator() ? 'Terbitkan' : 'Ajukan' }}</span>
                </a>

                @if($authUser->isModerator())
                <a href="{{ route('moderation.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs sm:text-sm font-medium transition {{ request()->routeIs('moderation.*') ? 'bg-slate-900/5 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <span>Moderasi</span>
                    @if($pendingModCount > 0)
                        <span class="inline-flex items-center justify-center rounded-full bg-amber-500 text-white text-[10px] font-bold px-1.5 min-w-[18px] h-[18px] tabular-nums">
                            {{ $pendingModCount }}
                        </span>
                    @endif
                </a>
                @endif

                @if($authUser->isAdmin())
                <a href="{{ route('admin.dashboard') }}"
                   class="desktop-dashboard inline-flex items-center rounded-xl px-3 py-2 text-xs sm:text-sm font-medium transition {{ request()->routeIs('admin.*') ? 'bg-slate-900/5 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    Dashboard
                </a>
                @endif

                <a href="{{ route('notifications.index') }}"
                   class="relative inline-flex items-center justify-center w-9 h-9 rounded-xl text-slate-500 hover:bg-slate-100 hover:text-slate-900 transition"
                   aria-label="Notifikasi">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                    </svg>
                    @if($unreadCount > 0)
                        <span class="absolute top-1.5 right-1.5 flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-500 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-blue-600"></span>
                        </span>
                    @endif
                </a>

                <!-- Profile Menu -->
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" type="button" aria-label="Menu akun" :aria-expanded="open" @keydown.escape.window="open = false"
                            class="flex items-center gap-2 rounded-xl border border-slate-200/90 bg-white pl-1.5 pr-2.5 py-1 hover:border-slate-300 transition">
                        <div class="w-7 h-7 rounded-lg bg-slate-900 text-white font-semibold text-xs flex items-center justify-center">
                            {{ strtoupper(substr($authUser->name, 0, 1)) }}
                        </div>
                        <span class="hidden lg:block text-xs font-semibold text-slate-700 max-w-[110px] truncate">{{ explode(' ', $authUser->name)[0] }}</span>
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </button>

                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         @click.outside="open = false"
                         x-cloak
                         class="absolute right-0 mt-2 w-56 rounded-2xl bg-white shadow-xl shadow-slate-900/5 border border-slate-200/80 p-1.5 z-50">
                        <div class="px-3 py-2.5 border-b border-slate-100 mb-1">
                            <div class="text-xs font-semibold text-slate-900 truncate">{{ $authUser->name }}</div>
                            <div class="text-[11px] text-slate-400 truncate">{{ $authUser->roleLabel() }}</div>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 transition">
                            Profil &amp; Preferensi
                        </a>
                        <a href="{{ route('posts.mine') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 transition">
                            Postingan Saya
                        </a>
                        <a href="{{ route('archive.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 transition">
                            Arsip Semester
                        </a>
                        <a href="{{ route('privacy') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition">
                            Kebijakan Privasi
                        </a>
                        @if($authUser->isAdmin())
                            <div class="my-1 border-t border-slate-100"></div>
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 transition">Dashboard Admin</a>
                            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 transition">Pengguna &amp; Peran</a>
                            <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 transition">Laporan Konten</a>
                        @endif
                        <form action="{{ route('logout') }}" method="POST" class="border-t border-slate-100 mt-1 pt-1">
                            @csrf
                            <button type="submit" class="w-full text-left rounded-xl px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </nav>
        </div>
    </header>
    @endauth

    <!-- Subtle Auto-Dismiss Toast Alerts -->
    @if(session('status') || session('info') || $errors->any())
    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4 space-y-2">
        @if(session('status'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show"
                 x-transition:enter="transition ease-out duration-250"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200/80 bg-emerald-50/90 px-4 py-2.5 text-xs sm:text-sm text-emerald-900 font-medium shadow-xs">
                <span>{{ session('status') }}</span>
                <button @click="show = false" class="text-emerald-600 hover:text-emerald-900 text-xs font-bold">✕</button>
            </div>
        @endif

        @if(session('info'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5500)" x-show="show"
                 x-transition:enter="transition ease-out duration-250"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="flex items-center justify-between gap-3 rounded-xl border border-blue-200/80 bg-blue-50/90 px-4 py-2.5 text-xs sm:text-sm text-blue-900 shadow-xs">
                <span>{{ session('info') }}</span>
                <button @click="show = false" class="text-blue-600 hover:text-blue-900 text-xs font-bold">✕</button>
            </div>
        @endif

        @if($errors->any())
            <div x-data="{ show: true }" x-show="show"
                 x-transition:enter="transition ease-out duration-250"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="flex items-start justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50/95 px-4 py-3 text-xs sm:text-sm text-rose-900 shadow-xs">
                <ul class="space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button @click="show = false" class="text-rose-500 hover:text-rose-800 text-xs font-bold shrink-0">✕</button>
            </div>
        @endif
    </div>
    @endif

    <!-- Main Content (Tanpa animasi global agar sidebar & filter tidak ikut meloncat) -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <!-- Mobile Bottom Navigation (Crisp SVGs, 44px+ touch targets) -->
    @auth
    <nav aria-label="Navigasi seluler" class="campus-nav fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-md border-t border-slate-200/80 z-30 grid grid-cols-4 h-15">
        <a href="{{ route('home') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('home') ? 'text-blue-600' : 'text-slate-600' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/></svg>
            <span>Beranda</span>
        </a>
        <a id="mobile-search" href="{{ route('search.index') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('search.*') ? 'text-blue-600' : 'text-slate-600' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z"/></svg>
            <span>Cari</span>
        </a>
        <a href="{{ route('archive.index') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('archive.*') ? 'text-blue-600' : 'text-slate-600' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
            <span>Arsip</span>
        </a>
        <a href="{{ route('posts.mine') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('posts.mine') ? 'text-blue-600' : 'text-slate-600' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
            <span>Saya</span>
        </a>
    </nav>
    @endauth
</body>
</html>
