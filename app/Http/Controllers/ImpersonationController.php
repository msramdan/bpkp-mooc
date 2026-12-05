<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Super admin "masuk sebagai peserta" untuk pengecekan, lalu kembali ke akun admin. */
class ImpersonationController extends Controller
{
    /** Rute ini hanya terdaftar di grup role:super_admin; tetap diverifikasi ulang di sini. */
    public function start(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin && $admin->hasRole(\App\Support\Roles::SUPER_ADMIN), 403);

        if (! Impersonation::canImpersonate($admin, $user)) {
            return back()->with('error', __('Hanya akun peserta yang bisa dimasuki, dan tidak bisa untuk akun sendiri.'));
        }

        Impersonation::start($admin, $user, url()->previous());

        return to_route('peserta.dashboard')
            ->with('success', __('Anda sekarang masuk sebagai :name. Perubahan yang Anda lakukan tercatat atas nama peserta ini.', ['name' => $user->name]));
    }

    public function stop(): RedirectResponse
    {
        if (! Impersonation::active()) {
            return redirect(user_home_route());
        }

        $back = Impersonation::stop();

        return $back
            ? redirect()->to($back)->with('success', __('Anda kembali ke akun admin.'))
            : to_route('login')->with('error', __('Akun admin tidak lagi valid. Silakan login ulang.'));
    }
}
