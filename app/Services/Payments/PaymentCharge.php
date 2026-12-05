<?php

namespace App\Services\Payments;

use Carbon\CarbonInterface;

/** Hasil pembuatan tagihan di penyedia. */
final class PaymentCharge
{
    public function __construct(
        public readonly ?string $reference,
        public readonly ?string $paymentUrl,
        public readonly ?CarbonInterface $expiresAt = null,
        public readonly array $raw = [],
        public readonly ?string $vaNumber = null,
    ) {}
}
