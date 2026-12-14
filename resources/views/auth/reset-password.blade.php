@extends('layouts.app')

@section('title', 'Atur Sandi Baru')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center py-6">
    <div class="w-full max-w-md rounded-3xl bg-white border border-slate-200/80 p-8 shadow-xl shadow-slate-900/5">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Atur Kata Sandi Baru</h1>
        <p class="text-xs text-slate-500 mt-1 mb-6">Gunakan minimal 8 karakter untuk keamanan akun Anda.</p>

        <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Kampus</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Baru</label>
                <input id="password" type="password" name="password" required minlength="8"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-600 transition">
                Simpan Kata Sandi
            </button>
        </form>
    </div>
</div>
@endsection
