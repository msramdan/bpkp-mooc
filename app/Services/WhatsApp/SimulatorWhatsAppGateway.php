<?php

namespace App\Services\WhatsApp;

use App\Models\IntegrationSetting;
use Illuminate\Support\Facades\Log;

/** Mode simulasi: pesan hanya ditulis ke log aplikasi, tidak dikirim. */
class SimulatorWhatsAppGateway implements WhatsAppGateway
{
    public function send(string $phone, string $message, IntegrationSetting $setting): array
    {
        Log::info('[WA simulasi] ke '.$phone, ['message' => $message]);

        return ['ok' => true, 'response' => 'simulated', 'error' => null];
    }
}
