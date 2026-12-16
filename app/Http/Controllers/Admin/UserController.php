<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', [
            'users' => User::with('role')->orderBy('role_id')->orderBy('name')->paginate(20),
            'roles' => Role::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nim_nip' => ['required', 'string', 'max:20', 'unique:users,nim_nip'],
            'email' => ['required', 'email', 'unique:users,email', 'regex:/@(mhs\.)?ulm\.ac\.id$/i'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'nim_nip' => $validated['nim_nip'],
            'email' => strtolower($validated['email']),
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        ActivityLog::record('admin.user_created', $request->user(), $user, ['role_id' => $user->role_id]);

        return back()->with('status', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->id === $request->user()->id && ! $validated['is_active']) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $old = ['role_id' => $user->role_id, 'is_active' => $user->is_active];
        $user->update($validated);

        ActivityLog::record('admin.user_updated', $request->user(), $user, [
            'before' => $old,
            'after' => $validated,
        ]);

        return back()->with('status', "Hak akses {$user->name} berhasil diperbarui.");
    }
}
