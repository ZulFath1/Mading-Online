@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Kategori</h1>
            <p class="text-xs text-slate-400 mt-0.5">Kelola pengelompokan informasi mading.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900 transition">← Dashboard</a>
    </div>

    <form action="{{ route('admin.categories.store') }}" method="POST"
          class="rounded-2xl bg-white border border-slate-200/80 p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
        @csrf
        <div class="sm:col-span-4">
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Nama Kategori</label>
            <input type="text" name="name" required class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs focus:border-blue-500 focus:bg-white focus:outline-none">
        </div>
        <div class="sm:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Warna</label>
            <input type="color" name="color" value="#2563EB" class="w-full h-9 rounded-xl border border-slate-200 bg-white p-1">
        </div>
        <div class="sm:col-span-4">
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Deskripsi</label>
            <input type="text" name="description" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs focus:border-blue-500 focus:bg-white focus:outline-none">
        </div>
        <button type="submit" class="sm:col-span-2 cursor-pointer rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-600 transition">
            + Tambah
        </button>
    </form>

    <div class="rounded-2xl bg-white border border-slate-200/80 divide-y divide-slate-100">
        @foreach($categories as $cat)
            <div class="p-4 flex items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $cat->color }}"></span>
                        <span class="text-sm font-semibold text-slate-900">{{ $cat->name }}</span>
                        <span class="text-xs text-slate-400 tabular-nums">{{ $cat->posts_count }} postingan</span>
                    </div>
                    @if($cat->description)
                        <p class="text-xs text-slate-500 mt-1">{{ $cat->description }}</p>
                    @endif
                </div>
                @if($cat->posts_count === 0)
                    <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="cursor-pointer text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
