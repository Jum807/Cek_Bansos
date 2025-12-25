<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Kreait\Firebase\Contract\Database;
use Carbon\Carbon;

class ProfilePasswordController extends Controller
{
    public function __construct(private Database $db) {}

    
    protected function currentUsername(): ?string
    {
        $u = Auth::user();
        $candidates = [];

        if ($u) {
            $candidates[] = $u->username ?? null;
            $candidates[] = $u->user_name ?? null;
            $candidates[] = $u->name ?? null;
            $candidates[] = $u->nama ?? null;
        }

   
        $candidates[] = Session::get('username');
        $candidates[] = Session::get('user.username');
        $candidates[] = Session::get('auth.username');
        $candidates[] = Session::get('login.username');

        foreach ($candidates as $v) {
            if (is_string($v) && trim($v) !== '') {
                return trim($v);
            }
        }

        return null;
    }

    protected function candidateNodes(): array
    {
        return [
            'users',        // <= penting: users/Budi
            'atasan',
            'users/atasan',
            'admin',
            'admins',
            'data_admin',
        ];
    }

    protected function locateAccount(string $username): ?array
    {
        foreach ($this->candidateNodes() as $node) {
            try {
                $ref = $this->db->getReference($node);
                $val = $ref->getValue();

                if (!is_array($val)) {
                    continue;
                }

                if (array_key_exists($username, $val) && is_array($val[$username])) {
                    return [
                        'node' => $node,
                        'key'  => $username,
                        'data' => $val[$username],
                    ];
                }

                foreach ($val as $k => $row) {
                    if (!is_array($row)) {
                        continue;
                    }

                    $uname = trim((string)($row['username'] ?? $row['user'] ?? ''));

                    if ($uname !== '' && strcasecmp($uname, $username) === 0) {
                        return [
                            'node' => $node,
                            'key'  => (string)$k,
                            'data' => $row,
                        ];
                    }
                }
            } catch (\Throwable $e) {

            }
        }

        return null;
    }

    public function edit()
    {
        $username = $this->currentUsername();
        abort_unless($username, 403, 'Tidak bisa menentukan akun atasan saat ini.');

        return view('atasan.profile.password', compact('username'));
    }

    public function update(Request $r)
    {
        $v = Validator::make(
            $r->all(),
            [
                'current_password'     => 'nullable|string',
                'new_password'         => 'required|string|min:6',
                'new_password_confirm' => 'required|same:new_password',
            ],
            [],
            [
                'current_password'     => 'Password saat ini',
                'new_password'         => 'Password baru',
                'new_password_confirm' => 'Konfirmasi password baru',
            ]
        );

        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $username = $this->currentUsername();
        abort_unless($username, 403, 'Tidak bisa menentukan akun atasan saat ini.');

        // cari data akun di Firebase
        $loc = $this->locateAccount($username);
        if (!$loc) {
            return back()->with('error', 'Akun atasan tidak ditemukan di Firebase.');
        }

        $row = is_array($loc['data']) ? $loc['data'] : [];

        $currentInput = (string)($r->current_password ?? '');
        $storedPlain  = (string)($row['password'] ?? '');
        $storedHash   = (string)($row['password_hash'] ?? '');

        /**
         * Jika user mengisi "Password saat ini", lakukan verifikasi:
         * - cek dulu terhadap password plaintext (kalau masih disimpan),
         * - kalau tidak cocok, cek terhadap password_hash (bcrypt Laravel).
         *
         * Catatan:
         *  - Kalau di form kamu tidak mewajibkan password saat ini, field ini bisa kosong.
         */
        if ($currentInput !== '') {
            $ok = false;

            // 1. bandingkan dengan plaintext
            if ($storedPlain !== '' && $storedPlain === $currentInput) {
                $ok = true;
            }

            // 2. kalau ada hash, cek juga hash-nya
            if (!$ok && $storedHash !== '' && Hash::check($currentInput, $storedHash)) {
                $ok = true;
            }

            if (!$ok) {
                return back()
                    ->with('error', 'Password saat ini tidak cocok.')
                    ->withInput();
            }
        }

        $newPassword = (string)$r->new_password;

        // payload yang akan disimpan ke Firebase
        $payload = [
            // kalau project-mu masih butuh plaintext di Firebase, biarkan baris ini.
            'password'      => $newPassword,

            // hash versi Laravel (disarankan dipakai untuk autentikasi)
            'password_hash' => Hash::make($newPassword),

            'updated_at'    => Carbon::now('Asia/Makassar')->toDateTimeString(),
        ];

        try {
            $this->db
                ->getReference($loc['node'] . '/' . $loc['key'])
                ->update($payload);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyimpan password: ' . $e->getMessage());
        }

        return redirect()
            ->route('atasan.profile.password.edit')
            ->with('success', 'Password berhasil diperbarui.');
    }
}
