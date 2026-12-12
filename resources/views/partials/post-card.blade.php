<article class="rounded-xl bg-white border {{ $post->is_pinned ? 'border-orange-300 border-l-4 border-l-orange-500 shadow-sm' : 'border-slate-200' }} p-4 sm:p-5 hover:border-blue-300 transition">
    <div class="flex flex-wrap items-center gap-2 text-xs mb-2">
        @if($post->is_pinned)
            <span class="inline-flex items-center gap-1 rounded-full bg-orange-100 text-orange-800 font-semibold px-2.5 py-0.5">
                📌 Disematkan
            </span>
        @endif

        @if($post->is_important)
            <span class="inline-flex items-center rounded-full bg-rose-100 text-rose-700 font-semibold px-2.5 py-0.5">
                ⚡ Penting
            </span>
        @endif

        @if($post->category)
            <a href="{{ route('categories.show', $post->category->slug) }}"
               class="inline-flex items-center rounded-full px-2.5 py-0.5 font-semibold text-white"
               style="background-color: {{ $post->category->color }}">
                {{ $post->category->name }}
            </a>
        @endif

        @if($post->isOfficial())
            <span class="inline-flex items-center rounded-full bg-blue-100 text-blue-700 font-semibold px-2 py-0.5">
                ✓ Resmi
            </span>
        @endif

        @if($post->status !== \App\Enums\PostStatus::Published)
            <span class="inline-flex items-center rounded-full px-2 py-0.5 font-semibold {{ $post->status->badgeClasses() }}">
                {{ $post->status->label() }}
            </span>
        @endif
    </div>

    <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug mb-1.5 break-anywhere">
        <a href="{{ route('posts.show', $post) }}" class="hover:text-blue-600 transition">
            {{ $post->title }}
        </a>
    </h3>

    <p class="text-sm text-slate-600 line-clamp-2 mb-3 break-anywhere">
        {{ \Illuminate\Support\Str::limit(strip_tags($post->body), 170) }}
    </p>

    @if($post->tags->isNotEmpty())
        <div class="flex flex-wrap gap-1.5 mb-3">
            @foreach($post->tags as $tag)
                <a href="{{ route('search.index', ['q' => $tag->name]) }}"
                   class="text-xs rounded-md bg-slate-100 text-slate-600 hover:bg-blue-50 hover:text-blue-700 px-2 py-0.5">
                    #{{ $tag->name }}
                </a>
            @endforeach
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100 text-xs text-slate-500">
        <div class="flex items-center gap-2">
            <span class="font-semibold text-slate-700">{{ $post->user?->name ?? 'Pengguna' }}</span>
            <span>•</span>
            <span>{{ ($post->published_at ?? $post->created_at)->diffForHumans() }}</span>
        </div>

        <div class="flex items-center gap-3">
            <span>👍 {{ $post->likes_count ?? 0 }}</span>
            <span>💬 {{ $post->comments_count ?? 0 }}</span>
            @if(($post->attachments_count ?? 0) > 0)
                <span>📎 {{ $post->attachments_count }}</span>
            @endif
        </div>
    </div>
</article>
