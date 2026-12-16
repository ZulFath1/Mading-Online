@extends('layouts.app')

@section('title', $post->title)

@section('content')
<div class="max-w-3xl mx-auto space-y-6" x-data="{
    reportModal: false,
    reportType: 'post',
    reportId: {{ $post->id }},
    copied: false,
    openReport(type, id) {
        this.reportType = type;
        this.reportId = id;
        this.reportModal = true;
    }
}">
    <div class="flex items-center justify-between">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900 transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
            Beranda
        </a>
        @if($post->semester)
            <span class="text-xs text-slate-400">{{ $post->semester->name }}</span>
        @endif
    </div>

    <article class="rounded-3xl bg-white border border-slate-200/80 p-6 sm:p-9 shadow-sm shadow-slate-900/[0.02]">
        <!-- Clean Meta Badges -->
        <div class="flex flex-wrap items-center gap-2 text-xs font-medium mb-4">
            @if($post->category)
                <a href="{{ route('categories.show', $post->category->slug) }}"
                   class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 text-slate-700 px-3 py-1">
                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $post->category->color }}"></span>
                    {{ $post->category->name }}
                </a>
            @endif
            @if($post->isOfficial())
                <span class="rounded-full bg-blue-50 text-blue-700 font-semibold px-2.5 py-1">Resmi</span>
            @endif
            @if($post->is_pinned)
                <span class="rounded-full bg-amber-50 text-amber-700 font-semibold px-2.5 py-1">Tersemat</span>
            @endif
            @if($post->status !== \App\Enums\PostStatus::Published)
                <span class="rounded-full px-2.5 py-1 font-semibold {{ $post->status->badgeClasses() }}">{{ $post->status->label() }}</span>
            @endif
        </div>

        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 leading-tight mb-5 break-anywhere">
            {{ $post->title }}
        </h1>

        <!-- Author & Owner Actions -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-6 mb-6 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-slate-900 text-white font-semibold text-xs flex items-center justify-center">
                    {{ strtoupper(substr($post->user?->name ?? 'P', 0, 1)) }}
                </div>
                <div class="leading-tight">
                    <div class="text-sm font-semibold text-slate-900">{{ $post->user?->name }}</div>
                    <div class="text-xs text-slate-400">
                        {{ $post->user?->roleLabel() }} • {{ ($post->published_at ?? $post->created_at)->format('d M Y, H:i') }} • {{ $post->views_count }} views
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @can('update', $post)
                    <a href="{{ route('posts.edit', $post) }}" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Edit
                    </a>
                @endcan
                @can('delete', $post)
                    <form action="{{ route('posts.destroy', $post) }}" method="POST" onsubmit="return confirm('Hapus postingan ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                            Hapus
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        <!-- Body -->
        <div class="prose-mading text-[15px]">
            {!! $post->body !!}
        </div>

        <!-- Tags -->
        @if($post->tags->isNotEmpty())
            <div class="flex flex-wrap gap-1.5 mt-7">
                @foreach($post->tags as $tag)
                    <a href="{{ route('search.index', ['q' => $tag->name]) }}"
                       class="text-xs rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-900 hover:text-white px-2.5 py-1 transition">
                        #{{ $tag->name }}
                    </a>
                @endforeach
            </div>
        @endif

        <!-- Attachments (Inline Image Preview + Download Cards) -->
        @if($post->attachments->isNotEmpty())
            <div class="mt-7 pt-6 border-t border-slate-100 space-y-4">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Lampiran</div>

                @php $imageAtts = $post->attachments->filter(fn ($a) => $a->isImage()); @endphp
                @if($imageAtts->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($imageAtts as $img)
                            <a href="{{ $img->signedUrl() }}" class="group block overflow-hidden rounded-2xl border border-slate-200/80 bg-slate-50">
                                <img src="{{ $img->previewSignedUrl() }}"
                                     alt="{{ $img->alt_text ?: $post->title }}"
                                     loading="lazy"
                                     class="w-full h-48 object-cover group-hover:scale-[1.02] transition-transform duration-300">
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($post->attachments as $att)
                        <a href="{{ $att->signedUrl() }}"
                           class="flex items-center justify-between rounded-xl border border-slate-200/90 bg-slate-50/70 px-4 py-3 hover:border-blue-400 hover:bg-blue-50/40 transition">
                            <div class="min-w-0 pr-3">
                                <div class="text-xs font-semibold text-slate-800 truncate">{{ $att->original_name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $att->formattedSize() }}</div>
                            </div>
                            <span class="text-xs font-semibold text-blue-600 shrink-0">Unduh</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Interactive Action Bar -->
        <div class="mt-8 pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <form action="{{ route('posts.like', $post) }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold active:scale-95 transition {{ $alreadyLiked ? 'bg-rose-50 text-rose-600 border border-rose-200' : 'bg-slate-100 text-slate-700 hover:bg-slate-200/80' }}">
                        <svg class="w-4 h-4" fill="{{ $alreadyLiked ? 'currentColor' : 'none' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
                        <span class="tabular-nums">{{ $post->likes_count }}</span>
                    </button>
                </form>

                <button type="button"
                        @click="navigator.clipboard.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000)"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200/80 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/></svg>
                    <span x-text="copied ? 'Tersalin' : 'Salin'"></span>
                </button>
            </div>

            <button type="button" @click="openReport('post', {{ $post->id }})"
                    class="cursor-pointer inline-flex items-center gap-1.5 text-xs font-medium text-slate-400 hover:text-rose-600 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5"/></svg>
                Laporkan
            </button>
        </div>
    </article>

    <!-- Moderation History (Compact) -->
    @if($post->moderations->isNotEmpty())
        <section class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-3">Riwayat Moderasi</div>
            <div class="space-y-2">
                @foreach($post->moderations as $mod)
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs bg-slate-50 rounded-xl px-3.5 py-2.5">
                        <div>
                            <span class="font-semibold text-slate-800">{{ $mod->action->label() }}</span>
                            <span class="text-slate-500">oleh {{ $mod->moderator?->name }}</span>
                            @if($mod->note)
                                <span class="text-slate-600"> — {{ $mod->note }}</span>
                            @endif
                        </div>
                        <span class="text-slate-400">{{ $mod->created_at->format('d M Y') }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Comments -->
    <section id="comments" class="rounded-3xl bg-white border border-slate-200/80 p-6 sm:p-8">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Diskusi ({{ $post->comments_count }})</h2>

        <form action="{{ route('posts.comments.store', $post) }}" method="POST" class="mb-6">
            @csrf
            <textarea name="body" rows="2" required minlength="2" maxlength="1000"
                      placeholder="Tulis pertanyaan atau komentar..."
                      class="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 transition"></textarea>
            <div class="flex justify-end mt-2">
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-600 transition">
                    Kirim
                </button>
            </div>
        </form>

        <div class="space-y-3">
            @forelse($post->comments as $comment)
                <div class="rounded-2xl bg-slate-50/80 border border-slate-100 p-4">
                    <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-slate-900">{{ $comment->user?->name }}</span>
                            @if($comment->user?->isModerator())
                                <span class="rounded-full bg-blue-50 text-blue-700 font-semibold px-2 py-0.5 text-[10px]">
                                    {{ $comment->user->roleLabel() }}
                                </span>
                            @endif
                            <span class="text-slate-400">{{ $comment->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" @click="openReport('comment', {{ $comment->id }})"
                                    class="cursor-pointer text-slate-400 hover:text-rose-600 text-xs transition">
                                Laporkan
                            </button>
                            @can('delete', $comment)
                                <form action="{{ route('comments.destroy', $comment) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cursor-pointer text-slate-400 hover:text-rose-600 text-xs transition">Hapus</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                    <p class="text-sm text-slate-700 whitespace-pre-line break-anywhere">{{ $comment->body }}</p>
                </div>
            @empty
                <p class="text-xs text-slate-400 text-center py-4">Belum ada komentar.</p>
            @endforelse
        </div>
    </section>

    <!-- Sleek Report Modal with Smooth Spring Transition -->
    <div x-show="reportModal" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/40 backdrop-blur-xs"
         @keydown.escape.window="reportModal = false">
        <div @click.outside="reportModal = false"
             x-show="reportModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-slate-200">
            <h3 class="text-base font-bold text-slate-900 mb-1">Laporkan Konten</h3>
            <p class="text-xs text-slate-500 mb-4">Laporan akan ditinjau oleh Admin Prodi.</p>
            <form action="{{ route('reports.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="reportable_type" :value="reportType">
                <input type="hidden" name="reportable_id" :value="reportId">
                <textarea name="reason" rows="3" required minlength="5" maxlength="255"
                          placeholder="Alasan pelaporan..."
                          class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:border-rose-500 focus:bg-white focus:outline-none"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="reportModal = false" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                    <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">Kirim Laporan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
