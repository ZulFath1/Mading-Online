@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Profil &amp; Preferensi</h1>
        <p class="text-xs text-slate-400 mt-0.5">{{ $user->email }} • {{ $user->roleLabel() }}</p>
    </div>

    <form action="{{ route('profile.update') }}" method="POST"
          class="rounded-3xl bg-white border border-slate-200/80 p-6 sm:p-8 shadow-sm shadow-slate-900/[0.02] space-y-6">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Tampilan</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="100"
                   class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 transition">
        </div>

        <label class="flex items-start justify-between gap-4 rounded-2xl bg-slate-50 border border-slate-200/70 p-4 cursor-pointer">
            <div>
                <div class="text-xs font-semibold text-slate-900">Ringkasan Email Harian</div>
                <div class="text-xs text-slate-500 mt-0.5">Terima rangkuman pengumuman reguler setiap pukul 07.00 WITA.</div>
            </div>
            <input type="checkbox" name="email_digest" value="1" @checked(old('email_digest', $user->email_digest))
                   class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
        </label>

        <div class="pt-5 border-t border-slate-100 space-y-4">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Ubah Kata Sandi (Opsional)</div>

            <div>
                <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Saat Ini</label>
                <input id="current_password" type="password" name="current_password"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="new_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Baru</label>
                    <input id="new_password" type="password" name="new_password" minlength="8"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label for="new_password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Sandi Baru</label>
                    <input id="new_password_confirmation" type="password" name="new_password_confirmation" minlength="8"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between pt-4 border-t border-slate-100">
            <a href="{{ route('privacy') }}" class="text-xs text-slate-400 hover:text-slate-700 underline underline-offset-2">
                Kebijakan Privasi
            </a>
            <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white hover:bg-blue-600 transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
