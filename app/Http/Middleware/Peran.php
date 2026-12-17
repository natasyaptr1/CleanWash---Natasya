<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Pemakaian: ->middleware('peran:FO,PRODUKSI'). SUPERADMIN selalu boleh. */
class Peran
{
    public function handle(Request $request, Closure $next, string ...$peran)
    {
        abort_unless($request->user()?->adalah(...$peran), 403, 'Anda tidak punya akses ke halaman ini.');
        return $next($request);
    }
}
