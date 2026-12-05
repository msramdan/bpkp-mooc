<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/**
 * "Masuk sebagai peserta": super admin memakai akun peserta untuk pengecekan tanpa mengetahui password-nya.
 *
 * Aturan keamanan:
 * - Hanya super admin yang bisa memulai; target wajib peserta, bukan super admin, bukan diri sendiri.
 * - ID admin asli disimpan di sesi server (bukan cookie/URL), sesi diregenerasi saat mulai & selesai.
 * - Durasi dibatasi (MAX_MINUTES); lewat batas otomatis kembali ke akun admin.
 * - Saat kembali, admin diverifikasi ulang masih aktif & masih super admin; jika tidak, sesi diakhiri total.
 * - Semua mulai/selesai dicatat di log aktivitas atas nama admin.
 */
final class Impersonation
{
    public const SESSION_KEY = 'impersonation';

    public const MAX_MINUTES = 60;

    /** True selama pergantian akun berlangsung; listener login/logout & pop up pengumuman melewatinya. */
    public static bool $switching = false;

    public static function active(): bool
    {
        return is_array(session(self::SESSION_KEY)) && Auth::check();
    }

    public static function impersonatorId(): ?int
    {
        $data = session(self::SESSION_KEY);

        return is_array($data) && isset($data['by']) ? (int) $data['by'] : null;
    }

    public static function startedAt(): ?int
    {
        $data = session(self::SESSION_KEY);

        return is_array($data) && isset($data['at']) ? (int) $data['at'] : null;
    }

    public static function expired(): bool
    {
        $at = self::startedAt();

        return $at !== null && (time() - $at) > self::MAX_MINUTES * 60;
    }

    public static function canImpersonate(User $admin, User $target): bool
    {
        return $admin->hasRole(Roles::SUPER_ADMIN)
            && (int) $admin->id !== (int) $target->id
            && $target->hasRole(Roles::PESERTA)
            && ! $target->hasRole(Roles::SUPER_ADMIN)
            && ! self::active();
    }

    public static function start(User $admin, User $target, ?string $returnUrl = null): void
    {
        if (! self::canImpersonate($admin, $target)) {
            throw new InvalidArgumentException('Impersonation not allowed.');
        }

        activity('auth')
            ->causedBy($admin)
            ->performedOn($target)
            ->event('impersonate_start')
            ->withProperties(['target' => $target->email, 'ip' => request()->ip()])
            ->log('Super admin masuk sebagai peserta');

        // Sesi lama (milik admin) tidak dibawa: ID sesi baru + token CSRF baru.
        session()->invalidate();
        session()->regenerateToken();
        session()->put(self::SESSION_KEY, [
            'by' => (int) $admin->id,
            'at' => time(),
            'back' => self::safeReturnUrl($returnUrl),
        ]);

        self::switchTo($target);
        session()->regenerate();
    }

    /**
     * Kembali ke akun admin. Mengembalikan URL tujuan, atau null bila admin tidak valid lagi (sesi diakhiri).
     */
    public static function stop(string $reason = 'manual'): ?string
    {
        $data = session(self::SESSION_KEY);
        $target = Auth::user();
        $admin = is_array($data) ? User::query()->find($data['by'] ?? 0) : null;
        $back = is_array($data) ? self::safeReturnUrl($data['back'] ?? null) : null;

        session()->invalidate();
        session()->regenerateToken();
        Auth::guard('web')->logoutCurrentDevice();

        if (! $admin || ! $admin->hasRole(Roles::SUPER_ADMIN)) {
            return null;
        }

        self::switchTo($admin);
        session()->regenerate();

        activity('auth')
            ->causedBy($admin)
            ->performedOn($target)
            ->event('impersonate_stop')
            ->withProperties(['target' => $target?->email, 'reason' => $reason])
            ->log($reason === 'expired'
                ? 'Sesi masuk sebagai peserta berakhir otomatis'
                : 'Super admin kembali dari akun peserta');

        return $back ?? route('users.index');
    }

    private static function switchTo(User $user): void
    {
        self::$switching = true;
        try {
            Auth::guard('web')->login($user);
        } finally {
            self::$switching = false;
        }
    }

    /** Hanya URL internal aplikasi (mencegah open redirect). */
    private static function safeReturnUrl(?string $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $base = rtrim(url('/'), '/');

        return str_starts_with($url, $base.'/') || $url === $base ? $url : null;
    }
}
