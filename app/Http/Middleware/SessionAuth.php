<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Session;

class SessionAuth
{
    public function handle($request, Closure $next)
    {
        if (!Session::has('username')) {
            return redirect()->route('login')
                ->withErrors(['akses' => 'Sesi berakhir. Silakan login kembali.']);
        }
        return $next($request);
    }
}
