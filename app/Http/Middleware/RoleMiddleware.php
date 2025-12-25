<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        // ========== 1) Cek login ==========
        $sessionRole = Session::get('role');                   // 'atasan' | 'petugas' | 'admin_sistem' | ...
        $isLoggedIn  = Auth::check() || !empty($sessionRole);

        if (!$isLoggedIn) {
            // User belum login tapi mencoba akses route yang dijaga RoleMiddleware
            // → kembalikan ke halaman utama (landing) TANPA pesan flash.
            return redirect()->route('landing');
        }

        // ========== 2) Normalisasi allowed roles dari parameter middleware ==========
        $allowed = [];
        foreach ($roles as $r) {
            if ($r === null) continue;
            foreach (preg_split('/[,\|]+/', (string)$r) as $chunk) {
                $chunk = strtolower(trim($chunk));
                if ($chunk !== '') $allowed[] = $chunk;
            }
        }
        $allowed = array_values(array_unique($allowed));

        // Kalau tidak ada parameter role, tebak dari prefix URL
        if (empty($allowed)) {
            $prefix = strtolower((string)$request->segment(1));   // admin / atasan / petugas
            if (in_array($prefix, ['atasan','petugas','admin'])) {
                $allowed = [$prefix === 'admin' ? 'admin_sistem' : $prefix];
            }
        }

        // ========== 3) Ambil role aktual user ==========
        $u = Auth::user();
        $actual = null;

        if ($u) {
            foreach (['role','level','jenis','tipe'] as $prop) {
                if (isset($u->{$prop}) && $u->{$prop} !== '') {
                    $actual = strtolower((string)$u->{$prop});
                    break;
                }
            }
        }

        if (!$actual) {
            $actual = strtolower((string)($sessionRole ?? ''));
        }

        // ========== 4) Validasi role ==========
        if (!empty($allowed) && $actual !== '' && !in_array($actual, $allowed, true)) {
            // Role tidak sesuai, kembalikan ke landing TANPA pesan flash.
            return redirect()->route('landing');
        }

        // Opsional: teruskan role ke request
        $request->attributes->set('role', $actual);

        return $next($request);
    }
}
