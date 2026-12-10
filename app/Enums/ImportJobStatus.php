<?php

declare(strict_types=1);

namespace App\Enums;

enum ImportJobStatus: int
{
    case PENDING = 1;
    case PROCESSING = 2;
    case COMPLETED = 3;
    case COMPLETED_WITH_ERRORS = 4;
    case FAILED = 5;

    public function isProcessable(): bool
    {
        return $this === self::PENDING;
    }
}
