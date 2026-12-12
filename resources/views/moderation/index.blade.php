@extends('layouts.app')

@section('title', 'Antrean Moderasi')

@section('content')
<div class="space-y-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Antrean Moderasi Konten (Master-Detail)</h1>
        <p class="text-xs text-slate-500">Tinjau pengajuan karya dan kegiatan mahasiswa dari yang terlama. Dilindungi penguncian baris (row-level locking).</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Master Queue List -->
        <aside class="lg:col-span-4 space-y-2.5">
            @forelse($queue as $item)
                <a href="{{ route('moderation.index', ['selected' => $item->id]) }}"
                   class="block rounded-xl border p-4 transition {{ $selectedPost && $selectedPost->id === $item->id ? 'border-blue-500 bg-blue-50/70 shadow-xs' : 'border-slate-200 bg-white hover:border-blue-300' }}">
                    <div class="flex items-center justify-between text-[11px] mb-1">
                        <span class="font-semibold text-amber-700 bg-amber-100 rounded-full px-2 py-0.5">Menunggu</span>
                        <span class="text-slate-400">{{ $item->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="text-sm font-bold text-slate-900 line-clamp-2 break-anywhere">{{ $item->title }}</div>
                    <div class="text-xs text-slate-500 mt-1">{{ $item->user?->name }} • {{ $item->category?->name }}</div>
                </a>
            @empty
                <div class="rounded-xl bg-white border border-slate-200 p-6 text-center text-sm text-slate-500">
                    🎉 Tidak ada antrean moderasi saat ini.
                </div>
            @endforelse
        </aside>

        <!-- Detail Review Panel -->
        <section class="lg:col-span-8">
            @if($selectedPost)
                <div class="rounded-2xl bg-white border border-slate-200 p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                        <div>
                            <span class="text-xs font-semibold rounded-full px-2.5 py-0.5 text-white" style="background-color: {{ $selectedPost->category?->color ?? '#2563eb' }}">
                                {{ $selectedPost->category?->name }}
                            </span>
                            <h2 class="text-xl font-bold text-slate-900 mt-2 break-anywhere">{{ $selectedPost->title }}</h2>
                            <div class="text-xs text-slate-500 mt-1">
                                Pengaju: <strong>{{ $selectedPost->user?->name }}</strong> ({{ $selectedPost->user?->email }}) • {{ $selectedPost->created_at->format('d M Y, H:i') }}
                            </div>
                        </div>
                    </div>

                    <!-- Panel Pemeriksaan Otomatis (Bab 9.5.5 .docx) -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-emerald-800">
                            ✓ Kategori valid ({{ $selectedPost->category?->name }})
                        </div>
                        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-emerald-800">
                            ✓ Jumlah tag: {{ $selectedPost->tags->count() }}/5 (RB-05)
                        </div>
                        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-emerald-800">
                            ✓ Lampiran: {{ $selectedPost->attachments->count() }}/5 berkas (RB-06)
                        </div>
                    </div>

                    <div class="prose-mading text-sm text-slate-700 bg-slate-50 rounded-xl p-4 border border-slate-100">
                        {!! $selectedPost->body !!}
                    </div>

                    @if($selectedPost->attachments->isNotEmpty())
                        <div class="space-y-2">
                            <div class="text-xs font-bold text-slate-500 uppercase">Lampiran Pengajuan</div>
                            @foreach($selectedPost->attachments as $att)
                                <a href="{{ $att->signedUrl() }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs text-blue-600 hover:bg-blue-50 mr-2">
                                    📎 {{ $att->original_name }} ({{ $att->formattedSize() }})
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <!-- Form Keputusan Moderasi (RB-04) -->
                    <form action="{{ route('moderation.decide', $selectedPost) }}" method="POST"
                          x-data="{ note: '{{ old('note', '') }}' }"
                          class="pt-4 border-t border-slate-200 space-y-4">
                        @csrf
                        <div>
                            <label for="note" class="block text-xs font-bold text-slate-700 mb-1">
                                Catatan / Alasan Moderasi (wajib min. 10 karakter jika Tolak atau Minta Revisi — RB-04)
                            </label>
                            <textarea id="note" name="note" rows="3" x-model="note"
                                      placeholder="Tulis umpan balik yang jelas bagi mahasiswa pengaju..."
                                      class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none"></textarea>
                            <div class="text-[11px] text-slate-400 mt-1" x-text="'Panjang catatan: ' + note.trim().length + ' karakter'"></div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2.5">
                            <button type="submit" name="action" value="reject"
                                    class="rounded-xl bg-rose-600 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-rose-700">
                                ✕ Tolak
                            </button>
                            <button type="submit" name="action" value="revise"
                                    class="rounded-xl bg-amber-500 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-amber-600">
                                ↺ Minta Revisi
                            </button>
                            <button type="submit" name="action" value="approve"
                                    class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-emerald-700 shadow-xs">
                                ✓ Setujui &amp; Terbitkan
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="rounded-2xl bg-white border border-slate-200 p-10 text-center text-sm text-slate-500">
                    Pilih salah satu postingan dari daftar antrean di sebelah kiri untuk meninjau detailnya.
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
