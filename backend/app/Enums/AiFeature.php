<?php

namespace App\Enums;

enum AiFeature: string
{
    case ServiceDescription = 'service_description';
    case ArticleDraft = 'article_draft';
    case Summary = 'summary';
    case SeoMetadata = 'seo_metadata';
    case ImproveText = 'improve_text';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $feature) => $feature->value, self::cases());
    }

    public function labelAr(): string
    {
        return match ($this) {
            self::ServiceDescription => 'وصف خدمة',
            self::ArticleDraft => 'مسودة مقال',
            self::Summary => 'ملخص',
            self::SeoMetadata => 'بيانات SEO',
            self::ImproveText => 'تحسين نص',
        };
    }
}
