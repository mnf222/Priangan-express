<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Email (admin/manajer) atau kode_user (kurir)
        $tipe = filter_var($request->username, FILTER_VALIDATE_EMAIL) ? 'email' : 'kode_user';

        $kredensial = [
            $tipe => $request->username,
            'password' => $request->password,
            'aktif' => true, // akun nonaktif tidak bisa login
        ];

        if (! Auth::attempt($kredensial)) {
            return back()->withErrors([
                'username' => 'Kredensial tidak cocok atau akun tidak aktif.',
            ])->onlyInput('username');
        }

        $user = Auth::user();

        // Kurir memakai aplikasi Android (REST API), bukan web.
        if ($user->peran === 'kurir') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'username' => 'Akun kurir hanya dapat digunakan melalui aplikasi Android.',
            ])->onlyInput('username');
        }

        $request->session()->regenerate();

        if ($user->wajib_ganti_password) {
            return redirect()->route('password.ganti');
        }

        return redirect()->intended($user->peran === 'manajer' ? '/dashboard/manajer' : '/dashboard/loket');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
