<?php

namespace App\Services\Payments;

/** Notifikasi status pembayaran (dari callback penyedia atau simulator). */
final class PaymentNotification
{
    public const PAID = 'paid';

    public const FAILED = 'failed';

    public const EXPIRED = 'expired';

    public const PENDING = 'pending';

    public function __construct(
        public readonly string $invoice,
        public readonly string $status,
        public readonly ?int $amount = null,
        public readonly ?string $reference = null,
        public readonly ?string $method = null,
        public readonly array $raw = [],
    ) {}

    /** Petakan istilah status yang umum dipakai penyedia ke status internal. */
    public static function mapStatus(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'paid', 'settlement', 'success', 'succeeded', 'capture', 'completed', 'lunas' => self::PAID,
            'failed', 'failure', 'deny', 'denied', 'cancel', 'cancelled', 'canceled', 'void', 'rejected' => self::FAILED,
            'expire', 'expired', 'timeout' => self::EXPIRED,
            default => self::PENDING,
        };
    }
}
