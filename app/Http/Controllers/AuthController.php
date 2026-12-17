<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin() { return view('login'); }

    public function login(Request $r)
    {
        $cred = $r->validate(['email' => 'required|email', 'password' => 'required']);

        if (Auth::attempt($cred + ['aktif' => true], $r->boolean('ingat'))) {
            $r->session()->regenerate();
            return redirect()->intended('/');
        }

        $user = User::where('email', $cred['email'])->first();
        if ($user && !$user->aktif && Hash::check($cred['password'], $user->password)) {
            return back()->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi superadmin.'])->onlyInput('email');
        }
        return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
