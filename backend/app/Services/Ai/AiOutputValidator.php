<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Exceptions\AiProviderException;

class AiOutputValidator
{
    /** @return list<string> */
    public function allowedFields(string $feature): array
    {
        return match ($feature) {
            AiFeature::ServiceDescription->value,
            AiFeature::ArticleDraft->value => ['summary', 'meta_title', 'meta_description', 'body', 'suggested_keywords'],
            AiFeature::Summary->value => ['summary', 'suggested_keywords'],
            AiFeature::SeoMetadata->value => ['meta_title', 'meta_description', 'suggested_keywords'],
            AiFeature::ImproveText->value => ['summary', 'body'],
            default => throw new AiProviderException('INVALID_OUTPUT', 'Unsupported feature.'),
        };
    }

    /**
     * Validate and normalize provider output. Always returns all five keys per variant.
     *
     * @param  array<string, mixed>  $raw
     * @param  array<string, mixed>  $input
     * @return list<array<string, mixed>>
     */
    public function validateAndNormalize(array $raw, array $input): array
    {
        $rawVariants = $raw['variants'] ?? null;
        if (! is_array($rawVariants)) {
            throw new AiProviderException('INVALID_OUTPUT', 'Missing variants array.');
        }

        $feature = (string) $input['feature'];
        $allowed = $this->allowedFields($feature);
        $locale = (string) ($input['locale'] ?? 'ar');
        $expected = $locale === 'both' ? ['ar', 'en'] : [$locale];

        $byLocale = [];
        foreach ($rawVariants as $variant) {
            if (! is_array($variant)) {
                continue;
            }
            $variantLocale = (string) ($variant['locale'] ?? '');
            if (in_array($variantLocale, $expected, true) && ! isset($byLocale[$variantLocale])) {
                $byLocale[$variantLocale] = $variant;
            }
        }

        if (count($expected) === 1 && ! isset($byLocale[$expected[0]]) && count($rawVariants) === 1 && is_array($rawVariants[0] ?? null)) {
            $byLocale[$expected[0]] = array_merge($rawVariants[0], ['locale' => $expected[0]]);
        }

        $normalized = [];
        foreach ($expected as $loc) {
            if (! isset($byLocale[$loc])) {
                throw new AiProviderException('INVALID_OUTPUT', 'Missing locale variant: '.$loc);
            }

            $variant = $byLocale[$loc];
            $out = ['locale' => $loc];

            foreach (['summary', 'meta_title', 'meta_description', 'body', 'suggested_keywords'] as $field) {
                $out[$field] = null;
            }

            $summary = $this->stringOrNull($variant['summary'] ?? null, 600, $allowed, 'summary');
            $metaTitle = $this->stringOrNull($variant['meta_title'] ?? null, 60, $allowed, 'meta_title');
            $metaDescription = $this->stringOrNull($variant['meta_description'] ?? null, 160, $allowed, 'meta_description');
            $body = $this->stringOrNull($variant['body'] ?? null, 12000, $allowed, 'body', true);

            $out['summary'] = $summary;
            $out['meta_title'] = $metaTitle;
            $out['meta_description'] = $metaDescription;
            $out['body'] = $body;

            if (in_array('suggested_keywords', $allowed, true)) {
                $keywords = $variant['suggested_keywords'] ?? [];
                if (! is_array($keywords)) {
                    throw new AiProviderException('INVALID_OUTPUT', 'suggested_keywords must be an array.');
                }
                $clean = [];
                foreach ($keywords as $keyword) {
                    if (! is_string($keyword) && ! is_numeric($keyword)) {
                        continue;
                    }
                    $kw = trim((string) $keyword);
                    if ($kw === '') {
                        continue;
                    }
                    $kw = mb_substr($kw, 0, 40);
                    if (! in_array($kw, $clean, true)) {
                        $clean[] = $kw;
                    }
                    if (count($clean) >= 10) {
                        break;
                    }
                }
                $out['suggested_keywords'] = $clean;
            }

            $hasSubstantive = false;
            foreach ($allowed as $field) {
                if ($field === 'suggested_keywords') {
                    if (! empty($out['suggested_keywords'])) {
                        $hasSubstantive = true;
                    }
                } elseif (is_string($out[$field] ?? null) && trim($out[$field]) !== '') {
                    $hasSubstantive = true;
                }
            }

            if (! $hasSubstantive) {
                throw new AiProviderException('INVALID_OUTPUT', 'All substantive fields are empty.');
            }

            $normalized[] = $out;
        }

        return $normalized;
    }

    /** @param list<string> $allowed */
    private function stringOrNull(mixed $value, int $max, array $allowed, string $field, bool $strictMax = false): ?string
    {
        if (! in_array($field, $allowed, true) || ! is_string($value)) {
            return null;
        }

        $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
        if ($value === '') {
            return null;
        }

        if ($strictMax && mb_strlen($value) > $max) {
            throw new AiProviderException('INVALID_OUTPUT', $field.' exceeds '.$max.' characters.');
        }

        return mb_substr($value, 0, $max);
    }
}
