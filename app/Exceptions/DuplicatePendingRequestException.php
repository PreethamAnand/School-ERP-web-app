<?php

namespace App\Exceptions;

use RuntimeException;

class DuplicatePendingRequestException extends RuntimeException
{
    public function __construct(string $message = 'A pending correction request already exists for this attendance entry.')
    {
        parent::__construct($message);
    }
}
