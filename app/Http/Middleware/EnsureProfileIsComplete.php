<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Peserta yang belum memperbarui profil (login pertama / data wajib kosong) belum boleh
 * beraktivitas di portal peserta: semua halaman diarahkan ke beranda, tempat pop up
 * pembaruan profil tampil. Permintaan AJAX/POST ditolak dengan pesan yang jelas.
 */
class EnsureProfileIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || Impersonation::active() || ! $user->needsProfileUpdate()) {
            return $next($request);
        }

        if ($request->routeIs('peserta.dashboard')) {
            return $next($request);
        }

        $message = __('Mohon perbarui data profil Anda terlebih dahulu.');

        if ($request->expectsJson() || ! $request->isMethod('GET')) {
            return $request->expectsJson()
                ? response()->json(['message' => $message, 'profile_update_required' => true], 423)
                : redirect()->route('peserta.dashboard')->with('warning', $message);
        }

        return redirect()->route('peserta.dashboard');
    }
}
