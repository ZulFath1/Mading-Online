@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-7"
     x-data="{
         activeCategory: @js($selectedCategory?->slug ?? ''),
         activeTab: @js($tab),
         loading: false,
         catIndicator: { top: 0, height: 0, ready: false },
         tabIndicator: { left: 0, width: 0, ready: false },

         init() {
             this.$nextTick(() => {
                 this.syncIndicators(false);
                 setTimeout(() => {
                     this.catIndicator.ready = true;
                     this.tabIndicator.ready = true;
                 }, 40);
             });

             window.addEventListener('resize', () => this.syncIndicators(false));
             window.addEventListener('popstate', () => {
                 const params = new URLSearchParams(window.location.search);
                 this.activeCategory = params.get('kategori') || '';
                 this.activeTab = params.get('tab') || 'terbaru';
                 this.syncIndicators(true);
                 this.fetchFeed(false);
             });
         },

         syncIndicators() {
             const catNav = this.$refs.catNav;
             if (catNav) {
                 const activeEl = catNav.querySelector('[data-cat=\'' + this.activeCategory + '\']');
                 if (activeEl) {
                     this.catIndicator.top = activeEl.offsetTop;
                     this.catIndicator.height = activeEl.offsetHeight;
                 }
             }

             const tabBar = this.$refs.tabBar;
             if (tabBar) {
                 const activeTabEl = tabBar.querySelector('[data-tab=\'' + this.activeTab + '\']');
                 if (activeTabEl) {
                     this.tabIndicator.left = activeTabEl.offsetLeft;
                     this.tabIndicator.width = activeTabEl.offsetWidth;
                 }
             }
         },

         selectCategory(slug) {
             if (this.activeCategory === slug) return;
             this.activeCategory = slug;
             this.syncIndicators();
             this.fetchFeed(true);
         },

         selectTab(tab) {
             if (this.activeTab === tab) return;
             this.activeTab = tab;
             this.syncIndicators();
             this.fetchFeed(true);
         },

         async fetchFeed(pushHistory = true) {
             const params = new URLSearchParams();
             if (this.activeTab && this.activeTab !== 'terbaru') {
                 params.set('tab', this.activeTab);
             }
             if (this.activeCategory) {
                 params.set('kategori', this.activeCategory);
             }

             const query = params.toString();
             const url = '{{ route('home') }}' + (query ? '?' + query : '');

             if (pushHistory) {
                 window.history.pushState({}, '', url);
             }

             this.loading = true;
             try {
                 const res = await fetch(url, {
                     headers: {
                         'X-Mading-Partial': '1',
                         'X-Requested-With': 'XMLHttpRequest'
                     }
                 });
                 if (res.ok) {
                     const html = await res.text();
                     this.$refs.feedContainer.innerHTML = html;
                 }
             } finally {
                 this.loading = false;
             }
         }
     }">

    <!-- Left Sidebar: Categories with Smooth Vertical Sliding Dark Pill -->
    <aside class="lg:col-span-3 hidden lg:block">
        <div class="sticky top-22">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 px-3 mb-2">Kategori</div>
            <nav x-ref="catNav" class="relative space-y-0.5">
                <!-- Sliding Active Pill -->
                <div aria-hidden="true"
                     :class="catIndicator.ready ? 'transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]' : ''"
                     :style="'transform: translateY(' + catIndicator.top + 'px); height: ' + catIndicator.height + 'px;'"
                     class="pointer-events-none absolute inset-x-0 top-0 rounded-xl bg-slate-900 shadow-sm z-0"></div>

                <a href="{{ route('home') }}"
                   data-cat=""
                   @click.prevent="selectCategory('')"
                   :class="activeCategory === '' ? 'text-white font-semibold' : 'text-slate-600 hover:text-slate-900'"
                   class="relative z-10 flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm transition-colors duration-200">
                    <span>Semua</span>
                </a>

                @foreach($categories as $cat)
                    <a href="{{ route('home', ['kategori' => $cat->slug]) }}"
                       data-cat="{{ $cat->slug }}"
                       @click.prevent="selectCategory('{{ $cat->slug }}')"
                       :class="activeCategory === '{{ $cat->slug }}' ? 'text-white font-semibold' : 'text-slate-600 hover:text-slate-900'"
                       class="relative z-10 flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm transition-colors duration-200">
                        <span class="flex items-center gap-2.5 truncate">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $cat->color }}"></span>
                            <span class="truncate">{{ $cat->name }}</span>
                        </span>
                        <span :class="activeCategory === '{{ $cat->slug }}' ? 'text-slate-300' : 'text-slate-400'"
                              class="text-[11px] font-semibold tabular-nums transition-colors duration-200">
                            {{ $cat->posts_count }}
                        </span>
                    </a>
                @endforeach
            </nav>
        </div>
    </aside>

    <!-- Center Feed -->
    <section class="lg:col-span-6 space-y-5">
        <!-- Mobile Horizontal Category Pills (No Refresh) -->
        <div class="flex lg:hidden items-center gap-2 overflow-x-auto no-scrollbar pb-1 -mx-1 px-1">
            <button type="button" @click="selectCategory('')"
                    :class="activeCategory === '' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200'"
                    class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors duration-200">
                Semua
            </button>
            @foreach($categories as $cat)
                <button type="button" @click="selectCategory('{{ $cat->slug }}')"
                        :class="activeCategory === '{{ $cat->slug }}' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200'"
                        class="shrink-0 inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors duration-200">
                    <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $cat->color }}"></span>
                    {{ $cat->name }}
                </button>
            @endforeach
        </div>

        <!-- Segmented Tab Switcher with Smooth Horizontal Sliding White Pill -->
        <div class="flex items-center justify-between">
            <div x-ref="tabBar" class="relative inline-flex rounded-xl bg-slate-200/75 p-1 text-xs font-semibold">
                <!-- Sliding White Pill -->
                <div aria-hidden="true"
                     :class="tabIndicator.ready ? 'transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]' : ''"
                     :style="'transform: translateX(' + tabIndicator.left + 'px); width: ' + tabIndicator.width + 'px;'"
                     class="pointer-events-none absolute top-1 bottom-1 left-0 rounded-lg bg-white shadow-xs z-0"></div>

                <a href="{{ route('home', ['tab' => 'terbaru']) }}"
                   data-tab="terbaru"
                   @click.prevent="selectTab('terbaru')"
                   :class="activeTab === 'terbaru' ? 'text-slate-900' : 'text-slate-500 hover:text-slate-800'"
                   class="relative z-10 rounded-lg px-4 py-1.5 transition-colors duration-200 select-none">
                    Terbaru
                </a>
                <a href="{{ route('home', ['tab' => 'terpopuler']) }}"
                   data-tab="terpopuler"
                   @click.prevent="selectTab('terpopuler')"
                   :class="activeTab === 'terpopuler' ? 'text-slate-900' : 'text-slate-500 hover:text-slate-800'"
                   class="relative z-10 rounded-lg px-4 py-1.5 transition-colors duration-200 select-none">
                    Populer
                </a>
                <a href="{{ route('home', ['tab' => 'belum-dibaca']) }}"
                   data-tab="belum-dibaca"
                   @click.prevent="selectTab('belum-dibaca')"
                   :class="activeTab === 'belum-dibaca' ? 'text-slate-900' : 'text-slate-500 hover:text-slate-800'"
                   class="relative z-10 rounded-lg px-4 py-1.5 transition-colors duration-200 select-none">
                    Belum Dibaca
                </a>
            </div>
        </div>

        <!-- Only the Mading Feed Cards Animate & Update -->
        <div x-ref="feedContainer"
             :class="loading ? 'opacity-45 pointer-events-none' : 'opacity-100'"
             class="transition-opacity duration-150">
            @include('partials.feed-list', [
                'pinnedPosts' => $pinnedPosts,
                'posts' => $posts,
                'selectedCategory' => $selectedCategory,
            ])
        </div>
    </section>

    <!-- Right Rail: Static & Calm -->
    <aside class="lg:col-span-3 space-y-5">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <h2 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-3">Topik Populer</h2>
            <div class="flex flex-wrap gap-1.5">
                @foreach($popularTags as $tag)
                    <a href="{{ route('search.index', ['q' => $tag->name]) }}"
                       class="text-xs rounded-lg bg-slate-100/80 hover:bg-slate-900 hover:text-white text-slate-600 px-2.5 py-1 transition-colors duration-150">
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
                       class="flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors duration-150">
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
