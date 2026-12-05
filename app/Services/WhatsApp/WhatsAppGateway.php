<?php

namespace App\Services\WhatsApp;

use App\Models\IntegrationSetting;

interface WhatsAppGateway
{
    /** @return array{ok: bool, response: ?string, error: ?string} */
    public function send(string $phone, string $message, IntegrationSetting $setting): array;
}
