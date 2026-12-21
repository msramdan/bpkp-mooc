<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Simpan isian pop up "Perbarui data profil" yang wajib diisi peserta sebelum beraktivitas.
 * Tipe peserta tidak bisa diubah peserta sendiri (hanya admin).
 */
class ProfileCompletionController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasRole('peserta'), 403);

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $phoneRule = function ($attribute, $value, $fail) {
            if (WhatsAppNotifier::normalizePhone($value) === null) {
                $fail(__('Nomor WhatsApp tidak valid. Contoh: 081234567890.'));
            }
        };

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:20', $phoneRule],
            'jabatan' => ['required', 'string', 'max:255'],
        ];

        if ($user->isEksternal()) {
            $rules['instansi'] = ['required', 'string', 'max:255'];
        } else {
            $rules['nip'] = ['required', 'digits:18', Rule::unique('users', 'nip')->ignore($user->id)];
            $rules['pangkat_golongan'] = ['required', 'string', 'max:255'];
            $rules['unit_organisasi'] = ['required', 'string', 'max:255'];
        }

        $data = $request->validateWithBag('profileCompletion', $rules, [
            'nip.digits' => __('NIP harus 18 digit angka.'),
        ], [
            'name' => __('nama lengkap'),
            'phone' => __('nomor WhatsApp'),
            'nip' => 'NIP',
            'pangkat_golongan' => __('pangkat/golongan'),
            'unit_organisasi' => __('unit organisasi'),
        ]);

        $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);
        $data['phone'] = WhatsAppNotifier::normalizePhone($data['phone']);

        $user->forceFill($data + ['profile_confirmed_at' => now()])->save();

        return back()->with('success', __('Terima kasih, data profil Anda sudah diperbarui.'));
    }
}
