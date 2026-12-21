<?php

namespace App\Exceptions;

use Exception;

class ApiException extends Exception
{
    public int $status;

    public string $errorCode;

    public ?array $details;

    public ?array $meta;

    public ?array $errors;

    public array $headers;

    public function __construct(
        int $status,
        string $errorCode,
        ?string $message = null,
        ?array $details = null,
        ?array $meta = null,
        ?array $errors = null,
        array $headers = []
    ) {
        parent::__construct($message ?? $errorCode);
        $this->status = $status;
        $this->errorCode = $errorCode;
        $this->details = $details;
        $this->meta = $meta;
        $this->errors = $errors;
        $this->headers = $headers;
    }
}
