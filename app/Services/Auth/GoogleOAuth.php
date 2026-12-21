<?php

namespace App\Services\Auth;

use App\Models\IntegrationSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Login dengan Google (OAuth 2.0 authorization code + PKCE), tanpa paket tambahan.
 * Client ID & secret diatur admin di menu Integrasi > Keamanan Login.
 */
class GoogleOAuth
{
    public const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    private ?IntegrationSetting $setting = null;

    public function setting(): IntegrationSetting
    {
        return $this->setting ??= IntegrationSetting::for(IntegrationSetting::GOOGLE_LOGIN);
    }

    public function enabled(): bool
    {
        $s = $this->setting();

        return $s->is_enabled && filled($s->option('client_id')) && $s->credential('client_secret') !== null;
    }

    public function allowsRegistration(): bool
    {
        return (bool) $this->setting()->option('allow_registration', true);
    }

    public static function callbackUrl(): string
    {
        return route('auth.google.callback');
    }

    public function authorizationUrl(string $state, string $codeVerifier): string
    {
        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => $this->setting()->option('client_id'),
            'redirect_uri' => self::callbackUrl(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => self::codeChallenge($codeVerifier),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
            'access_type' => 'online',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public static function codeChallenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    /**
     * Tukar kode dari Google dengan profil pengguna.
     *
     * @return array{sub: string, email: string, email_verified: bool, name: ?string}
     */
    public function userFromCode(string $code, string $codeVerifier): array
    {
        try {
            $token = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
                'code' => $code,
                'client_id' => $this->setting()->option('client_id'),
                'client_secret' => $this->setting()->credential('client_secret'),
                'redirect_uri' => self::callbackUrl(),
                'grant_type' => 'authorization_code',
                'code_verifier' => $codeVerifier,
            ]);
            if (! $token->successful() || blank($token->json('access_token'))) {
                throw new RuntimeException('Token Google ditolak: '.($token->json('error') ?? $token->status()));
            }

            $info = Http::withToken((string) $token->json('access_token'))->timeout(10)->acceptJson()->get(self::USERINFO_URL);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Server Google tidak bisa dihubungi: '.$e->getMessage(), previous: $e);
        }

        if (! $info->successful() || blank($info->json('sub')) || blank($info->json('email'))) {
            throw new RuntimeException('Profil Google tidak terbaca (HTTP '.$info->status().').');
        }

        return [
            'sub' => (string) $info->json('sub'),
            'email' => mb_strtolower(trim((string) $info->json('email'))),
            'email_verified' => filter_var($info->json('email_verified'), FILTER_VALIDATE_BOOL),
            'name' => $info->json('name') ? mb_substr(trim((string) $info->json('name')), 0, 255) : null,
        ];
    }
}
