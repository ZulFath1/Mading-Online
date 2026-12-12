<article class="group relative rounded-2xl bg-white border {{ $post->is_pinned ? 'border-amber-300/90 ring-1 ring-amber-100' : 'border-slate-200/80' }} p-5 hover:border-slate-300 hover:shadow-md hover:shadow-slate-900/[0.03] hover:-translate-y-0.5 transition-all duration-200">
    <!-- Top Meta Row -->
    <div class="flex items-center justify-between gap-2 mb-2.5">
        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-medium">
            @if($post->is_pinned)
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200/70 px-2.5 py-0.5 font-semibold">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 0 0 .95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 0 0-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 0 0-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 0 0-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 0 0 .951-.69l1.07-3.292Z"/></svg>
                    Tersemat
                </span>
            @endif

            @if($post->category)
                <a href="{{ route('categories.show', $post->category->slug) }}"
                   class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 hover:bg-slate-200/80 text-slate-700 px-2.5 py-0.5 transition">
                    <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ $post->category->color }}"></span>
                    <span>{{ $post->category->name }}</span>
                </a>
            @endif

            @if($post->isOfficial())
                <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 text-blue-700 px-2 py-0.5 font-semibold">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    Resmi
                </span>
            @endif

            @if($post->is_important)
                <span class="inline-flex items-center rounded-full bg-rose-50 text-rose-700 px-2 py-0.5 font-semibold">
                    Penting
                </span>
            @endif

            @if($post->status !== \App\Enums\PostStatus::Published)
                <span class="inline-flex items-center rounded-full px-2 py-0.5 font-semibold {{ $post->status->badgeClasses() }}">
                    {{ $post->status->label() }}
                </span>
            @endif
        </div>

        <span class="text-[11px] text-slate-400 shrink-0 tabular-nums">
            {{ ($post->published_at ?? $post->created_at)->diffForHumans() }}
        </span>
    </div>

    <!-- Title & Clean Excerpt -->
    <h3 class="text-base sm:text-[17px] font-bold tracking-tight text-slate-900 leading-snug mb-1.5 break-anywhere">
        <a href="{{ route('posts.show', $post) }}" class="group-hover:text-blue-600 transition-colors">
            {{ $post->title }}
        </a>
    </h3>

    <p class="text-sm text-slate-500 line-clamp-2 leading-relaxed mb-3.5 break-anywhere">
        {{ \Illuminate\Support\Str::limit(strip_tags($post->body), 145) }}
    </p>

    <!-- Footer Row -->
    <div class="flex items-center justify-between gap-3 pt-3 border-t border-slate-100">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-6 h-6 rounded-full bg-slate-100 text-slate-600 font-semibold text-[11px] flex items-center justify-center shrink-0">
                {{ strtoupper(substr($post->user?->name ?? 'P', 0, 1)) }}
            </div>
            <span class="text-xs font-medium text-slate-600 truncate">{{ $post->user?->name ?? 'Pengguna' }}</span>
        </div>

        <div class="flex items-center gap-3.5 text-xs text-slate-400 shrink-0 tabular-nums">
            <span class="inline-flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
                {{ $post->likes_count ?? 0 }}
            </span>
            <span class="inline-flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20.25c4.97 0 9-3.694 9-8.25s-4.03-8.25-9-8.25S3 7.444 3 12c0 2.104.859 4.023 2.273 5.48.432.447.74 1.04.586 1.641a4.483 4.483 0 0 1-.923 1.785A5.969 5.969 0 0 0 6 21c1.282 0 2.47-.402 3.445-1.087.81.22 1.668.337 2.555.337Z"/></svg>
                {{ $post->comments_count ?? 0 }}
            </span>
            @if(($post->attachments_count ?? 0) > 0)
                <span class="inline-flex items-center gap-1 text-slate-500">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13"/></svg>
                    {{ $post->attachments_count }}
                </span>
            @endif
        </div>
    </div>
</article>
