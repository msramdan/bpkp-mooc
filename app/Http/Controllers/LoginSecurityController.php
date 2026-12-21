<?php

namespace App\Http\Controllers;

use App\Models\IntegrationSetting;
use App\Services\Auth\GoogleOAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Integrasi > Keamanan Login: Cloudflare Turnstile & Login dengan Google. */
class LoginSecurityController extends Controller
{
    /** type => [kunci publik di options, kunci rahasia di credentials] */
    private const KEYS = [
        IntegrationSetting::TURNSTILE => ['site_key', 'secret_key'],
        IntegrationSetting::GOOGLE_LOGIN => ['client_id', 'client_secret'],
    ];

    public function index(Request $request): View
    {
        return view('integrations.login-security', [
            'turnstile' => IntegrationSetting::for(IntegrationSetting::TURNSTILE),
            'google' => IntegrationSetting::for(IntegrationSetting::GOOGLE_LOGIN),
            'host' => $request->getHost(),
            'callbackUrl' => GoogleOAuth::callbackUrl(),
            'origin' => $request->getSchemeAndHttpHost(),
            'isIpHost' => filter_var($request->getHost(), FILTER_VALIDATE_IP) !== false,
        ]);
    }

    public function update(Request $request, string $type): RedirectResponse
    {
        [$publicKey, $secretKey] = self::KEYS[$type];
        $setting = IntegrationSetting::for($type);

        $data = $request->validateWithBag($type, [
            'is_enabled' => ['boolean'],
            'public_key' => ['nullable', 'string', 'max:255', 'regex:/^[\w.\-]+$/'],
            'secret_key' => ['nullable', 'string', 'max:255', 'regex:/^[\w.\-]+$/'],
            'clear_secret' => ['boolean'],
            'allow_registration' => ['boolean'],
        ], [], [
            'public_key' => $type === IntegrationSetting::TURNSTILE ? 'Site key' : 'Client ID',
            'secret_key' => $type === IntegrationSetting::TURNSTILE ? 'Secret key' : 'Client secret',
        ]);

        // Rahasia: kosong = tidak diubah; centang hapus = dikosongkan. Nilai lama tidak pernah dikirim ke browser.
        $credentials = (array) $setting->credentials;
        if ($request->boolean('clear_secret')) {
            unset($credentials[$secretKey]);
        } elseif (filled($data['secret_key'] ?? null)) {
            $credentials[$secretKey] = trim($data['secret_key']);
        }

        $options = (array) $setting->options;
        $options[$publicKey] = trim((string) ($data['public_key'] ?? ''));
        if ($type === IntegrationSetting::GOOGLE_LOGIN) {
            $options['allow_registration'] = $request->boolean('allow_registration');
        }

        $enabled = $request->boolean('is_enabled');
        if ($enabled && (blank($options[$publicKey]) || blank($credentials[$secretKey] ?? null))) {
            throw ValidationException::withMessages([
                'public_key' => __('Isi kedua kunci terlebih dahulu sebelum mengaktifkan.'),
            ])->errorBag($type);
        }

        $setting->fill([
            'is_enabled' => $enabled,
            'mode' => 'production',
            'provider' => $type === IntegrationSetting::TURNSTILE ? 'Cloudflare' : 'Google',
            'credentials' => $credentials ?: null,
            'options' => $options,
            'updated_by' => $request->user()->id,
        ])->save();

        activity()->performedOn($setting)->causedBy($request->user())
            ->withProperties(['type' => $type, 'enabled' => $enabled])
            ->log('Mengubah pengaturan keamanan login '.$type);

        return back()->with('success', __('Pengaturan disimpan.'));
    }
}
