<?php

namespace App\Services\Payments;

use App\Models\CourseOrder;
use App\Models\IntegrationSetting;
use Illuminate\Http\Request;

/**
 * Mode simulasi: tidak memanggil penyedia mana pun. Peserta diarahkan ke halaman
 * simulasi internal untuk menandai pembayaran berhasil/gagal (untuk uji coba alur).
 */
class SimulatorPaymentGateway implements PaymentGateway
{
    public function createCharge(CourseOrder $order, IntegrationSetting $setting): PaymentCharge
    {
        // Nomor VA tiruan 16 digit (stabil per pesanan), diawali 8 seperti format VA umumnya.
        $digits = substr(preg_replace('/\D/', '', (string) hexdec(substr(hash('sha256', $order->id), 0, 15))).str_repeat('0', 15), 0, 15);

        return new PaymentCharge(
            reference: 'SIM-'.strtoupper(substr(str_replace('-', '', $order->id), 0, 10)),
            paymentUrl: route('peserta.pembelian.simulasi', $order),
            vaNumber: '8'.$digits,
        );
    }

    public function parseCallback(Request $request, IntegrationSetting $setting): PaymentNotification
    {
        throw new InvalidCallbackException('Mode simulasi tidak menerima callback dari luar.');
    }

    public function testConnection(IntegrationSetting $setting): array
    {
        return ['ok' => true, 'message' => __('Mode simulasi aktif. Tidak ada koneksi ke penyedia.')];
    }
}
