<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class SsoController extends Controller
{
    /**
     * Adapter SSO Kampus (CR-02 / Gap G-01):
     * Pada lingkungan demo lokal, SSO dialihkan secara aman ke fallback login lokal domain kampus.
     */
    public function redirect(): RedirectResponse
    {
        return redirect()->route('login')->with(
            'info',
            'Layanan SSO Kampus sedang dalam mode Fallback Lokal (CR-02). Silakan masuk menggunakan email @ulm.ac.id / @mhs.ulm.ac.id dan kata sandi.'
        );
    }

    public function callback(): RedirectResponse
    {
        return redirect()->route('login');
    }
}
