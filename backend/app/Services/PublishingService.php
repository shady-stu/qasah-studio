<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class PublishingService
{
    /**
     * Apply the v1 publishing rule: draft -> published sets published_at=now();
     * published -> draft clears it; edits to already-published content keep it.
     */
    public function applyPublishedAt(?CarbonInterface $currentPublishedAt, ?string $currentStatus, string $newStatus): array
    {
        if ($newStatus === ContentStatus::Draft->value) {
            return [ContentStatus::Draft, null];
        }

        if ($currentStatus === ContentStatus::Published->value && $currentPublishedAt !== null) {
            return [ContentStatus::Published, Carbon::instance($currentPublishedAt)->utc()];
        }

        return [ContentStatus::Published, now()->utc()];
    }

    public function readingMinutes(?string $body): int
    {
        $text = trim(strip_tags((string) $body));
        if ($text === '') {
            return 1;
        }

        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return max(1, (int) ceil(count($words) / 200));
    }
}
