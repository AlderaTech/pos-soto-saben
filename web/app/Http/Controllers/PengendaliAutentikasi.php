<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PengendaliAutentikasi extends Controller
{
    public function tampilMasuk(): View
    {
        return view('autentikasi.masuk');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'status_aktif' => true], $request->boolean('ingat'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
        }

        if (! $request->user()?->adalahAdmin()) {
            Auth::guard('web')->logout();

            return back()->withErrors(['email' => 'Akun tidak memiliki akses admin web.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dasbor'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('masuk');
    }
}
