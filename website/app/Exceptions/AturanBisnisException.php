<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat aturan bisnis dilanggar (misal kurir sudah membawa 20 paket).
 * Pesannya aman ditampilkan ke pengguna. $status dipakai sebagai kode HTTP di REST API.
 */
class AturanBisnisException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
