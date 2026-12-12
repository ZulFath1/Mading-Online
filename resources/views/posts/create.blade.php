@extends('layouts.app')

@section('title', $post ? 'Edit Postingan' : (auth()->user()->isModerator() ? 'Terbitkan Pengumuman' : 'Ajukan Postingan'))

@section('content')
@php
    $isEdit = $post !== null;
    $isMod = auth()->user()->isModerator();
@endphp

<div class="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8">
        <div class="rounded-2xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs">
            <h1 class="text-xl font-bold text-slate-900 mb-1">
                {{ $isEdit ? 'Edit Postingan' : ($isMod ? 'Terbitkan Pengumuman / Informasi Resmi' : 'Ajukan Postingan Karya / Kegiatan') }}
            </h1>
            <p class="text-xs text-slate-500 mb-6">
                {{ $isMod ? 'Pengumuman dosen & admin langsung terbit tanpa moderasi (RB-03).' : 'Postingan mahasiswa masuk antrean moderasi dosen/admin sebelum terbit (RB-02).' }}
            </p>

            <form action="{{ $isEdit ? route('posts.update', $post) : route('posts.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  x-data="{ titleLen: {{ mb_strlen(old('title', $post->title ?? '')) }} }"
                  class="space-y-5">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="title" class="text-sm font-semibold text-slate-700">1. Judul Postingan *</label>
                        <span class="text-xs text-slate-400" x-text="titleLen + '/150'"></span>
                    </div>
                    <input id="title" type="text" name="title" maxlength="150" required
                           value="{{ old('title', $post->title ?? '') }}"
                           @input="titleLen = $event.target.value.length"
                           placeholder="Contoh: Jadwal Seminar Proposal atau Karya Aplikasi IoT Mahasiswa TI"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="category_id" class="block text-sm font-semibold text-slate-700 mb-1">Kategori * (RB-05)</label>
                        <select id="category_id" name="category_id" required
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-blue-500 focus:outline-none">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" @selected(old('category_id', $post->category_id ?? '') == $cat->id)>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="type" class="block text-sm font-semibold text-slate-700 mb-1">Jenis Postingan *</label>
                        <select id="type" name="type" required
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-blue-500 focus:outline-none">
                            @foreach(\App\Enums\PostType::cases() as $pt)
                                <option value="{{ $pt->value }}" @selected(old('type', $post?->type?->value ?? ($isMod ? 'pengumuman' : 'karya')) === $pt->value)>
                                    {{ $pt->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="body" class="block text-sm font-semibold text-slate-700 mb-1">Isi Informasi *</label>
                    <textarea id="body" name="body" rows="7" required minlength="10"
                              placeholder="Tulis isi pengumuman atau deskripsi karya secara jelas dan informatif..."
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">{{ old('body', $post ? strip_tags($post->body) : '') }}</textarea>
                </div>

                <div>
                    <label for="tags" class="block text-sm font-semibold text-slate-700 mb-1">Tag (pisahkan dengan koma, maks. 5 tag — RB-05)</label>
                    <input id="tags" type="text" name="tags"
                           value="{{ old('tags', $post ? $post->tags->pluck('name')->implode(', ') : '') }}"
                           placeholder="Contoh: Magang, MBKM, Laravel"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none">
                </div>

                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                    <label for="attachments" class="block text-sm font-semibold text-slate-700 mb-1">2. Lampiran (Opsional, maks. 5 berkas — RB-06)</label>
                    <input id="attachments" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf"
                           class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-600 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-blue-700">
                    <p class="text-[11px] text-slate-500 mt-1.5">Format diizinkan: JPG, PNG, WebP (maks. 2 MB) dan PDF (maks. 5 MB).</p>
                </div>

                @if($isMod)
                <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-4 space-y-3">
                    <div class="text-xs font-bold uppercase tracking-wider text-blue-700">Opsi Khusus Dosen / Admin Prodi</div>
                    <div class="flex flex-wrap gap-6 text-sm">
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" name="is_important" value="1" @checked(old('is_important', $post->is_important ?? false))
                                   class="rounded border-slate-300 text-blue-600">
                            <span>Tandai Penting (kirim email segera)</span>
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $post->is_pinned ?? false))
                                   class="rounded border-slate-300 text-orange-600">
                            <span>Sematkan di atas beranda (maks. 3 — RB-08)</span>
                        </label>
                    </div>
                    <div>
                        <label for="expired_at" class="block text-xs font-semibold text-slate-600 mb-1">Masa Tayang Sematan (Opsional)</label>
                        <input id="expired_at" type="datetime-local" name="expired_at"
                               value="{{ old('expired_at', $post?->expired_at?->format('Y-m-d\TH:i')) }}"
                               class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                    </div>
                </div>
                @endif

                <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="submit" name="submit_action" value="draft"
                            class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Simpan Draf
                    </button>
                    <button type="submit" name="submit_action" value="{{ $isMod ? 'publish' : 'submit' }}"
                            class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 shadow-xs">
                        {{ $isMod ? '3. Terbitkan Sekarang' : '3. Ajukan ke Moderator' }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <aside class="lg:col-span-4 space-y-4">
        <div class="rounded-2xl bg-white border border-slate-200 p-5 text-xs text-slate-600 space-y-2.5">
            <h2 class="text-sm font-bold text-slate-900">Aturan Komunitas &amp; Validasi</h2>
            <ul class="list-disc ml-4 space-y-1.5">
                <li>Gunakan bahasa akademik yang sopan dan informasi yang dapat dipertanggungjawabkan.</li>
                <li>Jangan mencantumkan data pribadi sensitif (seperti nomor KTP/WA pribadi tanpa izin) sesuai UU PDP.</li>
                <li>Satu postingan memiliki tepat <strong>1 kategori</strong> dan maksimal <strong>5 tag</strong> (RB-05).</li>
                <li>Maksimal <strong>5 lampiran</strong>: Gambar ≤ 2 MB dan PDF ≤ 5 MB (RB-06).</li>
            </ul>
        </div>
    </aside>
</div>
@endsection
