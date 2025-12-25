<?php

namespace App\Http\Requests\Petugas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'required',
                function ($attr, $value, $fail) {
                    $user = $this->user();
                    $storedDefault = (string)($user->password ?? '');
                    $plain         = (string)$value;
                    $trim          = trim($plain);
                    $eq = static fn ($a, $b) => hash_equals((string)$a, (string)$b);
                    $ok = $eq($storedDefault, $plain)
                       || $eq($storedDefault, $trim)
                       || $eq(trim($storedDefault), $plain);

                    // 2) kalau (entah) default disimpan sebagai hash modern/legacy
                    if (! $ok && $storedDefault !== '') {
                        // modern
                        if (preg_match('/^\$(2y|2a|2b|argon2i|argon2id)\$/', $storedDefault)) {
                            $ok = $ok || Hash::check($plain, $storedDefault) || Hash::check($trim, $storedDefault);
                        } else {
                            // legacy hex
                            $low = strtolower($storedDefault);
                            $ok = $ok
                                || $eq($low, strtolower(md5($plain)))  || $eq($low, strtolower(md5($trim)))
                                || $eq($low, strtolower(sha1($plain))) || $eq($low, strtolower(sha1($trim)))
                                || $eq($low, strtolower(hash('sha256', $plain))) || $eq($low, strtolower(hash('sha256', $trim)));
                        }
                    }

                    if (! $ok) {
                        $fail('Kata sandi saat ini tidak cocok.');
                    }
                }
            ],
            'new_password' => ['required', 'string', 'min:8'],
            'new_password_confirmation' => ['required', 'same:new_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'new_password.required'     => 'Kata sandi baru wajib diisi.',
            'new_password.min'          => 'Kata sandi baru minimal 8 karakter.',
            'new_password_confirmation.required' => 'Konfirmasi kata sandi baru wajib diisi.',
            'new_password_confirmation.same'     => 'Konfirmasi tidak sama dengan kata sandi baru.',
        ];
    }
}
