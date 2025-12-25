<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Carbon\Carbon;

class PetugasController extends Controller
{
    /** @var \Kreait\Firebase\Database */
    protected $db;

    public function __construct()
    {

        $factory = new Factory();

        $envPath = env('FIREBASE_CREDENTIALS');
        $envJson = env('FIREBASE_CREDENTIALS_JSON');

        if (!empty($envJson)) {
            $decoded = json_decode($envJson, true);
            if (is_array($decoded)) {
                $factory = $factory->withServiceAccount($decoded);
            }
        } elseif (!empty($envPath)) {
            $isAbs = function (string $p) {
                return str_starts_with($p, '/') || preg_match('/^[A-Za-z]:[\/\\\\]/', $p);
            };
            $credPath = $isAbs($envPath) ? $envPath : base_path($envPath);
            $factory  = $factory->withServiceAccount($credPath);
        } else {

            $cred = env('FIREBASE_CREDENTIALS');
            if ($cred) {
                $isAbs = function (string $p) {
                    return str_starts_with($p, '/') || preg_match('/^[A-Za-z]:[\/\\\\]/', $p);
                };
                $factory = $factory->withServiceAccount($isAbs($cred) ? $cred : base_path($cred));
            }
        }

        if ($url = env('FIREBASE_DATABASE_URL')) {
            $factory = $factory->withDatabaseUri($url);
        }

        $this->db = $factory->createDatabase();
    }

    /* ====================== Helpers ====================== */
    protected function candidateLegacyNodes(): array
    {
        return ['users/petugas', 'petugas', 'akun_petugas', 'petugas_akun'];
    }

    protected function now(): string
    {
        return Carbon::now('Asia/Makassar')->toDateTimeString();
    }

    protected function boolify($v): bool
    {
        if (is_bool($v)) return $v;
        $s = strtolower(trim((string)$v));
        return in_array($s, ['1','true','ya','aktif','active','on','enabled','berjalan'], true);
    }

    protected function primaryUserPath(string $username): string
    {
        return 'users/'.$username;
    }

    protected function getPrimaryUser(string $username): ?array
    {
        try {
            $val = $this->db->getReference($this->primaryUserPath($username))->getValue();
            return is_array($val) ? $val : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function getLegacyUser(string $username): ?array
    {
        foreach ($this->candidateLegacyNodes() as $node) {
            try {
                $path = rtrim($node, '/').'/'.$username;
                $val  = $this->db->getReference($path)->getValue();
                if (is_array($val)) {
                    $val['__path'] = $path;
                    return $val;
                }
            } catch (\Throwable $e) {}
        }
        return null;
    }

    protected function fetchAllPetugas(): array
    {
        $rows = [];
        $seen = [];

        try {
            $users = $this->db->getReference('users')->getValue() ?? [];
            if (is_array($users)) {
                foreach ($users as $key => $v) {
                    if (!is_array($v)) continue;

                    $role = strtolower((string)($v['role'] ?? ''));
                    if ($role !== 'petugas') continue;

                    $username = trim((string)($v['username'] ?? $key)) ?: (string)$key;

                    $rows[$username] = [
                        'id'        => (string)($v['_uid'] ?? $v['uid'] ?? $username),
                        'username'  => $username,
                        'role'      => $v['role'] ?? 'petugas',
                        'is_active' => array_key_exists('aktif', $v) ? $this->boolify($v['aktif'])
                                      : (array_key_exists('is_active', $v) ? $this->boolify($v['is_active']) : true),
                        'password'  => $v['password'] ?? null,
                        'source'    => 'primary',
                    ];
                    $seen[$username] = true;
                }
            }
        } catch (\Throwable $e) {}
        foreach ($this->candidateLegacyNodes() as $node) {
            try {
                $raw = $this->db->getReference($node)->getValue() ?? [];
                if (!is_array($raw)) continue;

                foreach ($raw as $key => $v) {
                    if (!is_array($v)) $v = [];

                    $username = trim((string)($v['username'] ?? $key)) ?: (string)$key;
                    if (isset($seen[$username])) continue;

                    $rows[$username] = [
                        'id'        => (string)($v['_uid'] ?? $v['uid'] ?? $username),
                        'username'  => $username,
                        'role'      => $v['role'] ?? ($v['jabatan'] ?? 'petugas'),
                        'is_active' => array_key_exists('aktif', $v) ? $this->boolify($v['aktif'])
                                      : (array_key_exists('is_active', $v) ? $this->boolify($v['is_active']) : true),
                        'password'  => $v['password'] ?? null,
                        'source'    => 'legacy',
                    ];
                    $seen[$username] = true;
                }
            } catch (\Throwable $e) {}
        }

        uasort($rows, fn($a,$b) => strcasecmp($a['username'], $b['username']));
        return array_values($rows);
    }

    protected function findByUsername(string $username): ?array
    {
        $primary = $this->getPrimaryUser($username);
        $legacy  = $this->getLegacyUser($username);

        if (!$primary && !$legacy) {
            return null;
        }

        $legacyPath = null;
        if ($legacy && isset($legacy['__path'])) {
            $legacyPath = $legacy['__path'];
            unset($legacy['__path']);
        }

        $rowForActive = $primary ?? $legacy ?? [];
        $isActive     = $this->boolify(
            $rowForActive['is_active'] ?? $rowForActive['aktif'] ?? true
        );

        return [
            'username'     => $username,
            'primary_path' => $this->primaryUserPath($username),
            'legacy_path'  => $legacyPath,   // bisa null kalau memang tidak ada node lama
            'primary_row'  => $primary,
            'legacy_row'   => $legacy,
            'is_active'    => $isActive,
        ];
    }

    /* ====================== Actions ====================== */

    public function index(Request $request)
    {
        if (Session::get('role') !== 'atasan') {
            return redirect('/login')->with('error', 'Akses ditolak!');
        }

        $items = $this->fetchAllPetugas();

        return view('atasan.petugas.index', [
            'rows'     => $items,
            'items'    => $items,
            'rootNode' => 'users',
        ]);
    }

    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'username'              => ['required','regex:/^[A-Za-z0-9._-]{3,30}$/'],
            'password'              => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required|string|min:6',
            'nama'                  => 'nullable|string|min:2',
            'jabatan'               => 'nullable|string|min:2',
        ],[
            'username.regex' => 'Hanya huruf/angka/titik/underscore/dash (3–30).',
        ]);

        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $username = trim($request->username);
        $name     = trim((string)($request->nama ?? ''));
        $jabatan  = trim((string)($request->jabatan ?? '')) ?: 'petugas';

        if ($this->getPrimaryUser($username)) {
            return back()->with('error','Username sudah dipakai.');
        }

        try {
            $hash = Hash::make((string)$request->password);
        } catch (\Throwable $e) {
            $hash = password_hash((string)$request->password, PASSWORD_BCRYPT);
        }

        $payload = [
            'username'        => $username,
            'nama'            => $name !== '' ? $name : $username,
            'role'            => 'petugas',
            'jabatan'         => $jabatan,
            'is_active'       => true,
            'aktif'           => true,
            'password'        => $hash,
            'password_hash'   => $hash,
            'password_hashed' => true,
            'created_at'      => $this->now(),
            'updated_at'      => $this->now(),
            '__marker'        => 'hash-ok',
        ];

        $this->db->getReference($this->primaryUserPath($username))->set($payload);

        Log::info('PetugasController@store OK', ['u' => $username, 'marker' => 'hash-ok']);

        return back()->with('success', 'Akun petugas berhasil ditambahkan.');
    }

    public function reset(Request $request, string $username)
    {
        $row = $this->findByUsername($username);
        if (!$row) return back()->with('error', 'Akun tidak ditemukan.');
        $newPass = (string)($request->input('new_password') ?? '123456');

        try {
            $hash = Hash::make($newPass);
        } catch (\Throwable $e) {
            $hash = password_hash($newPass, PASSWORD_BCRYPT);
        }

        $paths = [$row['primary_path']];
        if (!empty($row['legacy_path'])) {
            $paths[] = $row['legacy_path'];
        }

        $updates = [];
        foreach ($paths as $path) {
            $updates["{$path}/password"]        = $hash;
            $updates["{$path}/password_hash"]   = $hash;
            $updates["{$path}/password_hashed"] = true;
            $updates["{$path}/updated_at"]      = $this->now();
        }

        $this->db->getReference('/')->update($updates);

        Log::info('PetugasController@reset OK', ['u' => $username]);
        return back()->with(
            'success',
            'Password berhasil direset. Password default untuk akun '.$username.' adalah: '.$newPass
        );
    }

    public function toggle(Request $request, string $username)
    {
        $row = $this->findByUsername($username);
        if (!$row) return back()->with('error','Akun tidak ditemukan.');

        $new = !$row['is_active'];

        $paths = [$row['primary_path']];
        if (!empty($row['legacy_path'])) {
            $paths[] = $row['legacy_path'];
        }

        $updates = [];
        foreach ($paths as $path) {
            $updates["{$path}/is_active"]  = $new;
            $updates["{$path}/aktif"]      = $new;
            $updates["{$path}/updated_at"] = $this->now();
        }

        $this->db->getReference('/')->update($updates);

        return back()->with('success', $new ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function destroy(string $username)
    {
        $row = $this->findByUsername($username);
        if (!$row) return back()->with('error', 'Akun tidak ditemukan.');
        try {
            $current = $this->getPrimaryUser($username) ?? $this->getLegacyUser($username) ?? [];
            if (is_array($current)) {
                $current['deleted_at'] = $this->now();
                $this->db->getReference('users_deleted/'.$username)->set($current);
            }
        } catch (\Throwable $e) {}
        $this->db->getReference($row['primary_path'])->remove();
        if (!empty($row['legacy_path'])) {
            $this->db->getReference($row['legacy_path'])->remove();
        }

        return back()->with('success', 'Akun telah dihapus.');
    }
}
