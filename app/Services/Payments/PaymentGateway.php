<?php

namespace App\Services\Payments;

use App\Models\CourseOrder;
use App\Models\IntegrationSetting;
use Illuminate\Http\Request;

interface PaymentGateway
{
    /** Buat tagihan di penyedia dan kembalikan URL pembayaran. */
    public function createCharge(CourseOrder $order, IntegrationSetting $setting): PaymentCharge;

    /**
     * Validasi & baca callback penyedia.
     *
     * @throws InvalidCallbackException
     */
    public function parseCallback(Request $request, IntegrationSetting $setting): PaymentNotification;

    /** @return array{ok: bool, message: string} */
    public function testConnection(IntegrationSetting $setting): array;
}
