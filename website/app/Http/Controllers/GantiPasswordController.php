<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class GantiPasswordController extends Controller
{
    public function form()
    {
        return view('auth.ganti-password');
    }

    public function update(Request $request)
    {
        $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:password_lama', Password::min(8)],
        ], [
            'password_lama.current_password' => 'Password lama tidak sesuai.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $request->user()->update([
            'password' => $request->password,
            'wajib_ganti_password' => false,
        ]);

        return $this->arahkan($request->user()->peran)->with('success', 'Password berhasil diganti.');
    }

    private function arahkan(string $peran)
    {
        return redirect($peran === 'manajer' ? '/dashboard/manajer' : '/dashboard/loket');
    }
}
