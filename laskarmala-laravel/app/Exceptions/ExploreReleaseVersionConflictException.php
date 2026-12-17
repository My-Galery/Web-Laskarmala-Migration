<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class ExploreReleaseVersionConflictException extends RuntimeException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('Nomor versi Explore berubah saat publikasi berlangsung. Muat ulang riwayat lalu coba lagi.', 0, $previous);
    }
}
