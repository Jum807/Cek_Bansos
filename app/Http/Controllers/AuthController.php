<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Kreait\Firebase\Factory;

class AuthController extends Controller
{
    /** @var \Kreait\Firebase\Database */
    protected $db;

    public function __construct()
    {
        // Inisialisasi Firebase (dukungan ENV path & JSON)
        $factory = new Factory();

        $envPath = env('FIREBASE_CREDENTIALS');
        $envJson = env('FIREBASE_CREDENTIALS_JSON');

        if (!empty($envJson)) {
            $decoded = json_decode($envJson, true);
            if (is_array($decoded)) {
                $factory = $factory->withServiceAccount($decoded);
            }
        } elseif (!empty($envPath)) {
            $isAbs = fn(string $p) => str_starts_with($p, '/') || preg_match('/^[A-Za-z]:[\/\\\\]/', $p);
            $cred  = $isAbs($envPath) ? $envPath : base_path($envPath);
            $factory = $factory->withServiceAccount($cred);
        } else {
            // fallback lama
            $factory = $factory->withServiceAccount(base_path(env('FIREBASE_CREDENTIALS')));
        }

        if ($url = env('FIREBASE_DATABASE_URL')) {
            $factory = $factory->withDatabaseUri($url);
        }

        $this->db = $factory->createDatabase();
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $username = trim((string) $request->input('username'));
        $password = (string) $request->input('password');
        $roleNodeMap = [
            'admin_sistem' => ['users/admin', 'admin_sistem', 'admin', 'admins'],
            'atasan'       => ['users/atasan', 'atasan'],
            'petugas'      => ['users/petugas', 'petugas', 'akun_petugas'],
            'auto'         => ['users'], // hanya cek key langsung users/{username}
        ];

        $found = null; 
        foreach ($roleNodeMap as $defaultRole => $nodes) {
            $res = $this->findUserInNodes($nodes, $username, $defaultRole);
            if ($res !== null) {
                $found = $res;
                break;
            }
        }

        if ($found === null) {
            return back()->with('error', 'Username tidak ditemukan.');
        }

        $user = $found['record'];
        $role = strtolower((string)($user['role'] ?? $found['role'] ?? 'petugas'));
        $uid  = $found['uid']  ?: ($user['_uid'] ?? $user['uid'] ?? $username);

        
        if (!$this->isActive($user)) {
            return back()->with('error', 'Akun nonaktif.');
        }

        // ==== Verifikasi password (hash & plaintext) ====
        $ok = $this->verifyPassword($password, $user);
        if (!$ok) {
            return back()->with('error', 'Username atau password salah.');
        }
        if ($this->needsUpgradeToHash($user)) {
            try {
                $newHash = Hash::make($password);
                $now     = now('Asia/Makassar')->toDateTimeString();

                $updates = [
                    "users/{$username}/password_hash"   => $newHash,
                    "users/{$username}/password_hashed" => true,
                    "users/{$username}/updated_at"      => $now,
                    $found['path'].'/password_hash'     => $newHash,
                    $found['path'].'/password_hashed'   => true,
                    $found['path'].'/updated_at'        => $now,
                ];

                $this->db->getReference('/')->update($updates);
            } catch (\Throwable $e) {
            }
        }
        Session::put([
            'username' => $username,
            'role'     => $role,
            'nama'     => $user['nama'] ?? $user['name'] ?? $user['display_name'] ?? $user['username'] ?? $username,
            'uid'      => $uid,
            'user'     => $user, 
        ]);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');
        $redirectUrl = match ($role) {
            'admin_sistem' => route('admin.dashboard'),
            'atasan'       => route('atasan.dashboard'),
            'petugas'      => route('petugas.dashboard'),
            default        => route('petugas.dashboard'),
        };

        return redirect($redirectUrl);
    }
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        Session::forget(['username', 'role', 'nama', 'uid', 'user']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($request->isMethod('GET')) {
            return redirect()->route('landing');
        }
        return redirect()->route('login')->with('success', 'Anda sudah logout.');
    }

    /* ======================== Helpers ======================== */

    protected function findUserInNodes(array $nodes, string $username, string $defaultRoleIfMatched): ?array
    {
        foreach ($nodes as $node) {
            try {
                $directPath = rtrim($node, '/').'/'.$username;
                $val = $this->db->getReference($directPath)->getValue();
                if (is_array($val)) {
                    $role = $val['role'] ?? ($defaultRoleIfMatched !== 'auto' ? $defaultRoleIfMatched : null);
                    return [
                        'record' => $val,
                        'role'   => $role,
                        'uid'    => $val['_uid'] ?? $val['uid'] ?? $username,
                        'path'   => $directPath,
                    ];
                }
                if ($node !== 'users') {
                    $all = $this->db->getReference($node)->getValue();
                    if (is_array($all)) {
                        foreach ($all as $k => $item) {
                            if (!is_array($item)) continue;
                            if (
                                !array_key_exists('username', $item) &&
                                !array_key_exists('password', $item) &&
                                !array_key_exists('role', $item)
                            ) {
                                continue;
                            }
                            $u = (string)($item['username'] ?? $item['user'] ?? $item['name'] ?? $k);
                            if (strcasecmp($u, $username) === 0) {
                                if (!isset($item['_uid'])) {
                                    $item['_uid'] = is_string($k) ? $k : (string)$k;
                                }
                                $role = $item['role'] ?? ($defaultRoleIfMatched !== 'auto' ? $defaultRoleIfMatched : null);
                                return [
                                    'record' => $item,
                                    'role'   => $role,
                                    'uid'    => $item['_uid'],
                                    'path'   => rtrim($node, '/').'/'.$k,
                                ];
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }
        return null;
    }
    protected function isActive(array $user): bool
    {
        if (array_key_exists('is_active', $user)) {
            return (bool)$user['is_active'];
        }
        if (array_key_exists('aktif', $user)) {
            $v = strtolower((string)$user['aktif']);
            return in_array($v, ['1','true','ya','aktif','active','on'], true);
        }
        if (array_key_exists('status', $user)) {
            $v = strtolower((string)$user['status']);
            return !in_array($v, ['nonaktif','inactive','0','false','off'], true);
        }
        return true; 
    }
    protected function verifyPassword(string $input, array $user): bool
    {
        $pwd = isset($user['password']) ? (string) $user['password'] : '';
        $pwh = isset($user['password_hash']) ? (string) $user['password_hash'] : '';
        if ($pwd !== '' && !$this->looksLikeHashed($pwd)) {
            return hash_equals($pwd, $input);
        }
        if ($pwh !== '') {
            return Hash::check($input, $pwh) || $this->nativeVerify($input, $pwh);
        }
        if ($pwd !== '') {
            return Hash::check($input, $pwd) || $this->nativeVerify($input, $pwd);
        }
        return false;
    }
    protected function needsUpgradeToHash(array $user): bool
    {
        $pwd = isset($user['password']) ? (string) $user['password'] : '';
        if ($pwd === '') {
            return false;
        }
        if ($this->looksLikeHashed($pwd)) {
            return false;
        }
        return true;
    }
    protected function looksLikeHashed(string $s): bool
    {
        return str_starts_with($s, '$2y$')      
            || str_starts_with($s, '$2a$')
            || str_starts_with($s, '$argon2')
            || preg_match('/^\$pbkdf2\$/', $s) === 1;
    }
    protected function nativeVerify(string $plain, string $hash): bool
    {
        try {
            return password_verify($plain, $hash);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
