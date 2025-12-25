<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Kreait\Firebase\Factory;

class AdminController extends Controller
{
    protected function db()
    {
        return (new Factory)
            ->withServiceAccount(base_path(env('FIREBASE_CREDENTIALS')))
            ->withDatabaseUri(env('FIREBASE_DATABASE_URL'))
            ->createDatabase();
    }

    public function index()
    {
        $db  = $this->db();
        $all = $db->getReference('users')->getValue() ?? [];

        $atasan = [];
        foreach ($all as $key => $user) {
            if (($user['role'] ?? null) === 'atasan') {
                $atasan[$key] = $user;
            }
        }

        return view('dashboard.data-admin', compact('atasan'));
    }

    public function create()
    {
        return view('dashboard.data-admin-create');
    }
    protected function makeSystemUsername(string $input): string
    {
        $s = Str::of($input)
            ->trim()
            ->lower()
            ->replaceMatches('/\s+/', '_')           // spasi berturut -> _
            ->replaceMatches('/[^a-z0-9_-]/', '')    // buang karakter selain a-z 0-9 _ -
            ->toString();
        if ($s === '') {
            $s = 'user';
        }
        if (strlen($s) > 50) {
            $s = substr($s, 0, 50);
        }

        return $s;
    }
    public function store(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9 _-]+$/'],
            'jabatan'  => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:4', 'confirmed'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, spasi, tanda minus (-), dan underscore (_).',
        ]);

        $db = $this->db();

        $namaLengkap = trim((string) $request->username);
        $baseUsername = $this->makeSystemUsername($namaLengkap);
        $username = $baseUsername;
        $i = 2;
        while ($db->getReference('users/' . $username)->getValue()) {
            $suffix = '_' . $i;
            $maxBaseLen = 50 - strlen($suffix);
            $username = substr($baseUsername, 0, max(1, $maxBaseLen)) . $suffix;
            $i++;
        }

        $plain = (string) $request->password;
        $hash  = password_hash($plain, PASSWORD_BCRYPT);

        $db->getReference('users/' . $username)->set([
            'username'      => $username,          
            'nama_lengkap'  => $namaLengkap,      
            'role'          => 'atasan',
            'jabatan'       => (string) $request->jabatan,
            'password'      => $plain,            
            'password_hash' => $hash,
        ]);

        return redirect()->route('admin.data-admin.index')
            ->with('success', "✅ Akun atasan '{$namaLengkap}' ditambahkan (username: {$username}).");
    }

    public function reset($username)
    {
        $db   = $this->db();
        $path = 'users/' . $username;

        $user = $db->getReference($path)->getValue();
        if (!$user) return back()->with('error', 'User tidak ditemukan.');
        if (($user['role'] ?? null) !== 'atasan') return back()->with('error', 'Hanya akun ATASAN yang dapat direset.');

        $plain = '12345';

        $db->getReference($path)->update([
            'password'      => $plain,
            'password_hash' => password_hash($plain, PASSWORD_BCRYPT),
        ]);

        $label = $user['nama_lengkap'] ?? $username;

        return back()->with('success', "🔑 Password '{$label}' direset ke '{$plain}'.");
    }

    public function destroy($username)
    {
        $db   = $this->db();
        $path = 'users/' . $username;

        $user = $db->getReference($path)->getValue();
        if (!$user) return back()->with('error', 'User tidak ditemukan.');
        if (($user['role'] ?? null) !== 'atasan') return back()->with('error', 'Hanya akun ATASAN yang boleh dihapus.');

        $label = $user['nama_lengkap'] ?? $username;

        $db->getReference($path)->remove();

        return back()->with('success', "🗑️ Akun '{$label}' berhasil dihapus.");
    }
}
