<?php

namespace App\Services\Exceptions;

use RuntimeException;

/** Pembelian kursus ditolak; pesan aman ditampilkan ke peserta. */
class CheckoutException extends RuntimeException
{
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
