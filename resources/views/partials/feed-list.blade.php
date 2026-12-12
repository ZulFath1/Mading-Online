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
                <p class="text-sm font-medium text-slate-500">Belum ada informasi di sini.</p>
            </div>
        @endforelse
    </div>

    <div class="pt-2">
        {{ $posts->links() }}
    </div>
</div>
