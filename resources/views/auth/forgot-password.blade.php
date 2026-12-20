@extends('layouts.app')

@section('title', 'Reset Kata Sandi')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center py-6">
    <div class="w-full max-w-md rounded-3xl bg-white border border-slate-200/80 p-8 shadow-xl shadow-slate-900/5">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-slate-900 mb-6 transition">
            ← Kembali ke Masuk
        </a>

        <h1 class="text-xl font-bold tracking-tight text-slate-900">Lupa Kata Sandi</h1>
        <p class="text-xs text-slate-500 mt-1 mb-6">{{ config('mail.default') === 'log' ? 'Mode demo lokal. Email tidak dikirim ke kotak masuk.' : 'Masukkan email kampus Anda untuk menerima tautan pengaturan ulang sandi.' }}</p>

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Kampus</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="nama@mhs.ulm.ac.id"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 transition">
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-600 active:scale-[0.99] transition">
                Kirim Tautan Reset
            </button>
        </form>
    </div>
</div>
@endsection
