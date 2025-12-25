<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Kreait\Firebase\Contract\Database;
use Carbon\Carbon;

class ProfilePasswordController extends Controller
{
    public function __construct(private Database $db) {}

    /* ---------------- Helpers ---------------- */

    protected function now(): string
    {
        return Carbon::now('Asia/Makassar')->toDateTimeString();
    }

    protected function username(): ?string
    {
        $candidates = [
            Session::get('username'),
            Session::get('user.username'),
            Session::get('auth.username'),
        ];
        foreach ($candidates as $v) {
            if (is_string($v) && trim($v) !== '') return trim($v);
        }
        return null;
    }
    protected function candidatePaths(string $username): array
    {
        return [
            "users/{$username}",           
            "users/petugas/{$username}",   
            "petugas/{$username}",         
            "akun_petugas/{$username}",    
        ];
    }
    protected function findFirst(string $username): ?array
    {
        foreach ($this->candidatePaths($username) as $path) {
            try {
                $val = $this->db->getReference($path)->getValue();
                if (is_array($val)) {
                    return ['path' => $path, 'row' => $val];
                }
            } catch (\Throwable $e) {}
        }
        return null;
    }
    protected function looksLikeHash(string $s): bool
    {
        return str_starts_with($s, '$2y$')   // bcrypt
            || str_starts_with($s, '$2a$')
            || str_starts_with($s, '$argon2')
            || preg_match('/^\$pbkdf2\$/', $s) === 1;
    }
    protected function verifyCurrent(string $input, array $row): bool
    {
        $pwd   = isset($row['password'])      ? (string)$row['password']      : '';
        $pwh   = isset($row['password_hash']) ? (string)$row['password_hash'] : '';
        $flagH = !empty($row['password_hashed']);
        if ($pwh !== '') {
            return Hash::check($input, $pwh) || password_verify($input, $pwh);
        }
        if ($flagH || ($pwd !== '' && $this->looksLikeHash($pwd))) {
            return Hash::check($input, $pwd) || password_verify($input, $pwd);
        }
        if ($pwd !== '') {
            return hash_equals($pwd, $input);
        }
        return false;
    }

    /* ---------------- Actions ---------------- */

    public function edit()
    {
        $username = $this->username();
        abort_unless($username, 403, 'Tidak bisa menentukan akun saat ini.');
        return view('petugas.profile.password', compact('username'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'current_password'           => 'required|string',
            'new_password'               => 'required|string|min:8|confirmed',
        ], [], [
            'current_password'           => 'Password saat ini',
            'new_password'               => 'Password baru',
            'new_password_confirmation'  => 'Konfirmasi password baru',
        ]);

        $username = $this->username();
        abort_unless($username, 403, 'Tidak bisa menentukan akun saat ini.');

        $found = $this->findFirst($username);
        if (!$found) {
            return back()->with('error', 'Akun tidak ditemukan di database.')->withInput();
        }
        if (!$this->verifyCurrent((string)$request->current_password, $found['row'])) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak cocok.'])->withInput();
        }
        $newHash = Hash::make((string)$request->new_password);
        $primaryPath = "users/{$username}";
        $pathsToUpdate = [$primaryPath];
        foreach ($this->candidatePaths($username) as $path) {
            if ($path === $primaryPath) continue;
            try {
                $snap = $this->db->getReference($path)->getSnapshot();
                if ($snap->exists()) {
                    $pathsToUpdate[] = $path;
                }
            } catch (\Throwable $e) {}
        }

        $updates = [];
        foreach ($pathsToUpdate as $path) {
            $updates["{$path}/password"]        = $newHash;
            $updates["{$path}/password_hash"]   = $newHash;
            $updates["{$path}/password_hashed"] = true;
            $updates["{$path}/updated_at"]      = $this->now();
        }

        try {
            $this->db->getReference('/')->update($updates);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyimpan password: '.$e->getMessage())->withInput();
        }

        return redirect()->route('petugas.profile.password.edit')
            ->with('success', 'Password berhasil diperbarui.');
    }
}
