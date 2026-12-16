<div class="space-y-4">
    @if($pinnedPosts->isNotEmpty())
        <div class="space-y-3">
            <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-amber-600 px-1 animate-fade-up">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                <span>Disematkan</span>
            </div>
            @foreach($pinnedPosts as $post)
                <div class="animate-fade-up" style="animation-delay: {{ $loop->index * 45 }}ms">
                    @include('partials.post-card', ['post' => $post])
                </div>
            @endforeach
        </div>
    @endif

    <div class="space-y-3">
        @forelse($posts as $post)
            <div class="animate-fade-up" style="animation-delay: {{ ($loop->index + $pinnedPosts->count()) * 40 }}ms">
                @include('partials.post-card', ['post' => $post])
            </div>
        @empty
            <div class="rounded-2xl bg-white border border-slate-200/80 p-12 text-center animate-fade-up">
                @if(($tab ?? 'terbaru') === 'belum-dibaca')
                    <div class="mx-auto w-10 h-10 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-800">Semua informasi sudah Anda baca.</p>
                    <p class="text-xs text-slate-400 mt-1">Tidak ada pengumuman atau karya baru yang terlewat.</p>
                @else
                    <p class="text-sm font-medium text-slate-500">Belum ada informasi di sini.</p>
                @endif
            </div>
        @endforelse
    </div>

    <div class="pt-2">
        {{ $posts->links() }}
    </div>
</div>
