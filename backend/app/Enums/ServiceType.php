<?php

namespace App\Enums;

enum ServiceType: string
{
    case Service = 'service';
    case Package = 'package';
    case Product = 'product';

    public function isBookable(): bool
    {
        return $this !== self::Product;
    }
}
