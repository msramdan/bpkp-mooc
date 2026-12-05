<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Selama super admin masuk sebagai peserta:
 * - sesi berakhir otomatis setelah batas waktu (kembali ke akun admin);
 * - aksi sensitif akun (ganti password, 2FA, ubah profil/email, hapus sesi lain) diblokir,
 *   karena admin tidak boleh mengubah kredensial milik peserta.
 */
class GuardImpersonation
{
    /** @var list<string> */
    private const BLOCKED_ROUTES = [
        'user-password.update',
        'user-profile-information.update',
        'password.confirm*',
        'two-factor.*',
        'profile.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || ! Impersonation::active()) {
            return $next($request);
        }

        if (Impersonation::expired()) {
            $back = Impersonation::stop('expired');
            $message = __('Sesi masuk sebagai peserta berakhir (maks. :m menit). Anda kembali ke akun admin.', ['m' => Impersonation::MAX_MINUTES]);

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 419);
            }

            return $back
                ? redirect()->to($back)->with('error', $message)
                : redirect()->route('login');
        }

        // Tombol "Keluar" saat mode peserta = kembali ke akun admin (bukan logout total).
        if ($request->routeIs('logout') && $request->isMethod('POST')) {
            $back = Impersonation::stop();

            return $back ? redirect()->to($back)->with('success', __('Anda kembali ke akun admin.')) : redirect()->route('login');
        }

        $route = $request->route();
        $isWrite = ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
        if ($route && $isWrite && $request->routeIs(...self::BLOCKED_ROUTES)) {
            $message = __('Tidak tersedia saat masuk sebagai peserta. Akun dan password peserta tidak boleh diubah oleh admin.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return back()->with('error', $message);
        }

        return $next($request);
    }
}
