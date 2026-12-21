<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\Auth\Turnstile;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Registrasi mandiri dari halaman login: khusus peserta EKSTERNAL.
 * Peserta internal (pegawai) dibuat admin / hasil migrasi MOOC lama.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function create(array $input): User
    {
        // Maks. 5 pendaftaran per 10 menit per IP, dan field jebakan bot harus kosong.
        $key = 'register|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => __('Terlalu banyak pendaftaran. Coba lagi dalam :m menit.', ['m' => (int) ceil(RateLimiter::availableIn($key) / 60)]),
            ]);
        }
        RateLimiter::hit($key, 600);
        if (filled($input['website'] ?? null)) {
            throw ValidationException::withMessages(['email' => __('Pendaftaran gagal. Silakan coba lagi.')]);
        }
        if (! app(Turnstile::class)->verify($input[Turnstile::FIELD] ?? null, request()->ip(), 'register')) {
            throw ValidationException::withMessages([Turnstile::FIELD => __('Verifikasi keamanan gagal. Muat ulang halaman lalu coba lagi.')]);
        }

        $input['email'] = Str::lower(trim((string) ($input['email'] ?? '')));

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(table: User::class)],
            'phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (WhatsAppNotifier::normalizePhone($value) === null) {
                    $fail(__('Nomor WhatsApp tidak valid. Contoh: 081234567890.'));
                }
            }],
            'instansi' => ['required', 'string', 'max:255'],
            'jabatan' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', ...$this->passwordRules()],
            'agree' => ['accepted'],
        ], [
            'agree.accepted' => __('Mohon centang pernyataan bahwa data yang diisi benar.'),
        ], [
            'name' => __('nama lengkap'),
            'phone' => __('nomor WhatsApp'),
            'instansi' => __('instansi'),
            'jabatan' => __('jabatan'),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $user = new User;
            $user->forceFill([
                'name' => trim($input['name']),
                'email' => $input['email'],
                'phone' => WhatsAppNotifier::normalizePhone($input['phone']),
                'instansi' => trim($input['instansi']),
                'jabatan' => trim($input['jabatan']),
                'password' => Hash::make(value: $input['password']),
                'tipe_peserta' => User::TIPE_EKSTERNAL,
                // Data baru saja diisi lengkap saat daftar, jadi tidak perlu pop up pembaruan profil.
                'profile_confirmed_at' => now(),
            ])->save();

            $user->assignRole('peserta');

            return $user;
        });
    }
}
