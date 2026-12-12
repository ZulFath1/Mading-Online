@extends('layouts.app')

@section('title', 'Kelola Pengguna & Peran')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Manajemen Pengguna &amp; Peran (FR-02)</h1>
            <p class="text-xs text-slate-500">Atur peran pengguna (Admin Prodi, Dosen, Mahasiswa) dan status aktivasi akun.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-blue-600 hover:underline">← Kembali ke Dashboard</a>
    </div>

    <!-- Tambah Pengguna -->
    <form action="{{ route('admin.users.store') }}" method="POST" class="rounded-2xl bg-white border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Nama</label>
            <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">NIM / NIP</label>
            <input type="text" name="nim_nip" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Email Kampus</label>
            <input type="email" name="email" required placeholder="@ulm.ac.id" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Peran</label>
            <select name="role_id" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                @foreach($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Kata Sandi</label>
            <input type="password" name="password" required minlength="8" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        </div>
        <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">
            ＋ Tambah
        </button>
    </form>

    <!-- Daftar Pengguna -->
    <div class="rounded-2xl bg-white border border-slate-200 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Nama &amp; Email</th>
                    <th class="px-4 py-3">Login Terakhir</th>
                    <th class="px-4 py-3">Peran &amp; Status</th>
                    <th class="px-4 py-3 text-right">Simpan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-800">{{ $u->name }}</div>
                            <div class="text-slate-500">{{ $u->email }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-500">
                            {{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Belum pernah' }}
                        </td>
                        <td class="px-4 py-3" colspan="2">
                            <form action="{{ route('admin.users.update', $u) }}" method="POST" class="flex flex-wrap items-center justify-between gap-2">
                                @csrf
                                @method('PUT')
                                <div class="flex items-center gap-2">
                                    <select name="role_id" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs bg-white">
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}" @selected($u->role_id === $role->id)>{{ $role->label }}</option>
                                        @endforeach
                                    </select>
                                    <select name="is_active" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs bg-white">
                                        <option value="1" @selected($u->is_active)>Aktif</option>
                                        <option value="0" @selected(! $u->is_active)>Nonaktif</option>
                                    </select>
                                </div>
                                <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-600">
                                    Perbarui
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
</div>
@endsection
