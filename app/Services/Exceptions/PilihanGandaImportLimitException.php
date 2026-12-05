<?php

namespace App\Services\Exceptions;

use RuntimeException;

/** File soal valid tetapi melebihi batas (pesan aman ditampilkan ke pengguna). */
class PilihanGandaImportLimitException extends RuntimeException {}
