<?php

namespace App\Services\WhatsApp;

use App\Models\CourseOrder;
use App\Models\IntegrationSetting;
use App\Models\WaMessage;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Mengirim notifikasi WA & mencatat setiap upaya (terkirim, gagal, dilewati). */
class WhatsAppNotifier
{
    public const PLACEHOLDERS = ['{nama}', '{kursus}', '{invoice}', '{nominal}', '{tanggal}', '{link}', '{aplikasi}'];

    /** 08xx / +62xx / 8xx → 628xx. Null bila bukan nomor yang wajar. */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return preg_match('/^62\d{8,13}$/', $digits) ? $digits : null;
    }

    public function gateway(IntegrationSetting $setting): WhatsAppGateway
    {
        return $setting->mode === 'simulator' ? new SimulatorWhatsAppGateway : new HttpWhatsAppGateway;
    }

    public function renderPurchasePaid(CourseOrder $order, ?string $template = null): string
    {
        $template ??= (string) IntegrationSetting::for(IntegrationSetting::WHATSAPP)->option('template_paid');

        return strtr($template, [
            '{nama}' => $order->buyer_name,
            '{kursus}' => $order->course_title,
            '{invoice}' => $order->invoice,
            '{nominal}' => $order->amountLabel(),
            '{tanggal}' => ($order->paid_at ?? now())->timezone(config('app.timezone'))->translatedFormat('d F Y, H:i'),
            '{link}' => $order->course_id ? route('peserta.kursus.show', $order->course_id) : route('peserta.pembelian.index'),
            '{aplikasi}' => (string) config('app.name'),
        ]);
    }

    /** Notifikasi pembelian lunas. Tidak pernah melempar exception (pembayaran tetap sah). */
    public function purchasePaid(CourseOrder $order): WaMessage
    {
        return $this->deliver($order, 'purchase_paid', $order->buyer_phone, $this->renderPurchasePaid($order));
    }

    /** Kirim ulang oleh admin, memakai nomor terbaru di profil bila ada. */
    public function resend(CourseOrder $order): WaMessage
    {
        $phone = $order->user?->phone ?: $order->buyer_phone;
        $previous = $order->waMessages()->where('event', 'purchase_paid')->count();

        return $this->deliver($order, 'purchase_paid', $phone, $this->renderPurchasePaid($order), $previous + 1);
    }

    public function sendTest(string $phone, string $message, ?int $userId = null): WaMessage
    {
        return $this->deliver(null, 'test', $phone, $message, 1, $userId, ignoreEnabled: true);
    }

    private function deliver(?CourseOrder $order, string $event, ?string $rawPhone, string $message, int $attempts = 1, ?int $userId = null, bool $ignoreEnabled = false): WaMessage
    {
        $setting = IntegrationSetting::for(IntegrationSetting::WHATSAPP);
        $phone = self::normalizePhone($rawPhone);
        $log = [
            'course_order_id' => $order?->id,
            'user_id' => $userId ?? $order?->user_id,
            'event' => $event,
            'phone' => $phone ?? ($rawPhone !== null ? mb_substr($rawPhone, 0, 20) : null),
            'message' => $message,
            'attempts' => $attempts,
        ];

        if (! $ignoreEnabled && ! $setting->is_enabled) {
            return WaMessage::create($log + ['status' => 'skipped', 'error' => 'WA gateway sedang nonaktif.']);
        }
        if ($setting->mode !== 'simulator' && (blank($setting->base_url) || $setting->credential('token') === null)) {
            return WaMessage::create($log + ['status' => 'skipped', 'error' => 'WA gateway belum dikonfigurasi (URL/token kosong).']);
        }
        if ($phone === null) {
            return WaMessage::create($log + ['status' => 'skipped', 'error' => 'Nomor WhatsApp peserta kosong atau tidak valid.']);
        }

        try {
            $result = $this->gateway($setting)->send($phone, $message, $setting);
        } catch (Throwable $e) {
            Log::warning('WA gateway error', ['error' => $e->getMessage()]);
            $result = ['ok' => false, 'response' => null, 'error' => 'Kesalahan tak terduga saat mengirim WA.'];
        }

        return WaMessage::create($log + [
            'status' => $result['ok'] ? 'sent' : 'failed',
            'error' => $result['error'] ? mb_substr($result['error'], 0, 255) : null,
            'provider_response' => $result['response'],
            'sent_at' => $result['ok'] ? now() : null,
        ]);
    }
}
