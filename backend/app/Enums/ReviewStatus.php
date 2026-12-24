<?php

namespace App\Enums;

enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Approved, self::Rejected],
            self::Approved => [self::Rejected],
            self::Rejected => [self::Approved],
        };
    }

    /** @return list<string> */
    public function allowedValues(): array
    {
        return array_map(fn (self $status) => $status->value, $this->allowedTransitions());
    }
}
