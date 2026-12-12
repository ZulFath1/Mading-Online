@extends('layouts.app')

@section('title', 'Masuk — Mading Online TI ULM')

@section('content')
<div class="max-w-5xl mx-auto py-6 sm:py-10">
    <div class="grid grid-cols-1 lg:grid-cols-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <!-- Left Info Panel (Bab 9.5.1 .docx) -->
        <div class="bg-gradient-to-br from-blue-600 to-blue-800 text-white p-8 sm:p-10 flex flex-col justify-between">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold mb-6">
                    🎓 Program Studi Teknologi Informasi — FT ULM
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold leading-tight mb-4">
                    Satu Kanal Resmi Informasi Akademik, Karya &amp; Kegiatan
                </h1>
                <p class="text-blue-100 text-sm leading-relaxed mb-6">
                    Mading Online menyatukan pengumuman prodi, peluang magang &amp; beasiswa, agenda himpunan, serta karya mahasiswa yang termoderasi dan terarsip rapi per semester.
                </p>

                <ul class="space-y-3 text-sm text-blue-50">
                    <li class="flex items-start gap-2.5"><span>✓</span><span>Pengumuman resmi terverifikasi langsung dari Admin Prodi &amp; Dosen</span></li>
                    <li class="flex items-start gap-2.5"><span>✓</span><span>Pencarian cepat &amp; arsip otomatis setiap akhir semester</span></li>
                    <li class="flex items-start gap-2.5"><span>✓</span><span>Moderasi karya mahasiswa &amp; notifikasi pengumuman penting</span></li>
                </ul>
            </div>

            <div class="mt-8 pt-6 border-t border-white/20 text-xs text-blue-200">
                Akun Uji Demo Lokal (kata sandi: <code class="bg-white/20 px-1.5 py-0.5 rounded text-white">password123</code>):
                <div class="mt-1.5 space-y-0.5 font-mono text-[11px] text-white">
                    <div>Admin: admin.prodi@ulm.ac.id</div>
                    <div>Dosen: dosen1@ulm.ac.id</div>
                    <div>Mahasiswa: mhs01@mhs.ulm.ac.id</div>
                </div>
            </div>
        </div>

        <!-- Right Login Form -->
        <div class="p-8 sm:p-10 flex flex-col justify-center">
            <h2 class="text-xl font-bold text-slate-900 mb-1">Masuk ke Mading Online</h2>
            <p class="text-sm text-slate-500 mb-6">Gunakan akun institusi ULM Anda (RB-01).</p>

            <a href="{{ route('sso.redirect') }}"
               class="w-full inline-flex items-center justify-center gap-2 rounded-xl border-2 border-blue-600 bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-100 transition mb-5">
                🔐 Masuk dengan Akun Kampus (SSO ULM)
            </a>

            <div class="relative flex items-center justify-center mb-5">
                <div class="border-t border-slate-200 w-full"></div>
                <span class="bg-white px-3 text-xs text-slate-400 shrink-0">atau login lokal (fallback)</span>
                <div class="border-t border-slate-200 w-full"></div>
            </div>

            <form action="{{ route('login.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">Email Kampus</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        placeholder="nama@mhs.ulm.ac.id atau nama@ulm.ac.id"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    >
                    <p class="text-[11px] text-slate-500 mt-1">Hanya domain <code>@ulm.ac.id</code> dan <code>@mhs.ulm.ac.id</code> yang diizinkan.</p>
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Kata Sandi</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    >
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600">
                        <span>Ingat saya</span>
                    </label>
                    <span class="text-slate-400">Rate limit: 5×/menit</span>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700 transition shadow-xs">
                    Masuk
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
