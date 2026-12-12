@extends('layouts.app')

@section('title', $post->title)

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div class="flex items-center justify-between text-xs text-slate-500">
        <a href="{{ route('home') }}" class="hover:text-blue-600 font-medium">← Kembali ke Beranda</a>
        @if($post->semester)
            <span>Periode: {{ $post->semester->name }}</span>
        @endif
    </div>

    <article class="rounded-2xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
        <!-- Badges -->
        <div class="flex flex-wrap items-center gap-2 text-xs mb-3">
            @if($post->category)
                <a href="{{ route('categories.show', $post->category->slug) }}"
                   class="rounded-full px-3 py-0.5 font-semibold text-white"
                   style="background-color: {{ $post->category->color }}">
                    {{ $post->category->name }}
                </a>
            @endif
            @if($post->isOfficial())
                <span class="rounded-full bg-blue-100 text-blue-700 font-semibold px-2.5 py-0.5">✓ Resmi Prodi</span>
            @endif
            @if($post->is_pinned)
                <span class="rounded-full bg-orange-100 text-orange-800 font-semibold px-2.5 py-0.5">📌 Disematkan</span>
            @endif
            <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $post->status->badgeClasses() }}">
                {{ $post->status->label() }}
            </span>
        </div>

        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 leading-tight mb-3 break-anywhere">
            {{ $post->title }}
        </h1>

        <div class="flex flex-wrap items-center justify-between gap-3 pb-5 mb-5 border-b border-slate-100 text-xs text-slate-500">
            <div class="flex items-center gap-2">
                <span class="font-semibold text-slate-800">{{ $post->user?->name }}</span>
                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px]">{{ $post->user?->roleLabel() }}</span>
                <span>•</span>
                <span>{{ ($post->published_at ?? $post->created_at)->format('d M Y, H:i') }}</span>
                <span>•</span>
                <span>👁️ {{ $post->views_count }} dilihat</span>
            </div>

            <div class="flex items-center gap-2">
                @can('update', $post)
                    <a href="{{ route('posts.edit', $post) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Edit
                    </a>
                @endcan
                @can('delete', $post)
                    <form action="{{ route('posts.destroy', $post) }}" method="POST" onsubmit="return confirm('Hapus postingan ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                            Hapus
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        <!-- Body (Sanitized HTML) -->
        <div class="prose-mading text-slate-700 text-sm sm:text-base">
            {!! $post->body !!}
        </div>

        <!-- Tags -->
        @if($post->tags->isNotEmpty())
            <div class="flex flex-wrap gap-1.5 mt-6">
                @foreach($post->tags as $tag)
                    <a href="{{ route('search.index', ['q' => $tag->name]) }}"
                       class="text-xs rounded-md bg-slate-100 text-slate-600 hover:bg-blue-50 hover:text-blue-700 px-2.5 py-1">
                        #{{ $tag->name }}
                    </a>
                @endforeach
            </div>
        @endif

        <!-- Attachments -->
        @if($post->attachments->isNotEmpty())
            <div class="mt-6 pt-5 border-t border-slate-100">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Lampiran ({{ $post->attachments->count() }})</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($post->attachments as $att)
                        <a href="{{ $att->signedUrl() }}"
                           class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 hover:border-blue-400 hover:bg-blue-50/40 transition">
                            <div class="min-w-0 pr-3">
                                <div class="text-sm font-semibold text-slate-800 truncate">
                                    {{ $att->isImage() ? '🖼️' : '📄' }} {{ $att->original_name }}
                                </div>
                                <div class="text-xs text-slate-500">{{ $att->formattedSize() }} • {{ $att->mime_type }}</div>
                            </div>
                            <span class="text-xs font-semibold text-blue-600 shrink-0">Unduh</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Action Bar: Like, Share, Report -->
        <div x-data="{ showReport: false, copied: false }" class="mt-6 pt-5 border-t border-slate-100">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <form action="{{ route('posts.like', $post) }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs sm:text-sm font-semibold transition {{ $alreadyLiked ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            <span>👍</span>
                            <span>{{ $alreadyLiked ? 'Disukai' : 'Suka' }} ({{ $post->likes_count }})</span>
                        </button>
                    </form>

                    <button type="button"
                            @click="navigator.clipboard.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000)"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-200">
                        <span>🔗</span>
                        <span x-text="copied ? 'Tautan Disalin!' : 'Salin Tautan'"></span>
                    </button>
                </div>

                <button type="button" @click="showReport = !showReport"
                        class="text-xs font-semibold text-slate-500 hover:text-rose-600">
                    🚩 Laporkan Konten
                </button>
            </div>

            <!-- Inline Report Form -->
            <form x-show="showReport" x-cloak action="{{ route('reports.store') }}" method="POST"
                  class="mt-4 rounded-xl bg-rose-50/70 border border-rose-200 p-4 space-y-3">
                @csrf
                <input type="hidden" name="reportable_type" value="post">
                <input type="hidden" name="reportable_id" value="{{ $post->id }}">
                <label class="block text-xs font-semibold text-rose-900">Alasan Pelaporan Konten (RB-07 / RB-10)</label>
                <input type="text" name="reason" required minlength="5" maxlength="255"
                       placeholder="Jelaskan alasan konten ini tidak pantas atau melanggar aturan..."
                       class="w-full rounded-lg border border-rose-300 bg-white px-3 py-2 text-sm">
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showReport = false" class="text-xs text-slate-600 px-3 py-1.5">Batal</button>
                    <button type="submit" class="rounded-lg bg-rose-600 text-white text-xs font-semibold px-3.5 py-1.5 hover:bg-rose-700">
                        Kirim Laporan
                    </button>
                </div>
            </form>
        </div>
    </article>

    <!-- Riwayat Moderasi (jika ada) -->
    @if($post->moderations->isNotEmpty())
        <section class="rounded-2xl bg-white border border-slate-200 p-6">
            <h2 class="text-sm font-bold text-slate-800 mb-3">Riwayat Moderasi</h2>
            <div class="space-y-2.5">
                @foreach($post->moderations as $mod)
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs">
                        <div class="flex items-center justify-between font-semibold text-slate-800">
                            <span>{{ $mod->action->label() }} oleh {{ $mod->moderator?->name }}</span>
                            <span class="text-slate-400">{{ $mod->created_at->format('d M Y, H:i') }}</span>
                        </div>
                        @if($mod->note)
                            <p class="text-slate-600 mt-1">Catatan: {{ $mod->note }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Komentar Publik (FR-09) -->
    <section id="comments" class="rounded-2xl bg-white border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">Komentar &amp; Tanya Jawab ({{ $post->comments_count }})</h2>

        <form action="{{ route('posts.comments.store', $post) }}" method="POST" class="mb-6 space-y-2.5">
            @csrf
            <textarea name="body" rows="3" required minlength="2" maxlength="1000"
                      placeholder="Tulis pertanyaan atau tanggapan Anda..."
                      class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"></textarea>
            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-blue-700">
                    Kirim Komentar
                </button>
            </div>
        </form>

        <div class="space-y-3">
            @forelse($post->comments as $comment)
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                    <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-800">{{ $comment->user?->name }}</span>
                            @if($comment->user?->isModerator())
                                <span class="rounded-full bg-blue-100 text-blue-700 font-semibold px-2 py-0.5 text-[11px]">
                                    {{ $comment->user->roleLabel() }}
                                </span>
                            @endif
                            <span class="text-slate-400">{{ $comment->created_at->diffForHumans() }}</span>
                        </div>
                        @can('delete', $comment)
                            <form action="{{ route('comments.destroy', $comment) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                            </form>
                        @endcan
                    </div>
                    <p class="text-sm text-slate-700 whitespace-pre-line break-anywhere">{{ $comment->body }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500 text-center py-4">Belum ada komentar. Jadilah yang pertama bertanya!</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
