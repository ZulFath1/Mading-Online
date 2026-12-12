@extends('layouts.app')

@section('title', 'Kelola Kategori')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-slate-900">Kelola Kategori Informasi (FR-05)</h1>
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-blue-600 hover:underline">← Dashboard</a>
    </div>

    <form action="{{ route('admin.categories.store') }}" method="POST" class="rounded-2xl bg-white border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Kategori</label>
            <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Warna Badge</label>
            <input type="color" name="color" value="#2563EB" class="w-full h-9 rounded-lg border border-slate-300 p-1">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Deskripsi</label>
            <input type="text" name="description" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
            ＋ Tambah Kategori
        </button>
    </form>

    <div class="rounded-2xl bg-white border border-slate-200 divide-y divide-slate-100">
        @foreach($categories as $cat)
            <div class="p-4 flex items-center justify-between gap-4">
                <div>
                    <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold text-white" style="background-color: {{ $cat->color }}">
                        {{ $cat->name }}
                    </span>
                    <span class="text-xs text-slate-400 ml-2">{{ $cat->posts_count }} postingan</span>
                    <p class="text-xs text-slate-500 mt-1">{{ $cat->description }}</p>
                </div>
                @if($cat->posts_count === 0)
                    <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
