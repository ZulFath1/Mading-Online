@extends('layouts.app')

@section('title', $post ? 'Edit Postingan' : (auth()->user()->isModerator() ? 'Terbitkan' : 'Ajukan'))

@section('content')
@php
    $isEdit = $post !== null;
    $remaining = max(0, 5 - ($isEdit ? $post->attachments->count() : 0));
    $editorBody = $isEdit ? \App\Support\HtmlSanitizer::forEditor($post->body) : '';
    $isMod = auth()->user()->isModerator();
    $initialTags = old('tags', $post ? $post->tags->pluck('name')->implode(', ') : '');
@endphp

<div class="max-w-3xl mx-auto">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">
                {{ $isEdit ? 'Edit Postingan' : ($isMod ? 'Terbitkan Informasi' : 'Ajukan Postingan') }}
            </h1>
            <p class="text-xs text-slate-600 mt-0.5">
                {{ $isMod ? 'Langsung tampil di beranda.' : 'Ditinjau moderator sebelum tampil.' }}
            </p>
        </div>
        <a href="{{ route('home') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">Batal</a>
    </div>

    <form action="{{ $isEdit ? route('posts.update', $post) : route('posts.store') }}"
          method="POST"
          enctype="multipart/form-data"
          x-data="{
              titleLen: {{ mb_strlen(old('title', $post->title ?? '')) }},
              tags: @js(array_values(array_filter(array_map('trim', explode(',', $initialTags))))),
              tagInput: '',
              pin: @js((bool) old('is_pinned', $post->is_pinned ?? false)),
              files: [],
              slots: {{ $remaining }},
              fileError: '',
              clearFiles() {
                  this.$refs.upload.value = '';
                  this.files = [];
                  this.fileError = '';
              },
              addTag() {
                  const val = this.tagInput.replace(/,/g, '').trim();
                  if (val && this.tags.length < 5 && !this.tags.includes(val)) {
                      this.tags.push(val);
                  }
                  this.tagInput = '';
              },
              removeTag(i) {
                  this.tags.splice(i, 1);
              },
              handleFiles(e) {
                  const selected = Array.from(e.target.files);
                  this.fileError = '';
                  if (selected.length > this.slots) {
                      this.clearFiles();
                      this.fileError = 'Anda memilih ' + selected.length + ' berkas. Pilih ulang maksimal ' + this.slots + ' berkas.';
                      return;
                  }
                  for (const f of selected) {
                      const pdf = /\.pdf$/i.test(f.name);
                      const limit = pdf ? 5 : 2;
                      if ((!pdf && !/\.(jpe?g|png|webp)$/i.test(f.name)) || f.size === 0 || f.size > limit * 1024 * 1024) {
                          this.clearFiles();
                          this.fileError = f.name + ' tidak sesuai format atau ukuran. Pilih ulang berkas.';
                          return;
                      }
                  }
                  this.files = selected.map(f => ({
                      name: f.name,
                      size: (f.size / 1024 / 1024 >= 1) ? (f.size / 1024 / 1024).toFixed(2) + ' MB' : (f.size / 1024).toFixed(0) + ' KB'
                  }));
              }
          }"
          class="rounded-3xl bg-white border border-slate-200/80 p-6 sm:p-8 shadow-sm shadow-slate-900/[0.02] space-y-5">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <!-- Title -->
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="title" class="text-xs font-semibold text-slate-700">Judul</label>
                <span class="text-[11px] tabular-nums" :class="titleLen > 135 ? 'text-amber-600 font-semibold' : 'text-slate-600'" x-text="titleLen + '/150'"></span>
            </div>
            <input id="title" type="text" name="title" maxlength="150" required
                   value="{{ old('title', $post->title ?? '') }}"
                   @input="titleLen = $event.target.value.length"
                   placeholder="Tulis judul singkat dan jelas..."
                   class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm font-medium focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 transition">
        </div>

        <!-- Category & Type -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="category_id" class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori</label>
                <select id="category_id" name="category_id" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
                    <option value="">Pilih kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id', $post->category_id ?? '') == $cat->id)>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="type" class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis</label>
                <select id="type" name="type" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
                    @foreach(\App\Enums\PostType::cases() as $pt)
                        <option value="{{ $pt->value }}" @selected(old('type', $post?->type?->value ?? ($isMod ? 'pengumuman' : 'karya')) === $pt->value)>
                            {{ $pt->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Body (Pertahankan format HTML tersanitasi saat edit) -->
        <div>
            <label for="body" class="block text-xs font-semibold text-slate-700 mb-1.5">Isi</label>
            @if ($isEdit && $editorBody !== strip_tags($editorBody))
                <p class="mb-2 text-xs text-slate-600">Isi ini menggunakan format HTML. Pertahankan tag saat mengubah teks agar format dan tautan tetap tersimpan.</p>
            @endif
            <textarea id="body" name="body" rows="6" required minlength="10"
                      placeholder="Tulis detail informasi..."
                      class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 transition">{{ old('body', $editorBody) }}</textarea>
        </div>

        <!-- Interactive Tag Chips -->
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="tag-input" class="text-xs font-semibold text-slate-700">Tag</label>
                <span class="text-[11px] text-slate-600 tabular-nums" x-text="tags.length + '/5'"></span>
            </div>
            <input type="hidden" name="tags" :value="tags.join(', ')">
            <div class="flex flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 focus-within:border-blue-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-blue-500/10 transition">
                <template x-for="(tag, idx) in tags" :key="idx">
                    <span class="animate-pop-in inline-flex items-center gap-1 rounded-lg bg-slate-900 text-white text-xs font-medium px-2.5 py-1">
                        <span x-text="'#' + tag"></span>
                        <button type="button" @click="removeTag(idx)" :aria-label="'Hapus tag ' + tag" class="text-slate-300 hover:text-white ml-0.5">×</button>
                    </span>
                </template>
                <input id="tag-input" type="text" x-model="tagInput"
                       @keydown.enter.prevent="addTag()"
                       @keydown.,.prevent="addTag()"
                       @blur="addTag()"
                       :disabled="tags.length >= 5"
                       placeholder="Ketik lalu Enter..."
                       class="flex-1 min-w-[120px] bg-transparent text-sm outline-none placeholder:text-slate-600">
            </div>
        </div>

        <!-- Interactive File Dropzone with Live Preview Chips -->
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Lampiran <span class="font-normal text-slate-600">(JPG/PNG/WebP ≤ 2 MB, PDF ≤ 5 MB)</span></label>
            @if ($remaining === 0)
            <p class="text-sm text-slate-600">Lima lampiran sudah tersimpan. Hapus salah satu di bawah sebelum menambah berkas.</p>
            @else
            <label for="attachments" class="upload-choice flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50 hover:border-blue-400 hover:bg-blue-50/30 p-5 cursor-pointer transition">
                <svg class="w-6 h-6 text-slate-600 mb-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                <span class="text-xs font-semibold text-slate-700">Pilih berkas (maks. {{ $remaining }})</span>
                <input id="attachments" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" x-ref="upload" @change="handleFiles($event)" aria-describedby="file-message" style="position:absolute;width:1px;height:1px;clip-path:inset(50%)">
            </label>
            <p id="file-message" x-cloak x-show="fileError" role="alert" class="mt-2 text-xs text-rose-700 break-anywhere" x-text="fileError"></p>
            <button type="button" class="mt-2 text-xs text-blue-700 underline" x-cloak x-show="files.length" @click="clearFiles()">Hapus pilihan baru</button>
            @endif
            <div x-show="files.length > 0" x-cloak class="mt-2.5 flex flex-wrap gap-2">
                <template x-for="(f, idx) in files" :key="idx">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs px-2.5 py-1">
                        <span class="font-medium truncate max-w-[180px]" x-text="f.name"></span>
                        <span class="text-slate-600" x-text="f.size"></span>
                    </span>
                </template>
            </div>
        </div>

        @if($isMod)
        <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-5 text-xs font-medium text-slate-700">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_important" value="1" @checked(old('is_important', $post->is_important ?? false)) class="rounded border-slate-300 text-blue-600">
                    <span>Penting (kirim email)</span>
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_pinned" x-model="pin" value="1" @checked(old('is_pinned', $post->is_pinned ?? false)) class="rounded border-slate-300 text-amber-500">
                    <span>Sematkan di atas</span>
                </label>
            </div>
            <label x-show="pin" class="block text-xs font-semibold text-slate-700" for="expired_at">Batas sematan (WITA, opsional)</label>
            <input id="expired_at" x-show="pin" :disabled="!pin" type="datetime-local" name="expired_at"
                   value="{{ old('expired_at', $post?->expired_at?->copy()->setTimezone(\App\Support\CampusTime::ZONE)->format('Y-m-d\TH:i')) }}"
                   class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-600">
        </div>
        @endif

        <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
            <button type="submit" name="submit_action" value="draft"
                    class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                Simpan Draf
            </button>
            <button type="submit" name="submit_action" value="{{ $isMod ? 'publish' : 'submit' }}"
                    class="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white hover:bg-blue-600 active:scale-[0.98] transition">
                {{ $isMod ? 'Terbitkan' : 'Ajukan Moderasi' }}
            </button>
        </div>
    </form>

    @if($isEdit && $post->attachments->isNotEmpty())
        <div class="mt-5 rounded-3xl bg-white border border-slate-200/80 p-6 space-y-3">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-600">Lampiran Tersimpan ({{ $post->attachments->count() }}/5)</div>
            <div class="divide-y divide-slate-100">
                @foreach($post->attachments as $att)
                    <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-800 truncate">{{ $att->original_name }}</div>
                            <div class="text-slate-600">{{ $att->formattedSize() }}</div>
                        </div>
                        <form action="{{ route('attachments.destroy', $att) }}" method="POST" onsubmit="return confirm('Hapus lampiran ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                Hapus
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
