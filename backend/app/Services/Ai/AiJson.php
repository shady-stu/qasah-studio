<?php

namespace App\Services\Ai;

use App\Exceptions\AiProviderException;

class AiJson
{
    /** @return array<string, mixed> */
    public static function decode(string $text): array
    {
        $text = trim($text);
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text) ?? $text;

        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end <= $start) {
            throw new AiProviderException('INVALID_OUTPUT', 'Provider did not return a JSON object.');
        }

        $json = substr($text, $start, $end - $start + 1);
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw new AiProviderException('INVALID_OUTPUT', 'Provider returned malformed JSON.');
        }

        return $decoded;
    }
}
