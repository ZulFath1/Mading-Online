<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'regex:/@(mhs\.)?ulm\.ac\.id$/i'],
        ], [
            'email.regex' => 'Gunakan email berdomain kampus (@ulm.ac.id atau @mhs.ulm.ac.id).',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->where('is_active', true)->first();

        // Selalu kembalikan pesan generik agar tidak membocorkan eksistensi akun (anti user enumeration)
        if ($user) {
            $plainToken = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => Hash::make($plainToken),
                    'created_at' => now(),
                ]
            );

            $resetUrl = route('password.reset', ['token' => $plainToken, 'email' => $email]);

            try {
                Mail::raw(
                    "Halo {$user->name},\n\nAnda meminta pengaturan ulang kata sandi Mading Online TI FT ULM.\nBuka tautan berikut (berlaku 60 menit):\n{$resetUrl}\n\nAbaikan pesan ini jika Anda tidak merasa memintanya.",
                    function ($message) use ($email): void {
                        $message->to($email)->subject('[Mading TI ULM] Tautan Reset Kata Sandi');
                    }
                );
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email reset sandi (fallback log)', ['email' => $email, 'error' => $e->getMessage()]);
            }

            ActivityLog::record('auth.password_reset_requested', $user);
        }

        return back()->with('status', config('mail.default') === 'log'
            ? 'Mode demo. Permintaan diproses secara lokal tanpa pengiriman email.'
            : 'Jika akun aktif dan terdaftar, silakan periksa email kampus Anda.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'regex:/@(mhs\.)?ulm\.ac\.id$/i'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = strtolower(trim($validated['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || ! Hash::check($validated['token'], $record->token)) {
            return back()->withErrors(['email' => 'Tautan reset kata sandi tidak valid atau telah kedaluwarsa.']);
        }

        if (now()->subMinutes(60)->greaterThan($record->created_at)) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return back()->withErrors(['email' => 'Tautan reset kata sandi telah kedaluwarsa. Silakan ajukan ulang.']);
        }

        $user = User::where('email', $email)->where('is_active', true)->first();
        if (! $user) {
            return back()->withErrors(['email' => 'Akun tidak ditemukan atau sedang dinonaktifkan.']);
        }

        $user->update(['password' => Hash::make($validated['password'])]);
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        ActivityLog::record('auth.password_reset_completed', $user);

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan sandi baru Anda.');
    }
}
