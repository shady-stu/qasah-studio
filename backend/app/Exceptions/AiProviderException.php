<?php

namespace App\Exceptions;

use Exception;

class AiProviderException extends Exception
{
    public string $errorCode;

    public function __construct(string $errorCode, string $message = 'AI provider error')
    {
        parent::__construct($message);
        $this->errorCode = $errorCode;
    }
}
