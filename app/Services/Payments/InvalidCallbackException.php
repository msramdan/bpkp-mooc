<?php

namespace App\Services\Payments;

use RuntimeException;

/** Callback penyedia tidak sah (tanda tangan salah / data tidak lengkap). */
class InvalidCallbackException extends RuntimeException {}
