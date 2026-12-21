<?php

namespace App\Services\Auth;

use App\Models\IntegrationSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Cloudflare Turnstile: verifikasi "bukan robot" di halaman login & registrasi.
 * Kunci diatur admin di menu Integrasi > Keamanan Login (secret tersimpan terenkripsi).
 */
class Turnstile
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public const SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js';

    /** Nama field yang dikirim widget di form. */
    public const FIELD = 'cf-turnstile-response';

    private ?IntegrationSetting $setting = null;

    public function setting(): IntegrationSetting
    {
        return $this->setting ??= IntegrationSetting::for(IntegrationSetting::TURNSTILE);
    }

    public function enabled(): bool
    {
        $s = $this->setting();

        return $s->is_enabled && filled($s->option('site_key')) && $s->credential('secret_key') !== null;
    }

    public function siteKey(): ?string
    {
        return $this->enabled() ? (string) $this->setting()->option('site_key') : null;
    }

    /**
     * true bila token sah. Token kosong/palsu/kedaluwarsa => false.
     * Bila server Cloudflare tidak bisa dihubungi, login tidak dikunci total (fail-open + dicatat di log);
     * pembatasan percobaan login tetap berlaku.
     */
    public function verify(?string $token, ?string $ip = null, ?string $action = null): bool
    {
        if (! $this->enabled()) {
            return true;
        }
        $token = trim((string) $token);
        if ($token === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(8)->post(self::VERIFY_URL, array_filter([
                'secret' => $this->setting()->credential('secret_key'),
                'response' => $token,
                'remoteip' => $ip,
                'idempotency_key' => (string) Str::uuid(),
            ]));
        } catch (ConnectionException $e) {
            Log::warning('Turnstile tidak bisa dihubungi, verifikasi dilewati.', ['error' => $e->getMessage()]);

            return true;
        }

        if ($response->serverError()) {
            Log::warning('Turnstile mengembalikan galat server, verifikasi dilewati.', ['status' => $response->status()]);

            return true;
        }

        $ok = (bool) $response->json('success');
        if ($ok && $action !== null && filled($response->json('action')) && $response->json('action') !== $action) {
            $ok = false;
        }
        if (! $ok) {
            Log::info('Turnstile menolak token.', ['codes' => $response->json('error-codes'), 'ip' => $ip, 'action' => $action]);
        }

        return $ok;
    }
}
