<?php

namespace App\Portal\Exceptions;

use App\Portal\Models\PortalExamAttempt;
use RuntimeException;

class PortalExamMaxAttemptsReachedException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?PortalExamAttempt $latestAttempt = null,
    ) {
        parent::__construct($message);
    }
}
