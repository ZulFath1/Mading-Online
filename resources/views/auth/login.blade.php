@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="min-h-[82vh] flex items-center justify-center py-6">
    <div class="w-full max-w-4xl grid grid-cols-1 lg:grid-cols-12 bg-white rounded-3xl shadow-xl shadow-slate-900/5 border border-slate-200/80 overflow-hidden">
        <!-- Left Editorial Panel -->
        <div class="lg:col-span-5 bg-slate-950 text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -top-24 -right-24 w-64 h-64 rounded-full bg-blue-600/25 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-64 h-64 rounded-full bg-indigo-500/20 blur-3xl pointer-events-none"></div>

            <div class="relative z-10">
                <div class="flex items-center gap-2.5 mb-10">
                    <div class="w-9 h-9 rounded-xl bg-blue-600 text-white font-bold text-xs flex items-center justify-center">
                        MI
                    </div>
                    <div class="leading-tight">
                        <div class="font-bold text-sm tracking-tight">Mading Online</div>
                        <div class="text-[11px] text-slate-300">TI FT ULM</div>
                    </div>
                </div>

                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight leading-snug mb-3">
                    Satu kanal resmi informasi kampus.
                </h1>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Pengumuman, magang, arsip semester, dan karya mahasiswa dalam satu tempat.
                </p>
            </div>

            <div class="relative z-10 mt-10 flex flex-wrap gap-2 text-[11px] font-medium text-slate-300">
                <span class="rounded-full bg-white/10 px-3 py-1">Terverifikasi</span>
                <span class="rounded-full bg-white/10 px-3 py-1">Arsip Otomatis</span>
                <span class="rounded-full bg-white/10 px-3 py-1">Termoderasi</span>
            </div>
        </div>

        <!-- Right Interactive Login Form -->
        <div class="lg:col-span-7 p-8 sm:p-10 flex flex-col justify-center"
             x-data="{
                 email: @js(old('email', '')),
                 password: '',
                 showPassword: false,
                 activePreset: '',
                 fill(role, mail) {
                     this.activePreset = role;
                     this.email = mail;
                     this.password = '';
                     this.showPassword = false;
                     this.$nextTick(() => this.$refs.secret.focus());
                 }
             }">
            <div class="mb-6">
                <h2 class="text-xl font-bold tracking-tight text-slate-900">Masuk</h2>
                <p class="text-xs text-slate-500 mt-1">Gunakan email <code>@ulm.ac.id</code> atau <code>@mhs.ulm.ac.id</code></p>
            </div>

            @if (app()->isLocal())
            <div class="mb-5">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-2">Pilih email demo lokal</div>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" @click="fill('admin', 'admin.prodi@ulm.ac.id')"
                            :class="activePreset === 'admin' ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition">
                        Admin Prodi
                    </button>
                    <button type="button" @click="fill('dosen', 'dosen1@ulm.ac.id')"
                            :class="activePreset === 'dosen' ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition">
                        Dosen
                    </button>
                    <button type="button" @click="fill('mhs', 'mhs01@mhs.ulm.ac.id')"
                            :class="activePreset === 'mhs' ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition">
                        Mahasiswa
                    </button>
                </div>
            </div>

            @endif

            <form action="{{ route('login.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Kampus</label>
                    <input
                        id="email" autocomplete="username" @input="activePreset = ''"
                        type="email"
                        name="email"
                        x-model="email"
                        required
                        autofocus
                        placeholder="nama@mhs.ulm.ac.id"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-600 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 transition"
                    >
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <input
                            id="password" type="password" autocomplete="current-password" x-ref="secret"
                            :type="showPassword ? 'text' : 'password'"
                            name="password"
                            x-model="password"
                            required
                            placeholder="••••••••"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 pl-3.5 pr-10 py-2.5 text-sm text-slate-900 placeholder:text-slate-600 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 transition"
                        >
                        <button type="button" @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-600 hover:text-slate-700"
                                aria-label="Tampilkan sandi" :aria-label="showPassword ? 'Sembunyikan sandi' : 'Tampilkan sandi'">
                            <svg x-show="!showPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                            </svg>
                            <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Tetap masuk</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-slate-500 hover:text-blue-600 transition">
                        Lupa sandi?
                    </a>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-600 active:scale-[0.99] transition shadow-sm">
                    Masuk ke Mading
                </button>

                <div class="flex items-center justify-between pt-2 text-[11px] text-slate-600">
                    <span>SSO kampus belum aktif</span>
                    <a href="{{ route('privacy') }}" class="hover:text-slate-700 underline underline-offset-2">
                        Kebijakan Privasi
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
