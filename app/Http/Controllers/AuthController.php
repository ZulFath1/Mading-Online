<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $email = strtolower(trim($request->validated('email')));
        $password = $request->validated('password');

        $user = User::where('email', $email)->first();

        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            ActivityLog::record('auth.login_failed', $user, null, ['email' => $email]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email kampus atau kata sandi tidak sesuai.']);
        }

        if (! $user->is_active) {
            ActivityLog::record('auth.login_blocked_inactive', $user);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Admin Prodi TI.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->update(['last_login_at' => now()]);
        ActivityLog::record('auth.login_success', $user);

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            ActivityLog::record('auth.logout', $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil keluar dari Mading Online.');
    }
}
