<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\GoogleOAuth;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Masuk / daftar dengan akun Google.
 *
 * Aturan keamanan:
 * - state + PKCE wajib cocok (anti CSRF / code injection), email harus terverifikasi Google.
 * - Akun yang sudah tertaut ke Google ID lain ditolak.
 * - Hanya untuk peserta: akun admin wajib masuk dengan email/NIP + password.
 * - Akun baru (bila diizinkan admin) dibuat sebagai peserta eksternal dan wajib melengkapi profil.
 */
class GoogleLoginController extends Controller
{
    private const SESSION_KEY = 'google_oauth';

    public function redirect(Request $request, GoogleOAuth $google): RedirectResponse
    {
        abort_unless($google->enabled(), 404);

        $state = Str::random(40);
        $verifier = Str::random(96);
        $request->session()->put(self::SESSION_KEY, ['state' => $state, 'verifier' => $verifier, 'at' => now()->timestamp]);

        return redirect()->away($google->authorizationUrl($state, $verifier));
    }

    public function callback(Request $request, GoogleOAuth $google): Response
    {
        abort_unless($google->enabled(), 404);

        $pending = (array) $request->session()->pull(self::SESSION_KEY, []);
        $state = (string) $request->query('state', '');

        if ($request->filled('error')) {
            return $this->fail($request->query('error') === 'access_denied'
                ? __('Masuk dengan Google dibatalkan.')
                : __('Google menolak permintaan masuk. Silakan coba lagi.'));
        }
        if (empty($pending['state']) || $state === '' || ! hash_equals($pending['state'], $state)
            || now()->timestamp - (int) ($pending['at'] ?? 0) > 600 || ! is_string($request->query('code'))) {
            return $this->fail(__('Sesi masuk dengan Google sudah kedaluwarsa. Silakan coba lagi.'));
        }

        try {
            $profile = $google->userFromCode($request->query('code'), (string) $pending['verifier']);
        } catch (RuntimeException $e) {
            Log::warning('Login Google gagal.', ['error' => $e->getMessage(), 'ip' => $request->ip()]);

            return $this->fail(__('Tidak bisa masuk dengan Google saat ini. Silakan coba lagi atau masuk dengan email/NIP.'));
        }

        if (! $profile['email_verified']) {
            return $this->fail(__('Email akun Google Anda belum terverifikasi.'));
        }

        $user = User::query()->where('google_id', $profile['sub'])->first()
            ?? User::query()->where('email', $profile['email'])->first();

        if ($user) {
            if ($user->google_id !== null && $user->google_id !== $profile['sub']) {
                return $this->fail(__('Akun ini sudah tertaut ke akun Google lain. Masuk dengan email/NIP dan password.'));
            }
            if ($user->getRoleNames()->all() !== [Roles::PESERTA]) {
                return $this->fail(__('Akun pengelola wajib masuk dengan email/NIP dan password.'));
            }
            if ($user->google_id === null) {
                $user->forceFill(['google_id' => $profile['sub'], 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            }
        } else {
            if (! $google->allowsRegistration()) {
                return $this->fail(__('Email :email belum terdaftar di MOOC BPKP.', ['email' => $profile['email']]));
            }
            $user = DB::transaction(function () use ($profile): User {
                $user = User::query()->create([
                    'name' => $profile['name'] ?: Str::before($profile['email'], '@'),
                    'email' => $profile['email'],
                    'password' => Hash::make(Str::random(64)),
                ]);
                $user->forceFill([
                    'google_id' => $profile['sub'],
                    'tipe_peserta' => User::TIPE_EKSTERNAL,
                    'email_verified_at' => now(),
                    'profile_confirmed_at' => null, // wajib lengkapi WA, instansi, jabatan
                ])->save();
                $user->assignRole(Roles::PESERTA);

                return $user;
            });
            activity()->causedBy($user)->performedOn($user)->event('registered')->log('Mendaftar dengan akun Google');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return app(LoginResponse::class)->toResponse($request);
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
