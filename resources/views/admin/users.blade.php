@extends('layouts.app')

@section('title', 'Pengguna & Peran')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Pengguna &amp; Peran</h1>
            <p class="text-xs text-slate-400 mt-0.5">Kelola akun sivitas dan status aktivasi.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900 transition">← Dashboard</a>
    </div>

    <form action="{{ route('admin.users.store') }}" method="POST"
          class="rounded-2xl bg-white border border-slate-200/80 p-5 grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Nama</label>
            <input type="text" name="name" required class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs focus:border-blue-500 focus:bg-white focus:outline-none">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">NIM / NIP</label>
            <input type="text" name="nim_nip" required class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs focus:border-blue-500 focus:bg-white focus:outline-none">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Email Kampus</label>
            <input type="email" name="email" required placeholder="@ulm.ac.id" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs focus:border-blue-500 focus:bg-white focus:outline-none">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Peran</label>
            <select name="role_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs focus:border-blue-500 focus:bg-white focus:outline-none">
                @foreach($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Kata Sandi</label>
            <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs focus:border-blue-500 focus:bg-white focus:outline-none">
        </div>
        <button type="submit" class="cursor-pointer rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-600 transition">
            + Tambah
        </button>
    </form>

    <div class="rounded-2xl bg-white border border-slate-200/80 overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] text-slate-400 uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3.5">Pengguna</th>
                    <th class="px-5 py-3.5">Login Terakhir</th>
                    <th class="px-5 py-3.5">Peran &amp; Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                            <div class="text-slate-400">{{ $u->email }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-slate-500">
                            {{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Belum pernah' }}
                        </td>
                        <td class="px-5 py-3.5" colspan="2">
                            <form action="{{ route('admin.users.update', $u) }}" method="POST" class="flex flex-wrap items-center justify-between gap-2">
                                @csrf
                                @method('PUT')
                                <div class="flex items-center gap-2">
                                    <select name="role_id" class="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}" @selected($u->role_id === $role->id)>{{ $role->label }}</option>
                                        @endforeach
                                    </select>
                                    <select name="is_active" class="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                        <option value="1" @selected($u->is_active)>Aktif</option>
                                        <option value="0" @selected(! $u->is_active)>Nonaktif</option>
                                    </select>
                                </div>
                                <button type="submit" class="cursor-pointer rounded-xl bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-600 transition">
                                    Simpan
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
