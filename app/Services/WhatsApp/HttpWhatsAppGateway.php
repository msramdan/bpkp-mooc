<?php

namespace App\Services\WhatsApp;

use App\Models\IntegrationSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Driver generik REST untuk WA gateway (Fonnte, Wablas, Woowa, dsb. punya pola mirip):
 * POST {base_url}{send_path} dengan header token yang bisa diatur, body {phone_field, message_field}.
 */
class HttpWhatsAppGateway implements WhatsAppGateway
{
    public function send(string $phone, string $message, IntegrationSetting $setting): array
    {
        $token = (string) $setting->credential('token');
        $headerValue = (string) $setting->option('auth_prefix', '').$token;
        $body = [
            (string) $setting->option('phone_field', 'phone') => $phone,
            (string) $setting->option('message_field', 'message') => $message,
        ];
        if (filled($setting->option('sender'))) {
            $body['sender'] = (string) $setting->option('sender');
        }

        $url = rtrim((string) $setting->base_url, '/');
        if (filled($path = (string) $setting->option('send_path'))) {
            $url .= '/'.ltrim($path, '/');
        }

        try {
            $response = Http::acceptJson()->asJson()->timeout(10)
                ->withHeaders([(string) $setting->option('auth_header', 'Authorization') => $headerValue])
                ->post($url, $body);
        } catch (ConnectionException) {
            return ['ok' => false, 'response' => null, 'error' => 'Server WA gateway tidak dapat dihubungi.'];
        }

        $text = mb_substr((string) $response->body(), 0, 2000);
        $json = $response->json();
        // Beberapa penyedia membalas HTTP 200 dengan {"status": false}.
        $flag = is_array($json) ? ($json['status'] ?? $json['success'] ?? null) : null;
        $rejected = $flag === false || (is_string($flag) && in_array(strtolower($flag), ['false', 'error', 'failed'], true));

        if (! $response->successful() || $rejected) {
            return ['ok' => false, 'response' => $text, 'error' => 'WA gateway menolak pesan (HTTP '.$response->status().').'];
        }

        return ['ok' => true, 'response' => $text, 'error' => null];
    }
}
