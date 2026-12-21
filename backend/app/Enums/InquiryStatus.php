<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::New, self::InProgress, self::Resolved],
            self::InProgress => [self::New, self::InProgress, self::Resolved],
            self::Resolved => [self::New, self::InProgress, self::Resolved],
        };
    }

    /** @return list<string> */
    public function allowedValues(): array
    {
        return array_map(fn (self $status) => $status->value, $this->allowedTransitions());
    }
}
