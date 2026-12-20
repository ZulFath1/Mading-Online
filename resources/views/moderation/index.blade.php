@extends('layouts.app')

@section('title', 'Moderasi')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Antrean Moderasi</h1>
            <p class="text-xs text-slate-600 mt-0.5">{{ $queue->count() }} menunggu peninjauan</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Master List -->
        <aside id="antrean" tabindex="-1" style="scroll-margin-top:5rem" class="lg:col-span-4 space-y-2.5">
            @forelse($queue as $item)
                <a href="{{ route('moderation.index', ['selected' => $item->id]) }}#tinjau"
                   class="block rounded-2xl border p-4 transition-all {{ $selectedPost && $selectedPost->id === $item->id ? 'border-slate-900 bg-white shadow-md shadow-slate-900/5 ring-1 ring-slate-900' : 'border-slate-200/80 bg-white hover:border-slate-300' }}">
                    <div class="flex items-center justify-between text-[11px] mb-1.5">
                        <span class="inline-flex items-center gap-1.5 font-semibold text-amber-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Menunggu
                        </span>
                        <span class="text-slate-600">{{ $item->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="text-sm font-bold text-slate-900 line-clamp-2 break-anywhere">{{ $item->title }}</div>
                    <div class="text-xs text-slate-500 mt-1.5 truncate">{{ $item->user?->name }} • {{ $item->category?->name }}</div>
                </a>
            @empty
                <div class="rounded-2xl bg-white border border-slate-200/80 p-10 text-center">
                    <p class="text-sm font-medium text-slate-500">Semua antrean bersih.</p>
                </div>
            @endforelse
        </aside>

        <!-- Detail Review Pane -->
        <section id="tinjau" tabindex="-1" style="scroll-margin-top:5rem" class="lg:col-span-8">
            <a class="lg:hidden text-sm font-semibold text-blue-700" href="#antrean">Kembali ke antrean</a>
            @if($selectedPost)
                <div class="rounded-3xl bg-white border border-slate-200/80 p-6 sm:p-8 shadow-sm shadow-slate-900/[0.02] space-y-6">
                    <div class="pb-5 border-b border-slate-100">
                        <div class="flex flex-wrap items-center gap-2 text-xs mb-3">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 text-slate-700 px-3 py-1 font-medium">
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $selectedPost->category?->color ?? '#2563eb' }}"></span>
                                {{ $selectedPost->category?->name }}
                            </span>
                            <span class="rounded-full bg-emerald-50 text-emerald-700 px-2.5 py-1 font-medium">Tag {{ $selectedPost->tags->count() }}/5</span>
                            <span class="rounded-full bg-emerald-50 text-emerald-700 px-2.5 py-1 font-medium">Lampiran {{ $selectedPost->attachments->count() }}/5</span>
                        </div>
                        <h2 class="text-xl font-bold tracking-tight text-slate-900 break-anywhere">{{ $selectedPost->title }}</h2>
                        <div class="text-xs text-slate-600 mt-1.5">
                            {{ $selectedPost->user?->name }} • {{ $selectedPost->created_at->copy()->setTimezone(\App\Support\CampusTime::ZONE)->format('d M Y, H:i') }} WITA
                        </div>
                    </div>

                    <div class="prose-mading text-sm bg-slate-50/80 rounded-2xl p-5 border border-slate-100">
                        {!! $selectedPost->body !!}
                    </div>

                    @if($selectedPost->attachments->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach($selectedPost->attachments as $att)
                                <a href="{{ $att->signedUrl() }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 hover:border-blue-400 hover:text-blue-600 transition">
                                    <span>{{ $att->original_name }}</span>
                                    <span class="text-slate-600">{{ $att->formattedSize() }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <!-- Interactive Moderation Decision Form -->
                    <form action="{{ route('moderation.decide', $selectedPost) }}" method="POST"
                          x-data="{ note: @js(old('note', '')) }"
                          class="pt-5 border-t border-slate-100 space-y-4">
                        @csrf
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="note" class="text-xs font-semibold text-slate-700">Catatan Moderator</label>
                                <span class="text-[11px] font-medium tabular-nums"
                                      :class="note.trim().length >= 10 ? 'text-emerald-600' : 'text-slate-600'"
                                      x-text="note.trim().length >= 10 ? 'Siap untuk Tolak/Revisi (' + note.trim().length + ')' : note.trim().length + '/10 karakter (wajib jika tolak/revisi)'"></span>
                            </div>
                            <textarea id="note" name="note" rows="3" x-model="note"
                                      placeholder="Tulis catatan atau alasan keputusan..."
                                      class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 transition"></textarea>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button type="submit" name="action" value="reject"
                                    class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-600 hover:text-white transition">
                                Tolak
                            </button>
                            <button type="submit" name="action" value="revise"
                                    class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-800 hover:bg-amber-500 hover:text-white transition">
                                Minta Revisi
                            </button>
                            <button type="submit" name="action" value="approve"
                                    class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-semibold text-white hover:bg-emerald-700 active:scale-[0.98] transition shadow-xs">
                                Setujui &amp; Terbitkan
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="rounded-3xl bg-white border border-slate-200/80 p-12 text-center text-sm text-slate-600">
                    Pilih pengajuan di sebelah kiri untuk meninjau.
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
