<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    /** @return list<string> */
    public function permissions(): array
    {
        $editor = [
            'dashboard.view',
            'content.manage',
            'media.manage',
            'inquiries.manage',
            'reviews.manage',
            'ai.use',
        ];

        if ($this === self::Editor) {
            return $editor;
        }

        return array_merge($editor, [
            'bookings.manage',
            'schedule.manage',
            'navigation.manage',
            'settings.manage',
            'users.manage',
        ]);
    }
}
