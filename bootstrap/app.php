<?php

use App\Providers\FortifyServiceProvider;
use App\Providers\ViewComposerServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(path: __DIR__))
    ->withRouting(
        // api: __DIR__ . '/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withProviders(providers: [
        FortifyServiceProvider::class,
        ViewComposerServiceProvider::class,
    ])
    ->withMiddleware(callback: function (Middleware $middleware): void {
        $middleware->appendToGroup('web', [
            \App\Http\Middleware\SetLocale::class,
            // Log aktivitas semua request user yang login (ditulis setelah respons terkirim).
            \App\Http\Middleware\LogRequestActivity::class,
            // Batas waktu & blokir aksi sensitif saat super admin masuk sebagai peserta.
            \App\Http\Middleware\GuardImpersonation::class,
        ]);
        // Webhook payment gateway diverifikasi via tanda tangan HMAC, bukan token CSRF.
        $middleware->validateCsrfTokens(except: ['payments/callback']);
        $middleware->alias(aliases: [
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(using: function (Exceptions $e): void {
        // Upload melebihi post_max_size: PHP membuang seluruh body, tampilkan pesan yang jelas.
        $e->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $exception, $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return back()->with('error', __('Ukuran file melebihi batas upload server (:max). Hubungi admin server untuk menaikkan post_max_size dan upload_max_filesize.', [
                'max' => ini_get('post_max_size'),
            ]));
        });

        $e->render(function (\Illuminate\Auth\Access\AuthorizationException $exception, $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return redirect(user_home_route())
                ->with('error', $exception->getMessage() ?: __('Akses ditolak.'));
        });

        $e->render(function (UnauthorizedException $exception, $request) {
            if ($request->expectsJson()) {
                return null;
            }

            if (auth()->check()) {
                return redirect(user_home_route())
                    ->with('error', __('Anda tidak memiliki akses ke halaman tersebut.'));
            }

            return redirect()->route('login');
        });
    })->create();
