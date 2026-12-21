<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Responses\LoginResponse;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use Illuminate\Cache\RateLimiting\Limit;
use App\Models\User;
use App\Services\Auth\Turnstile;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(callback: CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(callback: UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(callback: UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(callback: ResetUserPassword::class);

        // Login dengan email atau NIP (username peserta MOOC lama umumnya NIP).
        Fortify::authenticateUsing(function (Request $request): ?User {
            // Verifikasi Cloudflare Turnstile (bila diaktifkan admin) sebelum memeriksa kredensial.
            if (! app(Turnstile::class)->verify($request->input(Turnstile::FIELD), $request->ip(), 'login')) {
                throw ValidationException::withMessages([Fortify::username() => __('Verifikasi keamanan gagal. Muat ulang halaman lalu coba lagi.')]);
            }

            $login = Str::lower(trim((string) $request->input(Fortify::username())));
            $password = (string) $request->input('password');
            if ($login === '' || $password === '') {
                return null;
            }

            $user = preg_match('/^\d{18}$/', $login)
                ? User::query()->where('nip', $login)->first()
                : User::query()->where('email', $login)->first();

            if (! $user || ! Hash::check($password, $user->password)) {
                return null;
            }

            // Hash lama (mis. cost bcrypt Moodle) diperbarui ke pengaturan saat ini.
            if (Hash::needsRehash($user->password)) {
                $user->forceFill(['password' => Hash::make($password)])->saveQuietly();
            }

            return $user;
        });

        RateLimiter::for(name: 'login', callback: function (Request $request): Limit {
            $throttleKey = Str::transliterate(string: Str::lower(value: $request->input(key: Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(maxAttempts: 5)->by(key: $throttleKey);
        });

        Fortify::registerView(view: fn () => view(view: 'auth.register'));

        Fortify::loginView(view: fn () => view(view: 'auth.login'));

        Fortify::confirmPasswordView(view: fn () => view(view: 'auth.confirm-password'));

        Fortify::requestPasswordResetLinkView(view: fn () => view(view: 'auth.forgot-password'));

        Fortify::resetPasswordView(view: fn (Request $request) => view(view: 'auth.reset-password', data: ['request' => $request]));
    }
}
