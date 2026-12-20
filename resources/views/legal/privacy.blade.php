@extends('layouts.app')

@section('title', 'Kebijakan Privasi')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ auth()->check() ? route('home') : route('login') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-900">
            ← Kembali
        </a>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-3">Kebijakan Privasi</h1>
        <p class="text-xs text-slate-400 mt-1">Aplikasi Mading Online — Program Studi Teknologi Informasi FT ULM</p>
    </div>

    <div class="rounded-3xl bg-white border border-slate-200/80 p-6 sm:p-8 space-y-5 text-sm text-slate-600 leading-relaxed">
        <section>
            <h2 class="text-sm font-bold text-slate-900 mb-1.5">1. Prinsip Minimalisasi Data (UU No. 27/2022)</h2>
            <p>Sistem menyimpan nama tampilan, email institusi, peran, serta NIM atau NIP untuk pengelolaan akun. NIM dan NIP disimpan sebagai teks di basis data dan disembunyikan saat data akun diubah ke JSON. Gunakan identitas fiktif selama demo.</p>
        </section>

        <section>
            <h2 class="text-sm font-bold text-slate-900 mb-1.5">2. Kerahasiaan NIM/NIP &amp; Lampiran Privat</h2>
            <p>NIM/NIP pengguna tidak pernah ditampilkan pada beranda publik, hasil pencarian, maupun serialisasi API. Lampiran postingan yang masih berstatus draf atau menunggu moderasi hanya dapat diakses melalui tautan bertanda tangan (<em>signed URL</em>) berbatas waktu.</p>
        </section>

        <section>
            <h2 class="text-sm font-bold text-slate-900 mb-1.5">3. Pencatatan Aktivitas &amp; Hak Pengguna</h2>
            <p>Catatan aktivitas dapat memuat alamat IP dan informasi peramban. Waktu masuk dan waktu baca pertama digunakan secara agregat pada Dashboard Analitik Program Studi untuk mengevaluasi efektivitas penyebaran informasi. Pengguna dapat mengelola preferensi ringkasan email harian melalui halaman Profil Saya.</p>
        </section>
    </div>
</div>
@endsection
