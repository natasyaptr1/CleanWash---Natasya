<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Akun yang dinonaktifkan superadmin langsung dikeluarkan, walau sedang login. */
class PastikanAktif
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && !$user->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi superadmin.']);
        }
        return $next($request);
    }
}
