<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;

class AiPromptBuilder
{
    public function system(): string
    {
        return <<<'PROMPT'
You are the bilingual content and SEO assistant for Qasah Studio (قصّة ستوديو), a modern barbershop with branches in Ramallah and Nablus, Palestine. Prices are in Israeli New Shekels (₪ / ILS). Write natural, accurate, practical content that follows the requested tone, audience, locale and length. Never invent medical promises, fake awards, fake prices or discounts. Do not use markdown code fences around the JSON.

Return strictly one JSON object with this shape:
{"variants":[{"locale":"ar|en","summary":string|null,"meta_title":string|null,"meta_description":string|null,"body":string|null,"suggested_keywords":[string]}]}

Rules:
- Output exactly one variant per requested locale, in the order ar then en when locale is "both".
- Only fill fields listed as applicable for the feature; set other fields to null.
- meta_title max 60 characters, meta_description max 160 characters, summary max 600 characters, body max 12000 characters (Markdown allowed, no HTML), at most 10 keywords each max 40 characters.
- article_draft: summary, meta_title, meta_description, body, suggested_keywords.
- service_description: summary, meta_title, meta_description, body, suggested_keywords.
- seo_metadata: meta_title, meta_description, suggested_keywords.
- summary: summary, suggested_keywords.
- improve_text: summary, body (preserve the author's meaning while improving clarity and flow).
PROMPT;
    }

    /** @param array<string, mixed> $input */
    public function user(array $input): string
    {
        $feature = (string) $input['feature'];
        $payload = array_filter([
            'feature' => $feature,
            'feature_label' => AiFeature::from($feature)->labelAr(),
            'content_type' => $input['content_type'] ?? null,
            'subject' => $input['subject'] ?? null,
            'tone' => $input['tone'] ?? null,
            'audience' => $input['audience'] ?? null,
            'keywords' => $input['keywords'] ?? [],
            'locale' => $input['locale'] ?? 'ar',
            'length' => $input['length'] ?? 'medium',
            'existing_text' => $input['existing_text'] ?? null,
            'instructions' => $input['instructions'] ?? null,
        ], fn ($value) => $value !== null && $value !== []);

        return "Create content suggestions for this request:\n".json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
